<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\FuelLevel;
use App\Enums\InspectionMoment;
use App\Enums\InspectionResult;
use App\Enums\RequisitionStatus;
use App\Enums\Role;
use App\Enums\VehicleCheckPoint;
use App\Enums\VehicleShot;
use App\Models\Requisition;
use App\Models\RequisitionItem;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleInspection;
use App\Models\VehicleInspectionShot;
use App\Notifications\VehicleInspectionAssigned;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class VehicleInspectionControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $requester;

    private User $inspector;

    private User $coordinator;

    private Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->seed(RolePermissionSeeder::class);
        $this->requester = User::factory()->create()->assignRole(Role::Requester);
        $this->inspector = User::factory()->create(['name' => 'Raúl Ortega'])->assignRole(Role::Requester);
        $this->coordinator = User::factory()->create(['name' => 'Laura Méndez'])->assignRole(Role::Coordinator);
        $this->vehicle = Vehicle::factory()->create(['model' => 'Nissan NP300', 'plate_number' => 'ABC-123']);
    }

    public function test_the_requester_assigns_who_checks_the_vehicle_and_it_stays_pending(): void
    {
        Notification::fake();
        $requisition = $this->tripByCar();

        $this->actingAs($this->requester)
            ->post(route('requisitions.vehicle-inspections.store', $requisition), [
                'vehicle_id' => $this->vehicle->id,
                'inspector_id' => $this->inspector->id,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('requisitions.show', $requisition))
            ->assertInertiaFlash('toast.message', 'Raúl Ortega quedó a cargo de la revisión del vehículo.');

        $inspection = $requisition->vehicleInspections()->sole();
        $this->assertTrue($inspection->vehicle->is($this->vehicle));
        $this->assertTrue($inspection->inspector->is($this->inspector));
        $this->assertTrue($inspection->assignedBy->is($this->requester));
        $this->assertTrue($inspection->isPending());
        $this->assertSame(0, $inspection->items()->count());
        Notification::assertSentTo($this->inspector, VehicleInspectionAssigned::class);
    }

    public function test_the_email_to_the_responsible_person_says_which_vehicle_and_trip_and_links_to_it(): void
    {
        $this->requester->update(['name' => 'Marta Salas']);
        $requisition = $this->tripByCar(['service_description' => 'Visita a planta', 'starts_on' => '2026-12-14']);
        $mail = (new VehicleInspectionAssigned($this->inspection($requisition), $this->requester))->toMail($this->inspector);
        $html = (string) $mail->render();
        $text = view('mail.vehicle-inspection-assigned-text', $mail->data())->render();

        $this->assertSame('Te toca revisar Nissan NP300', $mail->subject);

        foreach ([$html, $text] as $content) {
            $this->assertStringContainsString('Hola, Raúl Ortega. Marta Salas te dejó a cargo de revisar el vehículo de su viaje.', $content);
            $this->assertStringContainsString('Nissan NP300 · ABC-123', $content);
            $this->assertStringContainsString((string) $requisition->number, $content);
            $this->assertStringContainsString('Visita a planta', $content);
            $this->assertStringContainsString('14/12/2026', $content);
            $this->assertStringContainsString(route('requisitions.show', $requisition), $content);
        }
    }

    public function test_no_email_when_the_requester_checks_the_vehicle_or_the_responsible_person_stays_the_same(): void
    {
        Notification::fake();
        $requisition = $this->tripByCar();

        $this->actingAs($this->requester)
            ->post(route('requisitions.vehicle-inspections.store', $requisition), ['vehicle_id' => $this->vehicle->id, 'inspector_id' => $this->requester->id])
            ->assertSessionHasNoErrors();

        $inspection = $requisition->vehicleInspections()->sole();
        $inspection->update(['inspector_id' => $this->inspector->id]);

        $this->actingAs($this->requester)
            ->put(route('requisitions.vehicle-inspections.assignment.update', [$requisition, $inspection]), ['inspector_id' => $this->inspector->id])
            ->assertSessionHasNoErrors();

        Notification::assertNothingSent();
    }

    public function test_the_assignment_stays_when_the_email_cannot_be_sent(): void
    {
        $requisition = $this->tripByCar();
        Mail::shouldReceive('mailer')->andThrow(new TransportException('Connection refused'));

        $this->actingAs($this->requester)
            ->post(route('requisitions.vehicle-inspections.store', $requisition), ['vehicle_id' => $this->vehicle->id, 'inspector_id' => $this->inspector->id])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('requisitions.show', $requisition));

        $this->assertTrue($requisition->vehicleInspections()->sole()->inspector->is($this->inspector));
    }

    public function test_the_responsible_person_must_be_an_active_user(): void
    {
        $requisition = $this->tripByCar();
        $invited = User::factory()->unverified()->create()->assignRole(Role::Requester);
        $deactivated = User::factory()->deactivated()->create()->assignRole(Role::Requester);

        foreach ([$invited, $deactivated] as $inactiveUser) {
            $this->actingAs($this->requester)
                ->post(route('requisitions.vehicle-inspections.store', $requisition), [
                    'vehicle_id' => $this->vehicle->id,
                    'inspector_id' => $inactiveUser->id,
                ])
                ->assertSessionHasErrors(['inspector_id' => 'Elige a un usuario activo de la lista.']);
        }

        $this->assertDatabaseCount('vehicle_inspections', 0);
    }

    public function test_only_a_vehicle_of_the_trip_gets_a_responsible_person_and_only_once(): void
    {
        $requisition = $this->tripByCar();
        $otherVehicle = Vehicle::factory()->create();

        $this->actingAs($this->requester)
            ->post(route('requisitions.vehicle-inspections.store', $requisition), ['vehicle_id' => $otherVehicle->id, 'inspector_id' => $this->inspector->id])
            ->assertSessionHasErrors(['vehicle_id' => 'Ese vehículo no va en el viaje.']);

        $this->inspection($requisition);

        $this->actingAs($this->requester)
            ->post(route('requisitions.vehicle-inspections.store', $requisition), ['vehicle_id' => $this->vehicle->id, 'inspector_id' => $this->inspector->id])
            ->assertSessionHasErrors(['vehicle_id' => 'Ese vehículo ya tiene responsable de revisión.']);

        $this->assertDatabaseCount('vehicle_inspections', 1);
    }

    public function test_only_the_requester_assigns_the_responsible_person(): void
    {
        $requisition = $this->tripByCar(['status' => RequisitionStatus::Submitted]);

        $this->actingAs($this->coordinator)
            ->post(route('requisitions.vehicle-inspections.store', $requisition), ['vehicle_id' => $this->vehicle->id, 'inspector_id' => $this->coordinator->id])
            ->assertForbidden();

        $this->assertDatabaseCount('vehicle_inspections', 0);
    }

    public function test_the_requester_changes_the_responsible_person_while_the_check_is_pending(): void
    {
        Notification::fake();
        $requisition = $this->tripByCar();
        $inspection = $this->inspection($requisition);
        $replacement = User::factory()->create(['name' => 'Sofía Ramos'])->assignRole(Role::Requester);

        $this->actingAs($this->requester)
            ->put(route('requisitions.vehicle-inspections.assignment.update', [$requisition, $inspection]), ['inspector_id' => $replacement->id])
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.message', 'Ahora Sofía Ramos está a cargo de la revisión del vehículo.');

        $this->assertTrue($inspection->refresh()->inspector->is($replacement));
        Notification::assertSentTo($replacement, VehicleInspectionAssigned::class);

        $inspection->update(['inspected_at' => now()]);

        $this->actingAs($this->requester)
            ->put(route('requisitions.vehicle-inspections.assignment.update', [$requisition, $inspection]), ['inspector_id' => $this->inspector->id])
            ->assertForbidden();

        $this->assertTrue($inspection->refresh()->inspector->is($replacement));
    }

    public function test_the_responsible_person_fills_in_the_checklist_with_a_photo_of_what_needs_attention(): void
    {
        Storage::fake('local');
        $this->freezeSecond();
        $requisition = $this->tripByCar();
        $inspection = $this->inspection($requisition);

        $this->actingAs($this->inspector)
            ->put(route('requisitions.vehicle-inspections.update', [$requisition, $inspection]), $this->validPayload([
                'departure_km' => '45200',
                'departure_fuel_level' => 'half',
                'notes' => ' Lleva cadenas en la caja ',
                'items' => [
                    'tires' => [
                        'result' => 'needs_attention',
                        'comment' => ' Llanta trasera izquierda baja ',
                        'photo' => UploadedFile::fake()->image('llanta.jpg'),
                    ],
                    'air_conditioning' => ['result' => 'not_applicable'],
                ],
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('requisitions.show', $requisition))
            ->assertInertiaFlash('toast.message', 'Se guardó la revisión. Un punto requiere atención.');

        $inspection->refresh();
        $this->assertFalse($inspection->isPending());
        $this->assertTrue($inspection->inspected_at?->equalTo(now()));
        $this->assertTrue($inspection->inspector->is($this->inspector));
        $this->assertSame(45200, $inspection->departure_km);
        $this->assertSame(FuelLevel::Half, $inspection->departure_fuel_level);
        $this->assertNull($inspection->arrival_km);
        $this->assertSame('Lleva cadenas en la caja', $inspection->notes);
        $this->assertSame(count(VehicleCheckPoint::asked()), $inspection->items()->count());

        $tires = $inspection->items()->where('check_point', VehicleCheckPoint::Tires)->sole();
        $this->assertSame(InspectionResult::NeedsAttention, $tires->result);
        $this->assertSame('Llanta trasera izquierda baja', $tires->comment);
        $this->assertNotNull($tires->photo_path);
        Storage::disk('local')->assertExists($tires->photo_path);

        $this->assertSame(InspectionResult::NotApplicable, $inspection->items()->where('check_point', VehicleCheckPoint::AirConditioning)->sole()->result);
        $this->assertSame(count(VehicleCheckPoint::asked()) - 2, $inspection->items()->where('result', InspectionResult::Ok)->count());
    }

    public function test_checking_the_vehicle_again_replaces_the_results_and_the_photos(): void
    {
        Storage::fake('local');
        $requisition = $this->tripByCar(['status' => RequisitionStatus::Approved]);
        $inspection = $this->inspection($requisition, filled: true);
        $oldTiresPhoto = UploadedFile::fake()->image('antes.jpg')->store("vehicle-inspections/{$requisition->id}", 'local');
        $oldBrakesPhoto = UploadedFile::fake()->image('frenos.jpg')->store("vehicle-inspections/{$requisition->id}", 'local');
        $keptLightsPhoto = UploadedFile::fake()->image('luces.jpg')->store("vehicle-inspections/{$requisition->id}", 'local');
        $inspection->items()->where('check_point', VehicleCheckPoint::Tires)->update(['photo_path' => $oldTiresPhoto]);
        $inspection->items()->where('check_point', VehicleCheckPoint::Brakes)->update(['photo_path' => $oldBrakesPhoto]);
        $inspection->items()->where('check_point', VehicleCheckPoint::Lights)->update(['photo_path' => $keptLightsPhoto]);

        $this->actingAs($this->inspector)
            ->put(route('requisitions.vehicle-inspections.update', [$requisition, $inspection]), $this->validPayload([
                'items' => [
                    'tires' => ['result' => 'ok', 'photo' => UploadedFile::fake()->image('despues.jpg')],
                    'brakes' => ['result' => 'ok', 'remove_photo' => '1'],
                ],
            ]))
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.message', 'Se guardó la revisión del vehículo.');

        $this->assertSame(count(VehicleCheckPoint::asked()), $inspection->items()->count());

        $tiresPhoto = $inspection->items()->where('check_point', VehicleCheckPoint::Tires)->sole()->photo_path;
        $this->assertNotNull($tiresPhoto);
        $this->assertNotSame($oldTiresPhoto, $tiresPhoto);
        $this->assertNull($inspection->items()->where('check_point', VehicleCheckPoint::Brakes)->sole()->photo_path);
        $this->assertSame($keptLightsPhoto, $inspection->items()->where('check_point', VehicleCheckPoint::Lights)->sole()->photo_path);

        Storage::disk('local')->assertExists([$tiresPhoto, $keptLightsPhoto]);
        Storage::disk('local')->assertMissing([$oldTiresPhoto, $oldBrakesPhoto]);
    }

    public function test_a_point_that_is_no_longer_asked_stays_until_the_vehicle_is_checked_again(): void
    {
        $requisition = $this->tripByCar(['status' => RequisitionStatus::Approved]);
        $inspection = $this->inspection($requisition, filled: true);
        $inspection->items()->create([
            'check_point' => VehicleCheckPoint::PlannedRoute,
            'result' => InspectionResult::NeedsAttention,
            'comment' => 'Falta definir las casetas',
        ]);
        $routePosition = count(VehicleCheckPoint::asked());

        $this->actingAs($this->inspector)
            ->get(route('requisitions.show', $requisition))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where("vehicleInspections.0.inspection.items.{$routePosition}.check_point", 'planned_route')
                ->where("vehicleInspections.0.inspection.items.{$routePosition}.comment", 'Falta definir las casetas'));

        $this->put(route('requisitions.vehicle-inspections.update', [$requisition, $inspection]), $this->validPayload())
            ->assertSessionHasNoErrors();

        $this->assertFalse($inspection->items()->where('check_point', VehicleCheckPoint::PlannedRoute)->exists());
        $this->assertSame(0, $inspection->refresh()->attentionCount());
    }

    public function test_every_point_needs_a_result_and_what_needs_attention_needs_a_comment(): void
    {
        $requisition = $this->tripByCar();
        $inspection = $this->inspection($requisition);
        $payload = $this->validPayload(['items' => ['coolant' => ['result' => 'needs_attention', 'comment' => '  ']]]);
        unset($payload['items']['brakes']);

        $this->actingAs($this->inspector)
            ->put(route('requisitions.vehicle-inspections.update', [$requisition, $inspection]), $payload)
            ->assertSessionHasErrors([
                'items.brakes.result' => 'Marca cómo encontraste este punto.',
                'items.coolant.comment' => 'Explica qué requiere atención.',
            ]);

        $this->assertTrue($inspection->refresh()->isPending());
    }

    public function test_a_missing_document_needs_no_comment_and_still_warns(): void
    {
        $requisition = $this->tripByCar();
        $inspection = $this->inspection($requisition);

        $this->actingAs($this->inspector)
            ->put(route('requisitions.vehicle-inspections.update', [$requisition, $inspection]), $this->validPayload(['items' => [
                'registration_card' => ['result' => 'needs_attention'],
                'insurance_policy' => ['result' => 'needs_attention'],
            ]]))
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.message', 'Se guardó la revisión. 2 puntos requieren atención.');

        $this->assertSame(2, $inspection->refresh()->attentionCount());
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidChecklists')]
    public function test_rejects_invalid_checklist_data(array $overrides, string $field, string $message): void
    {
        Storage::fake('local');
        $requisition = $this->tripByCar();
        $inspection = $this->inspection($requisition);

        $this->actingAs($this->inspector)
            ->put(route('requisitions.vehicle-inspections.update', [$requisition, $inspection]), $this->validPayload($overrides))
            ->assertSessionHasErrors([$field => $message]);

        $this->assertTrue($inspection->refresh()->isPending());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidChecklists(): array
    {
        return [
            'no departure odometer' => [['departure_km' => ''], 'departure_km', 'Escribe el kilometraje con el que sale el vehículo.'],
            'odometer with a decimal point' => [['departure_km' => '45200.5'], 'departure_km', 'Escribe el kilometraje en números enteros, sin puntos ni comas.'],
            'no fuel level' => [['departure_fuel_level' => ''], 'departure_fuel_level', 'Marca el nivel de combustible con el que sale.'],
            'unknown fuel level' => [['departure_fuel_level' => 'empty'], 'departure_fuel_level', 'Elige un nivel de combustible de la lista.'],
            'unknown result' => [['items' => ['tires' => ['result' => 'regular']]], 'items.tires.result', 'Elige una de las tres opciones.'],
            'photo that is not an image' => [['items' => ['tires' => ['result' => 'ok', 'photo' => UploadedFile::fake()->create('llanta.pdf', 50, 'application/pdf')]]], 'items.tires.photo', 'La foto debe ser JPG, PNG o WEBP.'],
            'photo over 10 MB' => [['items' => ['tires' => ['result' => 'ok', 'photo' => UploadedFile::fake()->image('llanta.jpg')->size(10241)]]], 'items.tires.photo', 'La foto no puede pesar más de 10 MB.'],
        ];
    }

    public function test_only_the_responsible_person_fills_in_the_checklist(): void
    {
        $requisition = $this->tripByCar();
        $inspection = $this->inspection($requisition);

        foreach ([$this->requester, $this->coordinator] as $user) {
            $this->actingAs($user)
                ->put(route('requisitions.vehicle-inspections.update', [$requisition, $inspection]), $this->validPayload())
                ->assertForbidden();
        }

        $this->assertTrue($inspection->refresh()->isPending());
    }

    #[DataProvider('statusesWithoutInspection')]
    public function test_not_even_an_administrator_changes_the_inspection_of_a_finished_requisition(RequisitionStatus $status): void
    {
        $requisition = $this->tripByCar(['status' => $status]);
        $inspection = $this->inspection($requisition, filled: true);
        $administrator = User::factory()->create()->assignRole(Role::Admin);

        $this->actingAs($administrator)
            ->put(route('requisitions.vehicle-inspections.update', [$requisition, $inspection]), $this->validPayload([
                'items' => ['tires' => ['result' => 'needs_attention', 'comment' => 'Cambio tardío']],
            ]))
            ->assertSessionHasErrors(['requisition' => 'La revisión del vehículo ya no se puede cambiar en esta requisición.']);

        $this->actingAs($administrator)
            ->put(route('requisitions.vehicle-inspections.assignment.update', [$requisition, $inspection]), ['inspector_id' => $administrator->id])
            ->assertSessionHasErrors(['requisition' => 'La revisión del vehículo ya no se puede cambiar en esta requisición.']);

        $this->assertSame(0, $inspection->items()->where('result', InspectionResult::NeedsAttention)->count());
        $this->assertTrue($inspection->refresh()->inspector->is($this->inspector));
    }

    /**
     * @return array<string, array{RequisitionStatus}>
     */
    public static function statusesWithoutInspection(): array
    {
        return [
            'rejected' => [RequisitionStatus::Rejected],
            'cancelled' => [RequisitionStatus::Cancelled],
        ];
    }

    public function test_the_inspection_of_another_requisition_is_not_found(): void
    {
        $requisition = $this->tripByCar();
        $otherInspection = $this->inspection($this->tripByCar());

        $this->actingAs($this->inspector)
            ->put(route('requisitions.vehicle-inspections.update', [$requisition, $otherInspection]), $this->validPayload())
            ->assertNotFound();
    }

    public function test_a_point_that_needs_attention_does_not_stop_the_requisition_from_being_sent(): void
    {
        $requisition = $this->tripByCar();
        VehicleInspection::factory()->for($requisition)->for($this->vehicle)->withAllPoints(InspectionResult::NeedsAttention)->create();

        $this->actingAs($this->requester)
            ->post(route('requisitions.submission.store', $requisition), ['terms' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertSame(RequisitionStatus::Submitted, $requisition->refresh()->status);
    }

    public function test_the_requester_sees_the_active_users_to_assign_while_nobody_checks_the_vehicle(): void
    {
        $requisition = $this->tripByCar();
        User::factory()->unverified()->create(['name' => 'Invitado Pendiente']);
        User::factory()->deactivated()->create(['name' => 'Usuario Desactivado']);

        $this->actingAs($this->requester)
            ->get(route('requisitions.show', $requisition))
            ->assertInertia(fn (Assert $page) => $page
                ->where('can.assignInspectors', true)
                ->has('vehicleInspections', 1)
                ->where('vehicleInspections.0.vehicle.id', $this->vehicle->id)
                ->where('vehicleInspections.0.inspection', null)
                ->where('inspectionOptions.inspectors', fn ($inspectors): bool => collect($inspectors)->pluck('name')->contains('Raúl Ortega')
                    && ! collect($inspectors)->pluck('name')->contains('Invitado Pendiente')
                    && ! collect($inspectors)->pluck('name')->contains('Usuario Desactivado'))
            );
    }

    public function test_the_responsible_person_opens_the_requisition_and_finds_it_in_their_list(): void
    {
        $requisition = $this->tripByCar();
        $this->inspection($requisition);

        $this->actingAs($this->inspector)
            ->get(route('requisitions.show', $requisition))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('can.assignInspectors', false)
                ->where('inspectionOptions.inspectors', [])
                ->where('vehicleInspections.0.inspection.inspector', 'Raúl Ortega')
                ->where('vehicleInspections.0.inspection.inspected_at', null)
                ->where('vehicleInspections.0.inspection.can_fill', true)
                ->where('vehicleInspections.0.inspection.can_reassign', false)
            );

        $this->actingAs($this->inspector)
            ->get(route('requisitions.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('assignedInspections', 1)
                ->where('assignedInspections.0.requisition_id', $requisition->id)
                ->where('assignedInspections.0.vehicle.model', 'Nissan NP300')
            );
    }

    public function test_the_checklist_shows_the_last_odometer_reading_of_the_previous_trip(): void
    {
        $older = $this->tripByCar(['starts_on' => '2026-11-02', 'ends_on' => '2026-11-03']);
        $this->inspection($older, filled: true)->update(['departure_km' => 44000, 'arrival_km' => 44900]);
        $previous = $this->tripByCar(['starts_on' => '2026-11-10', 'ends_on' => '2026-11-12']);
        $previousInspection = $this->inspection($previous, filled: true);
        $previousInspection->update(['departure_km' => 45000]);
        $later = $this->tripByCar(['starts_on' => '2026-12-01', 'ends_on' => '2026-12-02']);
        $this->inspection($later, filled: true)->update(['departure_km' => 47000]);
        $requisition = $this->tripByCar(['starts_on' => '2026-11-20', 'ends_on' => '2026-11-21']);
        $this->inspection($requisition);

        $this->assertPreviousKm($requisition, 45000);

        $previousInspection->update(['destination_arrival_km' => 45300]);

        $this->assertPreviousKm($requisition, 45300);

        $previousInspection->update(['arrival_km' => 45550]);

        $this->assertPreviousKm($requisition, 45550);
        $this->assertPreviousKm($older, null);
    }

    public function test_whoever_authorizes_sees_what_needs_attention_and_cannot_change_it(): void
    {
        $requisition = $this->tripByCar(['status' => RequisitionStatus::Submitted]);
        $inspection = $this->inspection($requisition, filled: true);
        $inspection->items()->where('check_point', VehicleCheckPoint::Brakes)->update([
            'result' => InspectionResult::NeedsAttention,
            'comment' => 'Rechinan al frenar',
        ]);

        $this->actingAs($this->coordinator)
            ->get(route('requisitions.show', $requisition))
            ->assertInertia(fn (Assert $page) => $page
                ->where('can.assignInspectors', false)
                ->where('vehicleInspections.0.vehicle.model', 'Nissan NP300')
                ->where('vehicleInspections.0.inspection.attention_count', 1)
                ->where('vehicleInspections.0.inspection.can_fill', false)
                ->where('vehicleInspections.0.inspection.items.3.check_point', 'brakes')
                ->where('vehicleInspections.0.inspection.items.3.result', 'needs_attention')
                ->where('vehicleInspections.0.inspection.items.3.comment', 'Rechinan al frenar')
                ->where('vehicleInspections.0.inspection.departure_km', 45200)
                ->where('vehicleInspections.0.inspection.departure_fuel_level', 'full')
                ->where('vehicleInspections.0.inspection.arrival_km', null)
                ->where('vehicleInspections.0.inspection.distance_km', null)
                ->where('vehicleInspections.0.inspection.can_record_arrival', false)
                ->has('inspectionOptions.checkPoints', count(VehicleCheckPoint::cases()))
                ->where('inspectionOptions.checkPoints.0.group', 'Documentos')
                ->where('inspectionOptions.checkPoints.0.is_carried', true)
                ->where('inspectionOptions.checkPoints.10.is_carried', false)
                ->where('inspectionOptions.carriedResults.1.label', 'No')
                ->has('inspectionOptions.fuelLevels', count(FuelLevel::cases()))
            );
    }

    public function test_checking_the_vehicle_again_cannot_leave_with_more_kilometers_than_it_came_back_with(): void
    {
        $requisition = $this->tripByCar();
        $inspection = $this->inspection($requisition, filled: true);
        $inspection->update(['arrival_km' => 45550]);

        $this->actingAs($this->inspector)
            ->put(route('requisitions.vehicle-inspections.update', [$requisition, $inspection]), $this->validPayload(['departure_km' => 45600]))
            ->assertSessionHasErrors(['departure_km' => 'El kilometraje de salida no puede ser mayor que el de regreso (45,550 km).']);

        $this->assertSame(45200, $inspection->refresh()->departure_km);
    }

    public function test_the_responsible_person_or_the_requester_records_the_arrival_and_sees_the_distance(): void
    {
        $this->freezeSecond();
        $requisition = $this->tripByCar(['status' => RequisitionStatus::AdvanceReceived]);
        $inspection = $this->inspection($requisition, filled: true);
        $route = route('requisitions.vehicle-inspections.arrival.update', [$requisition, $inspection]);

        $this->actingAs($this->inspector)
            ->put($route, $this->arrivalPayload(['arrival_km' => '45550', 'arrival_fuel_level' => 'quarter']))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('requisitions.show', $requisition))
            ->assertInertiaFlash('toast.message', 'Se registró el regreso: 350 km recorridos.');

        $inspection->refresh();
        $this->assertSame(45550, $inspection->arrival_km);
        $this->assertSame(350, $inspection->distanceKm());
        $this->assertSame(FuelLevel::Quarter, $inspection->arrival_fuel_level);
        $this->assertNull($inspection->arrival_damage);
        $this->assertTrue($inspection->arrived_at?->equalTo(now()));

        $this->actingAs($this->requester)
            ->put($route, $this->arrivalPayload(['arrival_km' => 45700]))
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.message', 'Se registró el regreso: 500 km recorridos.');

        $this->assertSame(45700, $inspection->refresh()->arrival_km);
    }

    public function test_the_vehicle_cannot_come_back_with_fewer_kilometers_than_it_left_with(): void
    {
        $requisition = $this->tripByCar();
        $inspection = $this->inspection($requisition, filled: true);

        $this->actingAs($this->inspector)
            ->put(route('requisitions.vehicle-inspections.arrival.update', [$requisition, $inspection]), $this->arrivalPayload(['arrival_km' => 45199]))
            ->assertSessionHasErrors(['arrival_km' => 'El kilometraje de regreso no puede ser menor que el de salida (45,200 km).']);

        $this->assertNull($inspection->refresh()->arrival_km);
    }

    public function test_the_odometer_at_the_destination_is_recorded_in_two_steps_and_splits_the_trip(): void
    {
        $requisition = $this->tripByCar(['status' => RequisitionStatus::AdvanceReceived]);
        $inspection = $this->inspection($requisition, filled: true);
        $route = route('requisitions.vehicle-inspections.destination.update', [$requisition, $inspection]);

        $this->actingAs($this->inspector)
            ->put($route, ['destination_arrival_km' => '45500', 'destination_departure_km' => ''])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('requisitions.show', $requisition))
            ->assertInertiaFlash('toast.message', 'Se registró la llegada al destino: 300 km de ida.');

        $this->actingAs($this->requester)
            ->put($route, ['destination_arrival_km' => '45500', 'destination_departure_km' => '45580'])
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.message', 'Se registró el destino: 80 km de movimientos ahí.');

        $inspection->refresh()->update(['arrival_km' => 45890]);

        $this->actingAs($this->coordinator)
            ->get(route('requisitions.show', $requisition))
            ->assertInertia(fn (Assert $page) => $page
                ->where('vehicleInspections.0.inspection.destination_arrival_km', 45500)
                ->where('vehicleInspections.0.inspection.destination_departure_km', 45580)
                ->where('vehicleInspections.0.inspection.outbound_km', 300)
                ->where('vehicleInspections.0.inspection.local_km', 80)
                ->where('vehicleInspections.0.inspection.return_km', 310)
                ->where('vehicleInspections.0.inspection.distance_km', 690)
            );
    }

    public function test_the_return_is_recorded_without_the_destination_and_the_destination_later(): void
    {
        $requisition = $this->tripByCar();
        $inspection = $this->inspection($requisition, filled: true);

        $this->actingAs($this->inspector)
            ->put(route('requisitions.vehicle-inspections.arrival.update', [$requisition, $inspection]), $this->arrivalPayload())
            ->assertSessionHasNoErrors();

        $inspection->refresh();
        $this->assertSame(350, $inspection->distanceKm());
        $this->assertNull($inspection->localKm());

        $this->actingAs($this->inspector)
            ->put(route('requisitions.vehicle-inspections.destination.update', [$requisition, $inspection]), ['destination_departure_km' => 45400])
            ->assertSessionHasNoErrors();

        $inspection->refresh();
        $this->assertSame(45400, $inspection->destination_departure_km);
        $this->assertSame(150, $inspection->returnKm());
        $this->assertNull($inspection->outboundKm());
    }

    /**
     * @param  array<string, mixed>  $readings
     */
    #[DataProvider('invalidDestinations')]
    public function test_rejects_destination_readings_that_do_not_fit_the_trip(array $readings, string $field, string $message): void
    {
        $requisition = $this->tripByCar();
        $inspection = $this->inspection($requisition, filled: true);
        $inspection->update(['arrival_km' => 45890]);

        $this->actingAs($this->inspector)
            ->put(route('requisitions.vehicle-inspections.destination.update', [$requisition, $inspection]), $readings)
            ->assertSessionHasErrors([$field => $message]);

        $inspection->refresh();
        $this->assertNull($inspection->destination_arrival_km);
        $this->assertNull($inspection->destination_departure_km);
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidDestinations(): array
    {
        return [
            'nothing written' => [[], 'destination_arrival_km', 'Escribe el kilometraje con el que llegaron al destino.'],
            'not a whole number' => [['destination_arrival_km' => '45,500'], 'destination_arrival_km', 'Escribe el kilometraje en números enteros, sin puntos ni comas.'],
            'below the departure' => [['destination_arrival_km' => 45199], 'destination_arrival_km', 'El kilometraje de llegada al destino no puede ser menor que el de salida (45,200 km).'],
            'leaves with less than it got there with' => [['destination_arrival_km' => 45500, 'destination_departure_km' => 45499], 'destination_departure_km', 'El kilometraje de salida del destino no puede ser menor que el de llegada al destino (45,500 km).'],
            'above the return' => [['destination_arrival_km' => 45500, 'destination_departure_km' => 45891], 'destination_departure_km', 'El kilometraje de salida del destino no puede ser mayor que el de regreso (45,890 km).'],
        ];
    }

    public function test_the_return_cannot_be_below_the_destination(): void
    {
        $requisition = $this->tripByCar();
        $inspection = $this->inspection($requisition, filled: true);
        $inspection->update(['destination_arrival_km' => 45500, 'destination_departure_km' => 45580]);

        $this->actingAs($this->inspector)
            ->put(route('requisitions.vehicle-inspections.arrival.update', [$requisition, $inspection]), $this->arrivalPayload(['arrival_km' => 45579]))
            ->assertSessionHasErrors(['arrival_km' => 'El kilometraje de regreso no puede ser menor que el de salida del destino (45,580 km).']);

        $this->assertNull($inspection->refresh()->arrival_km);
    }

    public function test_the_destination_follows_the_same_permissions_as_the_return(): void
    {
        $requisition = $this->tripByCar();
        $pending = $this->inspection($requisition);
        $cancelled = $this->tripByCar(['status' => RequisitionStatus::Cancelled]);
        $filled = $this->inspection($cancelled, filled: true);
        $administrator = User::factory()->create()->assignRole(Role::Admin);

        foreach ([$this->inspector, $this->coordinator, User::factory()->create()->assignRole(Role::Requester)] as $user) {
            $this->actingAs($user)
                ->put(route('requisitions.vehicle-inspections.destination.update', [$requisition, $pending]), ['destination_arrival_km' => 45500])
                ->assertForbidden();
        }

        $this->actingAs($administrator)
            ->put(route('requisitions.vehicle-inspections.destination.update', [$requisition, $pending]), ['destination_arrival_km' => 45500])
            ->assertSessionHasErrors(['destination_arrival_km' => 'Primero se llena la revisión con el kilometraje de salida.']);

        $this->actingAs($this->coordinator)
            ->put(route('requisitions.vehicle-inspections.destination.update', [$cancelled, $filled]), ['destination_arrival_km' => 45500])
            ->assertForbidden();

        $this->actingAs($administrator)
            ->put(route('requisitions.vehicle-inspections.destination.update', [$cancelled, $filled]), ['destination_arrival_km' => 45500])
            ->assertSessionHasErrors(['requisition' => 'La revisión del vehículo ya no se puede cambiar en esta requisición.']);

        $this->assertNull($pending->refresh()->destination_arrival_km);
        $this->assertNull($filled->refresh()->destination_arrival_km);
    }

    public function test_the_damage_the_vehicle_came_back_with_is_recorded_with_its_photos_and_whoever_authorizes_sees_it(): void
    {
        Storage::fake('local');
        $requisition = $this->tripByCar(['status' => RequisitionStatus::Submitted]);
        $inspection = $this->inspection($requisition, filled: true);

        $this->actingAs($this->inspector)
            ->put(route('requisitions.vehicle-inspections.arrival.update', [$requisition, $inspection]), $this->arrivalPayload([
                'has_damage' => '1',
                'arrival_damage' => ' Golpe en la defensa trasera ',
                'damage_photos' => [UploadedFile::fake()->image('defensa.jpg'), UploadedFile::fake()->image('faro.jpg')],
            ]))
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.type', 'warning')
            ->assertInertiaFlash('toast.message', 'Se registró el regreso: 350 km recorridos. El vehículo regresó con un daño.');

        $inspection->refresh();
        $this->assertSame('Golpe en la defensa trasera', $inspection->arrival_damage);
        $damagePhotos = $inspection->shots()->where('moment', InspectionMoment::Arrival)->where('shot', VehicleShot::Damage)->get();
        $this->assertCount(2, $damagePhotos);
        $damagePhotos->each(fn (VehicleInspectionShot $photo) => Storage::disk('local')->assertExists($photo->path));

        $this->actingAs($this->coordinator)
            ->get(route('requisitions.show', $requisition))
            ->assertInertia(fn (Assert $page) => $page
                ->where('vehicleInspections.0.inspection.arrival_fuel_level', 'half')
                ->where('vehicleInspections.0.inspection.arrival_damage', 'Golpe en la defensa trasera')
            );
    }

    /**
     * @param  array<string, mixed>  $correction
     */
    #[DataProvider('arrivalCorrections')]
    public function test_correcting_the_arrival_keeps_or_deletes_the_saved_photo(array $correction, ?string $damage, bool $keepsPhoto, int $photoCount): void
    {
        Storage::fake('local');
        $requisition = $this->tripByCar();
        $inspection = $this->inspection($requisition, filled: true);
        $inspection->update(['arrival_km' => 45550, 'arrival_fuel_level' => FuelLevel::Half, 'arrival_damage' => 'Golpe', 'arrived_at' => now()]);
        $savedPhoto = VehicleInspectionShot::factory()->for($inspection)->create([
            'moment' => InspectionMoment::Arrival,
            'shot' => VehicleShot::Damage,
            'path' => UploadedFile::fake()->image('defensa.jpg')->store("vehicle-inspections/{$requisition->id}", 'local'),
        ]);

        if (isset($correction['remove_damage_photos'])) {
            $correction['remove_damage_photos'] = [$savedPhoto->id];
        }

        $this->actingAs($this->inspector)
            ->put(route('requisitions.vehicle-inspections.arrival.update', [$requisition, $inspection]), $this->arrivalPayload(['shots' => [], ...$correction]))
            ->assertSessionHasNoErrors();

        $photos = $inspection->shots()->where('moment', InspectionMoment::Arrival)->where('shot', VehicleShot::Damage)->get();
        $this->assertSame($damage, $inspection->refresh()->arrival_damage);
        $this->assertSame($keepsPhoto, $photos->contains('id', $savedPhoto->id));
        $this->assertEqualsCanonicalizing($photos->pluck('path')->all(), Storage::disk('local')->allFiles());
        $this->assertCount($photoCount, Storage::disk('local')->allFiles());
    }

    /**
     * @return array<string, array{array<string, mixed>, string|null, bool, int}>
     */
    public static function arrivalCorrections(): array
    {
        return [
            'only the description' => [['has_damage' => '1', 'arrival_damage' => 'Rayón'], 'Rayón', true, 1],
            'another photo' => [['has_damage' => '1', 'arrival_damage' => 'Golpe', 'damage_photos' => [UploadedFile::fake()->image('otra.jpg')], 'remove_damage_photos' => ['saved']], 'Golpe', false, 1],
            'one more photo' => [['has_damage' => '1', 'arrival_damage' => 'Golpe', 'damage_photos' => [UploadedFile::fake()->image('otra.jpg')]], 'Golpe', true, 2],
            'without the photo' => [['has_damage' => '1', 'arrival_damage' => 'Golpe', 'remove_damage_photos' => ['saved']], 'Golpe', false, 0],
            'no damage after all' => [['has_damage' => '0', 'arrival_damage' => 'Golpe', 'damage_photos' => [UploadedFile::fake()->image('otra.jpg')]], null, false, 0],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidArrivals')]
    public function test_rejects_invalid_arrival_data(array $overrides, string $field, string $message): void
    {
        Storage::fake('local');
        $requisition = $this->tripByCar();
        $inspection = $this->inspection($requisition, filled: true);

        $this->actingAs($this->inspector)
            ->put(route('requisitions.vehicle-inspections.arrival.update', [$requisition, $inspection]), $this->arrivalPayload($overrides))
            ->assertSessionHasErrors([$field => $message]);

        $this->assertNull($inspection->refresh()->arrival_km);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidArrivals(): array
    {
        return [
            'no fuel level' => [['arrival_fuel_level' => ''], 'arrival_fuel_level', 'Marca el nivel de combustible con el que regresó.'],
            'unknown fuel level' => [['arrival_fuel_level' => 'empty'], 'arrival_fuel_level', 'Elige un nivel de combustible de la lista.'],
            'damage not answered' => [['has_damage' => ''], 'has_damage', 'Marca si el vehículo regresó con algún daño.'],
            'damage without a description' => [['has_damage' => '1', 'arrival_damage' => '  '], 'arrival_damage', 'Describe el daño.'],
            'photo that is not an image' => [['has_damage' => '1', 'arrival_damage' => 'Golpe', 'damage_photos' => [UploadedFile::fake()->create('golpe.pdf', 50, 'application/pdf')]], 'damage_photos.0', 'Las fotos del daño deben ser JPG, PNG o WEBP.'],
            'a shot that is not an image' => [['shots' => ['front' => UploadedFile::fake()->create('frente.pdf', 50, 'application/pdf')]], 'shots.front', 'La foto debe ser JPG, PNG o WEBP.'],
        ];
    }

    public function test_the_arrival_is_recorded_only_after_the_check_and_only_by_who_drives(): void
    {
        $requisition = $this->tripByCar();
        $pending = $this->inspection($requisition);

        $this->actingAs($this->inspector)
            ->put(route('requisitions.vehicle-inspections.arrival.update', [$requisition, $pending]), $this->arrivalPayload())
            ->assertForbidden();

        $pending->update(['inspected_at' => now(), 'departure_km' => 45200, 'departure_fuel_level' => FuelLevel::Full]);

        foreach ([$this->coordinator, User::factory()->create()->assignRole(Role::Requester)] as $user) {
            $this->actingAs($user)
                ->put(route('requisitions.vehicle-inspections.arrival.update', [$requisition, $pending]), $this->arrivalPayload())
                ->assertForbidden();
        }

        $this->assertNull($pending->refresh()->arrival_km);
    }

    public function test_not_even_an_administrator_records_the_arrival_of_a_pending_check_or_a_finished_requisition(): void
    {
        $administrator = User::factory()->create()->assignRole(Role::Admin);
        $open = $this->tripByCar();
        $pending = $this->inspection($open);
        $cancelled = $this->tripByCar(['status' => RequisitionStatus::Cancelled]);
        $filled = VehicleInspection::factory()->for($cancelled)->for($this->vehicle)->for($this->inspector, 'inspector')->withAllPoints()->create();

        $this->actingAs($administrator)
            ->put(route('requisitions.vehicle-inspections.arrival.update', [$open, $pending]), $this->arrivalPayload())
            ->assertSessionHasErrors(['arrival_km' => 'Primero se llena la revisión con el kilometraje de salida.']);

        $this->actingAs($administrator)
            ->put(route('requisitions.vehicle-inspections.arrival.update', [$cancelled, $filled]), $this->arrivalPayload())
            ->assertSessionHasErrors(['requisition' => 'La revisión del vehículo ya no se puede cambiar en esta requisición.']);

        $this->assertNull($pending->refresh()->arrival_km);
        $this->assertNull($filled->refresh()->arrival_km);
    }

    public function test_whoever_can_see_the_requisition_opens_a_photo(): void
    {
        Storage::fake('local');
        $requisition = $this->tripByCar();
        $inspection = $this->inspection($requisition, filled: true);
        $item = $inspection->items()->where('check_point', VehicleCheckPoint::Tires)->sole();
        $item->update(['photo_path' => UploadedFile::fake()->image('llanta.jpg')->store("vehicle-inspections/{$requisition->id}", 'local')]);
        $route = route('requisitions.vehicle-inspections.items.photo', [$requisition, $inspection, $item]);

        foreach ([$this->requester, $this->inspector, $this->coordinator] as $viewer) {
            $this->actingAs($viewer)
                ->get($route)
                ->assertOk()
                ->assertHeader('content-disposition', "inline; filename=revision-{$requisition->number}-tires.jpg");
        }

        $this->actingAs(User::factory()->create()->assignRole(Role::Requester))
            ->get($route)
            ->assertForbidden();
    }

    /**
     * A draft of the requester with a car trip that uses the test vehicle.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function tripByCar(array $attributes = []): Requisition
    {
        $requisition = Requisition::factory()->for($this->requester, 'requester')->create($attributes);
        RequisitionItem::factory()->for($requisition)->create(['vehicle_id' => $this->vehicle->id]);

        return $requisition;
    }

    /**
     * The test vehicle assigned by the requester to the test inspector, still pending or already filled in.
     */
    private function inspection(Requisition $requisition, bool $filled = false): VehicleInspection
    {
        $factory = VehicleInspection::factory()
            ->for($requisition)
            ->for($this->vehicle)
            ->for($this->inspector, 'inspector')
            ->for($this->requester, 'assignedBy');

        return ($filled ? $factory->withAllPoints() : $factory)->create();
    }

    private function assertPreviousKm(Requisition $requisition, ?int $km): void
    {
        $this->actingAs($this->inspector)
            ->get(route('requisitions.show', $requisition))
            ->assertInertia(fn (Assert $page) => $page->where('vehicleInspections.0.inspection.previous_km', $km));
    }

    /**
     * The vehicle back after 350 km with half a tank, no damage and every shot, with the given changes merged in.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function arrivalPayload(array $overrides = []): array
    {
        return ['arrival_km' => 45550, 'arrival_fuel_level' => 'half', 'has_damage' => '0', 'shots' => $this->vehicleShots(), ...$overrides];
    }

    /**
     * Every point found in good condition and every shot of the vehicle, with the given changes merged in.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        $items = [];

        foreach (VehicleCheckPoint::asked() as $point) {
            $items[$point->value] = ['result' => 'ok'];
        }

        /** @var array<string, array<string, mixed>> $itemOverrides */
        $itemOverrides = $overrides['items'] ?? [];
        unset($overrides['items']);

        return ['departure_km' => 45200, 'departure_fuel_level' => 'three_quarters', 'shots' => $this->vehicleShots(), ...$overrides, 'items' => array_replace($items, $itemOverrides)];
    }
}
