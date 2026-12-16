<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStage;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Enums\RequisitionStatus;
use App\Enums\Role;
use App\Models\Payment;
use App\Models\Requisition;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class RequisitionDepositControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $coordinator;

    private User $requester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->coordinator = User::factory()->create()->assignRole(Role::Coordinator);
        $this->requester = User::factory()->create()->assignRole(Role::Requester);
    }

    public function test_the_requester_registers_the_deposit_they_received_with_its_proof(): void
    {
        Storage::fake('local');
        $this->freezeSecond();
        $requisition = $this->authorizedRequisition();

        $this->actingAs($this->requester)
            ->post(route('requisitions.deposits.store', $requisition), $this->validPayload([
                'amount' => '12500.50',
                'reference' => ' 0012345 ',
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('requisitions.show', $requisition))
            ->assertInertiaFlash('toast.message', "Registraste el depósito de $12,500.50 en {$requisition->number}.");

        $payment = $requisition->payments()->sole();
        $this->assertSame(PaymentType::Advance, $payment->type);
        $this->assertSame(PaymentMethod::Transfer, $payment->payment_method);
        $this->assertSame('12500.50', $payment->amount);
        $this->assertSame(now()->toDateString(), $payment->paid_on->toDateString());
        $this->assertSame('0012345', $payment->reference);
        $this->assertNotNull($payment->proof_path);
        Storage::disk('local')->assertExists($payment->proof_path);

        $confirmation = $payment->approvals()->sole();
        $this->assertSame(ApprovalStage::DepositConfirmation, $confirmation->stage);
        $this->assertSame(ApprovalDecision::Confirmed, $confirmation->decision);
        $this->assertTrue($confirmation->approver->is($this->requester));
        $this->assertTrue($confirmation->decided_at->equalTo(now()));

        $this->assertSame(RequisitionStatus::AdvanceReceived, $requisition->refresh()->status);
    }

    public function test_a_later_deposit_to_a_card_adds_up(): void
    {
        Storage::fake('local');
        $requisition = $this->authorizedRequisition(['status' => RequisitionStatus::AdvanceReceived]);
        Payment::factory()->for($requisition)->create(['amount' => '1000.00']);

        $this->actingAs($this->requester)
            ->post(route('requisitions.deposits.store', $requisition), $this->validPayload([
                'payment_method' => 'card',
                'amount' => '500.25',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(PaymentMethod::Card, $requisition->payments()->where('amount', '500.25')->sole()->payment_method);
        $this->assertSame('1500.25', $requisition->depositedAmount());
        $this->assertSame(RequisitionStatus::AdvanceReceived, $requisition->refresh()->status);
    }

    #[TestWith(['transfer'])]
    #[TestWith(['card'])]
    public function test_every_advance_needs_its_proof(string $paymentMethod): void
    {
        $requisition = $this->authorizedRequisition();

        $this->actingAs($this->requester)
            ->post(route('requisitions.deposits.store', $requisition), $this->validPayload(['payment_method' => $paymentMethod, 'proof' => null]))
            ->assertSessionHasErrors(['proof' => 'Adjunta el comprobante del depósito.']);

        $this->assertSame(0, $requisition->payments()->count());
    }

    /**
     * @param  array<string, string>  $overrides
     */
    #[DataProvider('invalidDeposits')]
    public function test_rejects_invalid_deposit_data(array $overrides, string $field, string $message): void
    {
        Storage::fake('local');
        $this->travelTo('2026-11-26 10:00:00');
        $requisition = $this->authorizedRequisition();

        $this->actingAs($this->requester)
            ->post(route('requisitions.deposits.store', $requisition), $this->validPayload($overrides))
            ->assertSessionHasErrors([$field => $message]);

        $this->assertSame(0, $requisition->payments()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    /**
     * @return array<string, array{array<string, string>, string, string}>
     */
    public static function invalidDeposits(): array
    {
        return [
            'zero amount' => [['amount' => '0'], 'amount', 'Escribe un importe mayor a cero, con hasta dos decimales.'],
            'three decimals' => [['amount' => '100.123'], 'amount', 'Escribe un importe mayor a cero, con hasta dos decimales.'],
            'date in the future' => [['paid_on' => '2026-11-27'], 'paid_on', 'La fecha no puede ser posterior a hoy.'],
            'unknown payment method' => [['payment_method' => 'cheque'], 'payment_method', 'Elige una forma de pago de la lista.'],
            'advance in cash' => [['payment_method' => 'cash'], 'payment_method', 'Elige una forma de pago de la lista.'],
        ];
    }

    public function test_rejects_a_proof_that_is_not_a_pdf_or_an_image_or_weighs_more_than_10_mb(): void
    {
        Storage::fake('local');
        $requisition = $this->authorizedRequisition();
        $invalidProofs = [
            'El comprobante debe ser PDF o imagen (JPG, PNG o WEBP).' => UploadedFile::fake()->create('comprobante.docx', 100),
            'El comprobante no puede pesar más de 10 MB.' => UploadedFile::fake()->create('comprobante.pdf', 10241, 'application/pdf'),
        ];

        foreach ($invalidProofs as $message => $proof) {
            $this->actingAs($this->requester)
                ->post(route('requisitions.deposits.store', $requisition), $this->validPayload(['proof' => $proof]))
                ->assertSessionHasErrors(['proof' => $message]);
        }

        $this->assertSame(0, $requisition->payments()->count());
    }

    public function test_only_the_requester_registers_the_deposit_and_only_once_it_is_authorized(): void
    {
        $authorized = $this->authorizedRequisition();
        $sent = $this->authorizedRequisition(['status' => RequisitionStatus::Submitted]);

        $this->actingAs($this->coordinator)
            ->post(route('requisitions.deposits.store', $authorized), $this->validPayload())
            ->assertForbidden();

        $this->actingAs($this->requester)
            ->post(route('requisitions.deposits.store', $sent), $this->validPayload())
            ->assertForbidden();

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_an_administrator_cannot_register_a_deposit_before_it_is_authorized(): void
    {
        $sent = $this->authorizedRequisition(['status' => RequisitionStatus::Submitted]);
        $administrator = User::factory()->create()->assignRole(Role::Admin);

        $this->actingAs($administrator)
            ->post(route('requisitions.deposits.store', $sent), $this->validPayload())
            ->assertSessionHasErrors(['requisition' => 'Solo se registran depósitos de requisiciones autorizadas.']);

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_whoever_can_see_the_requisition_opens_the_proof(): void
    {
        Storage::fake('local');
        $requisition = $this->authorizedRequisition();
        $payment = Payment::factory()->for($requisition)->create([
            'proof_path' => UploadedFile::fake()->create('transferencia.pdf', 50, 'application/pdf')->store("payments/{$requisition->id}", 'local'),
        ]);

        foreach ([$this->requester, $this->coordinator] as $viewer) {
            $this->actingAs($viewer)
                ->get(route('requisitions.deposits.proof', [$requisition, $payment]))
                ->assertOk()
                ->assertHeader('content-disposition', "inline; filename=comprobante-{$requisition->number}-{$payment->id}.pdf");
        }

        $this->actingAs($this->coordinator)
            ->head(route('requisitions.deposits.proof', [$requisition, $payment]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs(User::factory()->create()->assignRole(Role::Requester))
            ->get(route('requisitions.deposits.proof', [$requisition, $payment]))
            ->assertForbidden();
    }

    public function test_the_proof_of_another_requisition_is_not_found(): void
    {
        Storage::fake('local');
        $requisition = $this->authorizedRequisition();
        $otherPayment = Payment::factory()->create(['proof_path' => 'payments/1/otro.pdf']);
        Storage::disk('local')->put('payments/1/otro.pdf', 'PDF');

        $this->actingAs($this->requester)
            ->get(route('requisitions.deposits.proof', [$requisition, $otherPayment]))
            ->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function authorizedRequisition(array $attributes = []): Requisition
    {
        return Requisition::factory()->for($this->requester, 'requester')->create([
            'status' => RequisitionStatus::Approved,
            'approved_amount' => '12500.50',
            ...$attributes,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_filter([
            'paid_on' => now()->toDateString(),
            'amount' => '12500.50',
            'payment_method' => 'transfer',
            'reference' => null,
            'proof' => UploadedFile::fake()->image('transferencia.jpg'),
            ...$overrides,
        ], fn (mixed $value): bool => $value !== null);
    }
}
