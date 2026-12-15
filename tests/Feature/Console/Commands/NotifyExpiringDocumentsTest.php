<?php

namespace Tests\Feature\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use App\Models\Vehicle;
use App\Notifications\VehicleDocumentsExpiring;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class NotifyExpiringDocumentsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-14 08:00:00');
        $this->seed(RolePermissionSeeder::class);
        $this->admin = User::factory()->create(['name' => 'Ana Ruiz'])->assignRole(Role::Admin);
        $this->vehicle = Vehicle::factory()->create(['model' => 'Nissan NP300', 'plate_number' => 'ABC-123', 'insurance_expires_on' => '2027-06-30']);
    }

    public function test_emails_each_document_once_when_it_is_close_and_once_when_it_expires(): void
    {
        Notification::fake();
        $this->vehicle->update(['insurance_expires_on' => '2026-12-20']);

        $this->artisan('vehicles:notify-expiring-documents')->assertSuccessful();
        $this->artisan('vehicles:notify-expiring-documents')->assertSuccessful();
        Notification::assertSentToTimes($this->admin, VehicleDocumentsExpiring::class, 1);

        $this->travelTo('2026-12-21 08:00:00');
        $this->artisan('vehicles:notify-expiring-documents')->assertSuccessful();
        $this->travelTo('2026-12-22 08:00:00');
        $this->artisan('vehicles:notify-expiring-documents')->assertSuccessful();
        Notification::assertSentToTimes($this->admin, VehicleDocumentsExpiring::class, 2);

        $this->vehicle->update(['insurance_expires_on' => '2027-01-05']);
        $this->artisan('vehicles:notify-expiring-documents')->assertSuccessful();
        Notification::assertSentToTimes($this->admin, VehicleDocumentsExpiring::class, 3);
    }

    public function test_the_insurance_and_the_verification_are_emailed_apart(): void
    {
        Notification::fake();
        $this->vehicle->update(['insurance_expires_on' => '2026-12-20']);
        $this->artisan('vehicles:notify-expiring-documents')->assertSuccessful();

        $this->vehicle->update(['verification_expires_on' => '2026-12-24']);
        $this->artisan('vehicles:notify-expiring-documents')->assertSuccessful();

        Notification::assertSentToTimes($this->admin, VehicleDocumentsExpiring::class, 2);
        Notification::assertSentTo($this->admin, fn (VehicleDocumentsExpiring $notification): bool => array_column($notification->vehicles[0]['document_warnings'], 'document') === ['verification']);
    }

    #[TestWith(['2026-12-29', true])]
    #[TestWith(['2026-12-30', false])]
    #[TestWith(['2026-12-14', true])]
    #[TestWith(['2026-12-13', true])]
    public function test_warns_from_15_days_before_the_document_expires(string $expiresOn, bool $isWarned): void
    {
        Notification::fake();
        $this->vehicle->update(['verification_expires_on' => $expiresOn]);

        $this->artisan('vehicles:notify-expiring-documents')->assertSuccessful();

        Notification::assertSentToTimes($this->admin, VehicleDocumentsExpiring::class, $isWarned ? 1 : 0);
    }

    public function test_only_writes_to_active_accounts_that_look_after_the_vehicles(): void
    {
        Notification::fake();
        $manager = User::factory()->create()->assignRole(Role::Manager);
        $coordinator = User::factory()->create()->assignRole(Role::Coordinator);
        $requester = User::factory()->create()->assignRole(Role::Requester);
        $invited = User::factory()->unverified()->create()->assignRole(Role::Admin);
        $deactivated = User::factory()->deactivated()->create()->assignRole(Role::Admin);
        $this->vehicle->update(['insurance_expires_on' => '2026-12-20']);

        $this->artisan('vehicles:notify-expiring-documents')->assertSuccessful();

        Notification::assertSentTo([$this->admin, $manager, $coordinator], VehicleDocumentsExpiring::class);
        Notification::assertNotSentTo([$requester, $invited, $deactivated], VehicleDocumentsExpiring::class);
    }

    public function test_sends_nothing_for_an_inactive_vehicle(): void
    {
        Notification::fake();
        Vehicle::factory()->inactive()->create(['insurance_expires_on' => '2026-11-30']);

        $this->artisan('vehicles:notify-expiring-documents')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_the_email_says_what_expires_and_links_to_the_vehicles(): void
    {
        Notification::fake();
        $this->vehicle->update(['insurance_expires_on' => '2026-12-17', 'verification_expires_on' => '2026-12-10']);

        $this->artisan('vehicles:notify-expiring-documents')->assertSuccessful();

        Notification::assertSentTo($this->admin, function (VehicleDocumentsExpiring $notification): bool {
            $mail = $notification->toMail($this->admin);
            $html = (string) $mail->render();
            $text = view('mail.vehicle-documents-expiring-text', $mail->data())->render();

            $this->assertSame('Renueva el seguro y la verificación de Nissan NP300', $mail->subject);

            foreach ([$html, $text] as $content) {
                $this->assertStringContainsString('Hola, Ana Ruiz. Hay 1 documento vencido y 1 por vencer.', $content);
                $this->assertStringContainsString('ABC-123', $content);
                $this->assertStringContainsString('Vence el 17/12/2026', $content);
                $this->assertStringContainsString('Vence en 3 días', $content);
                $this->assertStringContainsString('Venció el 10/12/2026', $content);
                $this->assertStringContainsString('Vencido hace 4 días', $content);
                $this->assertStringContainsString(route('vehicles.index'), $content);
            }

            return true;
        });
    }

    public function test_tries_again_on_the_next_run_when_the_email_could_not_be_sent(): void
    {
        $this->vehicle->update(['insurance_expires_on' => '2026-12-20']);
        Mail::shouldReceive('mailer')->andThrow(new TransportException('Connection refused'));

        $this->artisan('vehicles:notify-expiring-documents')->assertFailed();

        $this->assertNull($this->vehicle->refresh()->getAttribute('insurance_last_notice'));
    }
}
