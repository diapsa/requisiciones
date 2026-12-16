<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\EquipmentCondition;
use App\Enums\EquipmentPlace;
use App\Enums\RequisitionStatus;
use App\Enums\Role;
use App\Models\BusinessUnit;
use App\Models\Equipment;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\Requisition;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class EquipmentControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $coordinator;

    private BusinessUnit $city;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Storage::fake('local');
        $this->coordinator = User::factory()->create()->assignRole(Role::Coordinator);
        $this->city = BusinessUnit::factory()->create(['name' => 'Saltillo']);
    }

    public function test_the_list_shows_who_has_each_equipment_and_what_has_to_be_handed_out_or_received(): void
    {
        $requester = User::factory()->create(['name' => 'Luis Peña']);
        $outTrip = Requisition::factory()->for($requester, 'requester')->create(['status' => RequisitionStatus::AdvanceReceived]);
        $nextTrip = Requisition::factory()->for($requester, 'requester')->create(['status' => RequisitionStatus::Approved]);
        $unauthorizedTrip = Requisition::factory()->create(['status' => RequisitionStatus::Submitted]);
        $outEquipment = Equipment::factory()->create(['name' => 'Alineador']);
        $storedEquipment = Equipment::factory()->create(['name' => 'Cámara']);
        $outLoan = EquipmentLoan::factory()->for($outTrip)->for($outEquipment)->out()->create();
        $nextLoan = EquipmentLoan::factory()->for($nextTrip)->for($storedEquipment)->create();
        EquipmentLoan::factory()->for($unauthorizedTrip)->for($storedEquipment)->create();

        $this->actingAs($this->coordinator)
            ->get(route('equipment.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('equipment/index')
                ->has('equipment', 2)
                ->where('equipment.0.status', 'out')
                ->where('equipment.0.holder', 'Luis Peña')
                ->where('equipment.1.status', 'available')
                ->where('equipment.1.holder', null)
                ->has('toHandOut', 1)
                ->where('toHandOut.0.id', $nextLoan->id)
                ->has('toReceive', 1)
                ->where('toReceive.0.id', $outLoan->id));
    }

    public function test_an_equipment_is_saved_with_its_calibration(): void
    {
        $this->actingAs($this->coordinator)
            ->post(route('equipment.store'), $this->validPayload([
                'calibration' => UploadedFile::fake()->create('certificado.pdf', 200, 'application/pdf'),
            ]))
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.message', 'Equipo creado. Agrega los artículos que incluye.');

        $equipment = Equipment::query()->sole();
        $this->assertSame('UP15000', $equipment->name);
        $this->assertSame(EquipmentPlace::Safe, $equipment->place);
        $this->assertTrue($equipment->is_active);
        Storage::disk('local')->assertExists((string) $equipment->calibration_path);

        $this->get(route('equipment.calibration', $equipment))
            ->assertOk()
            ->assertHeader('content-disposition', "inline; filename=calibracion-{$equipment->id}.pdf");

        $this->head(route('equipment.calibration', $equipment))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_a_new_calibration_replaces_the_saved_one_and_editing_without_one_keeps_it(): void
    {
        $savedCalibration = (string) UploadedFile::fake()->image('vieja.jpg')->store('equipment-calibrations', 'local');
        $equipment = Equipment::factory()->create(['calibration_path' => $savedCalibration]);

        $this->actingAs($this->coordinator)
            ->put(route('equipment.update', $equipment), $this->validPayload())
            ->assertSessionHasNoErrors();
        $this->assertSame($savedCalibration, $equipment->refresh()->calibration_path);

        $this->put(route('equipment.update', $equipment), $this->validPayload([
            'calibration' => UploadedFile::fake()->image('nueva.jpg'),
        ]))->assertSessionHasNoErrors();

        $this->assertNotSame($savedCalibration, $equipment->refresh()->calibration_path);
        $this->assertSame([$equipment->calibration_path], Storage::disk('local')->allFiles());
    }

    public function test_an_equipment_without_calibration_has_no_file_to_open(): void
    {
        $this->actingAs($this->coordinator)
            ->get(route('equipment.calibration', Equipment::factory()->create()))
            ->assertNotFound();
    }

    public function test_an_equipment_registered_by_mistake_is_deleted_with_its_calibration(): void
    {
        $calibration = (string) UploadedFile::fake()->image('calibracion.jpg')->store('equipment-calibrations', 'local');
        $equipment = Equipment::factory()->create(['calibration_path' => $calibration]);

        $this->actingAs($this->coordinator)
            ->delete(route('equipment.destroy', $equipment))
            ->assertRedirect(route('equipment.index'));

        $this->assertModelMissing($equipment);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_an_equipment_some_requisition_asked_for_cannot_be_deleted(): void
    {
        $loan = EquipmentLoan::factory()->create();

        $this->actingAs($this->coordinator)
            ->delete(route('equipment.destroy', $loan->equipment_id))
            ->assertRedirect(route('equipment.show', $loan->equipment_id))
            ->assertInertiaFlash('toast.type', 'error');

        $this->assertModelExists($loan);
        $this->assertDatabaseCount('equipment', 1);
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function test_an_equipment_that_has_had_articles_cannot_be_deleted(bool $isRetired): void
    {
        $item = EquipmentItem::factory()->create(['deleted_at' => $isRetired ? now() : null]);

        $this->actingAs($this->coordinator)
            ->delete(route('equipment.destroy', $item->equipment_id))
            ->assertInertiaFlash('toast.type', 'error');

        $this->assertDatabaseCount('equipment', 1);
    }

    public function test_the_page_of_an_equipment_shows_its_articles_its_current_trip_and_its_history(): void
    {
        $equipment = Equipment::factory()->create();
        EquipmentItem::factory()->for($equipment)->create(['condition' => EquipmentCondition::Missing]);
        $trip = Requisition::factory()->for(User::factory()->create(['name' => 'Luis Peña']), 'requester')->create();
        EquipmentLoan::factory()->for($equipment)->for($trip)->out()->create();
        EquipmentLoan::factory()->for($equipment)->create();

        $this->actingAs($this->coordinator)
            ->get(route('equipment.show', $equipment))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('equipment/show')
                ->where('equipment.status', 'out')
                ->where('equipment.trip.number', $trip->number)
                ->where('equipment.trip.requester', 'Luis Peña')
                ->where('items.0.condition_label', 'Falta')
                ->has('loans.data', 1));
    }

    public function test_the_trips_of_an_equipment_show_25_per_page_apart_from_its_history(): void
    {
        $equipment = Equipment::factory()->create();
        EquipmentLoan::factory()->count(26)->for($equipment)->out()->create();

        $nextPage = $this->actingAs($this->coordinator)
            ->get(route('equipment.show', $equipment))
            ->assertInertia(fn (Assert $page) => $page
                ->has('loans.data', 25)
                ->where('loans.total', 26)
            )
            ->inertiaProps('loans.next_page_url');

        $this->assertIsString($nextPage);
        $this->assertStringContainsString('loans_page=2', $nextPage);
        $this->assertStringEndsWith('#loans', $nextPage);

        $this->get($nextPage)
            ->assertInertia(fn (Assert $page) => $page
                ->has('loans.data', 1)
                ->where('events.current_page', 1)
            );
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidEquipment')]
    public function test_rejects_an_invalid_equipment(array $overrides, string $field, string $message): void
    {
        Equipment::factory()->create(['serial_number' => '111']);

        $this->actingAs($this->coordinator)
            ->post(route('equipment.store'), $this->validPayload($overrides))
            ->assertSessionHasErrors([$field => $message]);

        $this->assertDatabaseCount('equipment', 1);
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidEquipment(): array
    {
        return [
            'without name' => [['name' => ''], 'name', 'Escribe el nombre del equipo.'],
            'repeated serial number' => [['serial_number' => '111'], 'serial_number', 'Ya hay un equipo con ese número de serie.'],
            'unknown city' => [['business_unit_id' => 999], 'business_unit_id', 'Elige en qué ciudad está el equipo.'],
            'unknown place' => [['place' => 'field'], 'place', 'Elige en qué lugar se guarda.'],
            'unknown condition' => [['condition' => 'new'], 'condition', 'Elige el estado del equipo.'],
            'bought in the future' => [['purchased_on' => '2999-01-01'], 'purchased_on', 'La fecha de compra no puede ser posterior a hoy.'],
            'calibration that is not a document' => [['calibration' => UploadedFile::fake()->create('calibracion.xlsx')], 'calibration', 'La calibración debe ser PDF, JPG, PNG o WEBP.'],
        ];
    }

    public function test_an_equipment_keeps_its_own_serial_number_when_edited(): void
    {
        $equipment = Equipment::factory()->create(['serial_number' => '111']);

        $this->actingAs($this->coordinator)
            ->put(route('equipment.update', $equipment), $this->validPayload(['serial_number' => '111']))
            ->assertSessionHasNoErrors();
    }

    public function test_an_article_is_added_and_edited(): void
    {
        $equipment = Equipment::factory()->create();
        $article = [
            'name' => 'Batería Li',
            'serial_number' => 'BT-0001',
            'business_unit_id' => $this->city->id,
            'place' => 'office',
            'condition' => 'good',
        ];

        $this->actingAs($this->coordinator)
            ->post(route('equipment.items.store', $equipment), $article)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('equipment.show', $equipment));
        $item = $equipment->items()->sole();
        $this->assertSame('Batería Li', $item->name);
        $this->assertSame('BT-0001', $item->serial_number);

        $this->put(route('equipment.items.update', [$equipment, $item]), [...$article, 'name' => 'Batería de litio'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Batería de litio', $item->refresh()->name);
    }

    public function test_two_articles_do_not_share_a_serial_number(): void
    {
        $taken = EquipmentItem::factory()->create(['serial_number' => 'BT-0001']);
        $equipment = Equipment::factory()->create();
        $article = ['name' => 'Batería', 'serial_number' => 'BT-0001', 'business_unit_id' => $this->city->id, 'place' => 'office', 'condition' => 'good'];

        $this->actingAs($this->coordinator)
            ->post(route('equipment.items.store', $equipment), $article)
            ->assertSessionHasErrors(['serial_number' => 'Ese número de serie ya lo tiene otro artículo.']);

        $taken->delete();
        $this->post(route('equipment.items.store', $equipment), $article)->assertSessionHasNoErrors();
    }

    public function test_an_article_of_another_equipment_is_not_found(): void
    {
        $item = EquipmentItem::factory()->create();

        $this->actingAs($this->coordinator)
            ->delete(route('equipment.items.destroy', [Equipment::factory()->create(), $item]))
            ->assertNotFound();

        $this->assertModelExists($item);
    }

    public function test_rejects_an_invalid_article(): void
    {
        $this->actingAs($this->coordinator)
            ->post(route('equipment.items.store', Equipment::factory()->create()), ['name' => '', 'serial_number' => ''])
            ->assertSessionHasErrors([
                'name' => 'Escribe qué artículo es.',
                'serial_number' => 'Escribe el número de serie de la pieza. Si no trae, ponle una etiqueta con un número propio.',
                'business_unit_id' => 'Elige en qué ciudad está el artículo.',
                'place' => 'Elige en qué lugar se guarda.',
                'condition' => 'Elige el estado del artículo.',
            ]);

        $this->assertDatabaseCount('equipment_items', 0);
    }

    public function test_the_requester_does_not_manage_the_equipment(): void
    {
        $equipment = Equipment::factory()->create();
        $requester = User::factory()->create()->assignRole(Role::Requester);

        $this->actingAs($requester)->get(route('equipment.index'))->assertForbidden();
        $this->get(route('equipment.show', $equipment))->assertForbidden();
        $this->get(route('equipment.calibration', $equipment))->assertForbidden();
        $this->post(route('equipment.store'), $this->validPayload())->assertForbidden();
        $this->put(route('equipment.update', $equipment), $this->validPayload())->assertForbidden();
        $this->delete(route('equipment.destroy', $equipment))->assertForbidden();

        $this->assertDatabaseCount('equipment', 1);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return [
            'name' => 'UP15000',
            'description' => 'Equipo de ultrasonido',
            'serial_number' => '201500049A',
            'business_unit_id' => $this->city->id,
            'place' => 'safe',
            'case_business_unit_id' => '',
            'condition' => 'good',
            'is_active' => '1',
            ...$overrides,
        ];
    }
}
