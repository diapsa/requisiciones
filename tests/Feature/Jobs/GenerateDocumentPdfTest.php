<?php

namespace Tests\Feature\Jobs;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStage;
use App\Enums\DocumentExportStatus;
use App\Enums\DocumentType;
use App\Enums\EquipmentCondition;
use App\Enums\FuelLevel;
use App\Enums\InspectionMoment;
use App\Enums\InspectionResult;
use App\Enums\PaymentType;
use App\Enums\RequisitionStatus;
use App\Enums\VehicleCheckPoint;
use App\Enums\VehicleItemStatus;
use App\Enums\VehicleShot;
use App\Jobs\GenerateDocumentPdf;
use App\Models\DocumentExport;
use App\Models\Equipment;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Requisition;
use App\Models\RequisitionItem;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleInspection;
use App\Models\VehicleInspectionShot;
use App\Models\VehicleItem;
use App\Services\Documents\BuildDocumentPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use LogicException;
use RuntimeException;
use Spatie\LaravelPdf\Facades\Pdf;
use Tests\TestCase;

class GenerateDocumentPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_generates_the_requisition_pdf_and_leaves_it_ready(): void
    {
        Pdf::fake();
        $requisition = Requisition::factory()->create();
        RequisitionItem::factory()->for($requisition)->create(['description' => 'Hotel en Saltillo']);
        $export = DocumentExport::factory()->for($requisition, 'exportable')->create();

        GenerateDocumentPdf::dispatchSync($export);

        $export->refresh();
        $this->assertSame(DocumentExportStatus::Completed, $export->status);
        $this->assertSame("requisicion-{$requisition->number}.pdf", $export->file_name);
        $this->assertNotNull($export->completed_at);
        Pdf::assertViewIs('pdf.requisition');
        Pdf::assertSee([$requisition->number, 'Hotel en Saltillo']);
        Pdf::assertSaved((string) $export->path);
    }

    public function test_the_requisition_pdf_shows_the_people_a_per_person_item_covers(): void
    {
        Pdf::fake();
        $requisition = Requisition::factory()->create();
        RequisitionItem::factory()->for($requisition)->create([
            'people_count' => 2,
            'days' => 3,
            'meals_per_day' => 2,
            'unit_price' => '170.00',
            'quantity' => '6.00',
            'unit' => 'CONSUMO',
            'amount' => '2040.00',
        ]);
        $export = DocumentExport::factory()->for($requisition, 'exportable')->create();

        GenerateDocumentPdf::dispatchSync($export);

        Pdf::assertSee('× 2 personas');
    }

    public function test_the_requisition_pdf_leaves_out_a_rejected_refund(): void
    {
        Pdf::fake();
        $requisition = Requisition::factory()->create();
        Payment::factory()->for($requisition)->create(['type' => PaymentType::Refund, 'reference' => 'RECHAZADA-1'])->approvals()->create([
            'approver_id' => User::factory()->create()->id,
            'stage' => ApprovalStage::Refund,
            'decision' => ApprovalDecision::Rejected,
            'decided_at' => now(),
        ]);
        Payment::factory()->for($requisition)->create(['type' => PaymentType::Refund, 'reference' => 'VALIDA-2']);

        GenerateDocumentPdf::dispatchSync(DocumentExport::factory()->for($requisition, 'exportable')->create());

        Pdf::assertSee('VALIDA-2');
        Pdf::assertDontSee('RECHAZADA-1');
    }

    public function test_the_requisition_pdf_ends_with_the_vehicle_checklist_and_its_photos(): void
    {
        Pdf::fake();
        Storage::fake('local');
        $requisition = Requisition::factory()->create();
        $vehicle = Vehicle::factory()->create(['model' => 'Nissan NP300', 'plate_number' => 'ABC-123']);
        RequisitionItem::factory()->for($requisition)->create(['vehicle_id' => $vehicle->id]);
        $inspection = VehicleInspection::factory()
            ->for($requisition)
            ->for($vehicle)
            ->for(User::factory()->create(['name' => 'Raúl Ortega']), 'inspector')
            ->withAllPoints()
            ->create([
                'destination_arrival_km' => 45350,
                'destination_departure_km' => 45395,
                'arrival_km' => 45550,
                'arrival_fuel_level' => FuelLevel::Quarter,
                'arrival_damage' => 'Golpe en la defensa trasera',
            ]);

        foreach ([[InspectionMoment::Departure, VehicleShot::Front], [InspectionMoment::Arrival, VehicleShot::Front], [InspectionMoment::Departure, VehicleShot::Damage], [InspectionMoment::Arrival, VehicleShot::Damage]] as [$moment, $shot]) {
            VehicleInspectionShot::factory()->for($inspection)->create([
                'moment' => $moment,
                'shot' => $shot,
                'path' => UploadedFile::fake()->image("{$shot->value}.jpg")->store("vehicle-inspections/{$requisition->id}", 'local'),
            ]);
        }
        $inspection->items()->where('check_point', VehicleCheckPoint::Tires)->update([
            'result' => InspectionResult::NeedsAttention,
            'comment' => 'Llanta trasera baja',
            'photo_path' => UploadedFile::fake()->image('llanta.png')->store("vehicle-inspections/{$requisition->id}", 'local'),
        ]);
        $inspection->items()->where('check_point', VehicleCheckPoint::InsurancePolicy)->update(['result' => InspectionResult::NeedsAttention]);
        $inspection->itemChecks()->create([
            'vehicle_item_id' => VehicleItem::factory()->for($vehicle)->create()->id,
            'name' => 'Triángulos',
            'departure_status' => VehicleItemStatus::Good,
            'arrival_status' => VehicleItemStatus::Missing,
            'arrival_comment' => 'Se quedaron en la carretera',
        ]);
        $export = DocumentExport::factory()->for($requisition, 'exportable')->create();

        GenerateDocumentPdf::dispatchSync($export);

        Pdf::assertSee([
            'Revisión del vehículo · Nissan NP300 · ABC-123',
            'Raúl Ortega',
            '45,200 km',
            'Lleno',
            '45,550 km',
            '45,350 km',
            '45,395 km',
            '350 km',
            'Ida: 150 km · En el destino: 45 km · Regreso: 155 km',
            'Presión y desgaste de los neumáticos',
            'Requiere atención',
            'Llanta trasera baja',
            'Inventario del vehículo',
            'Triángulos',
            '<td>Bueno</td>',
            '<td>Falta</td>',
            'Se quedaron en la carretera',
            '<span class="box checked attention" title="No">',
            'data:image/png;base64,',
            '1/4',
            'Golpe en la defensa trasera',
            'data:image/jpeg;base64,',
            'Fotos del vehículo',
            '<th>Al salir</th>',
            '<th>Al regresar</th>',
            'Delantera',
            'Daños al salir',
            'Daños al regresar',
        ]);
        Pdf::assertDontSee('Lateral izquierda');
    }

    public function test_the_requisition_pdf_says_when_the_vehicle_check_is_still_pending(): void
    {
        Pdf::fake();
        $requisition = Requisition::factory()->create();
        $assigned = Vehicle::factory()->create();
        $unassigned = Vehicle::factory()->create();
        RequisitionItem::factory()->for($requisition)->create(['vehicle_id' => $assigned->id]);
        RequisitionItem::factory()->for($requisition)->create(['vehicle_id' => $unassigned->id]);
        VehicleInspection::factory()
            ->for($requisition)
            ->for($assigned)
            ->for(User::factory()->create(['name' => 'Raúl Ortega']), 'inspector')
            ->create();
        $export = DocumentExport::factory()->for($requisition, 'exportable')->create();

        GenerateDocumentPdf::dispatchSync($export);

        Pdf::assertSee([
            'Revisión pendiente: a cargo de Raúl Ortega.',
            'Revisión pendiente: todavía no se asigna un responsable.',
        ]);
    }

    public function test_the_requisition_pdf_lists_the_equipment_and_the_articles_it_takes(): void
    {
        Pdf::fake();
        $requisition = Requisition::factory()->create();
        $handedOut = EquipmentLoan::factory()->out()->for($requisition)
            ->for(Equipment::factory()->create(['name' => 'Medidor de espesores', 'serial_number' => 'ME-77']))
            ->create(['returned_at' => now(), 'return_condition' => EquipmentCondition::Good]);
        $handedOut->items()->create(['name' => 'Palpador', 'serial_number' => 'PL-3301', 'condition_out' => EquipmentCondition::Good, 'was_received' => true, 'condition_in' => EquipmentCondition::Poor, 'comment' => 'Cable pelado']);
        $requested = Equipment::factory()->create(['name' => 'Equipo de ultrasonido']);
        EquipmentItem::factory()->for($requested)->create(['name' => 'Bloque de calibración']);
        EquipmentLoan::factory()->for($requisition)->for($requested)->create();
        $export = DocumentExport::factory()->for($requisition, 'exportable')->create();

        GenerateDocumentPdf::dispatchSync($export);

        Pdf::assertSee([
            'Equipo del viaje',
            'Medidor de espesores',
            'ME-77',
            'Artículos que se llevó',
            'Palpador',
            'PL-3301',
            '<td>Sí</td>',
            'Cable pelado',
            'Equipo de ultrasonido',
            'Por entregar',
            'Artículos que incluye',
            'Bloque de calibración',
        ]);
        Pdf::assertDontSee('—');
    }

    public function test_the_requisition_pdf_says_who_cancelled_it_and_why(): void
    {
        Pdf::fake();
        $requisition = Requisition::factory()->create([
            'status' => RequisitionStatus::Cancelled,
            'cancelled_at' => now(),
            'cancelled_by' => User::factory()->create(['name' => 'Laura Castillo'])->id,
            'cancellation_reason' => 'El cliente pospuso la visita.',
        ]);
        $export = DocumentExport::factory()->for($requisition, 'exportable')->create();

        GenerateDocumentPdf::dispatchSync($export);

        Pdf::assertSee(['Laura Castillo', 'Motivo de la cancelación', 'El cliente pospuso la visita.']);
    }

    public function test_the_signature_is_printed_only_once_the_person_sent_it(): void
    {
        Pdf::fake();
        Storage::fake(User::SignatureDisk);
        $requester = User::factory()->create([
            'name' => 'Jorge Solicitante',
            'signature_path' => UploadedFile::fake()->image('firma.png')->store('signatures', User::SignatureDisk),
        ]);
        $draft = Requisition::factory()->for($requester, 'requester')->create(['submitted_at' => null]);
        $sent = Requisition::factory()->for($requester, 'requester')->create(['submitted_at' => now()]);

        $draftExport = DocumentExport::factory()->for($draft, 'exportable')->create();
        $sentExport = DocumentExport::factory()->for($sent, 'exportable')->create();

        GenerateDocumentPdf::dispatchSync($draftExport);
        GenerateDocumentPdf::dispatchSync($sentExport);

        Pdf::assertSaved(fn ($pdf, string $path): bool => $path === $draftExport->refresh()->path
            && ! str_contains($pdf->html, 'Firma de Jorge Solicitante'));
        Pdf::assertSaved(fn ($pdf, string $path): bool => $path === $sentExport->refresh()->path
            && str_contains($pdf->html, '<img src="data:image/png;base64,')
            && str_contains($pdf->html, 'Firma de Jorge Solicitante'));
    }

    public function test_generates_the_expense_report_pdf_with_its_expenses(): void
    {
        Pdf::fake();
        $expense = Expense::factory()->create(['vendor_name' => 'Gasolinera del Norte']);
        $expenseReport = $expense->expenseReport;
        $export = DocumentExport::factory()->for($expenseReport, 'exportable')->create(['type' => DocumentType::ExpenseReport]);

        GenerateDocumentPdf::dispatchSync($export);

        $this->assertSame(
            "comprobacion-{$expenseReport->requisition->number}-{$expenseReport->sequence}.pdf",
            $export->refresh()->file_name,
        );
        Pdf::assertViewIs('pdf.expense-report');
        Pdf::assertSee('Gasolinera del Norte');
    }

    public function test_the_pdfs_of_a_non_deductible_requisition_say_nc(): void
    {
        Pdf::fake();
        $expense = Expense::factory()->create();
        $requisition = $expense->expenseReport->requisition;
        $requisition->update(['is_deductible' => false]);
        $requisitionExport = DocumentExport::factory()->for($requisition, 'exportable')->create();
        $reportExport = DocumentExport::factory()->for($expense->expenseReport, 'exportable')->create(['type' => DocumentType::ExpenseReport]);

        GenerateDocumentPdf::dispatchSync($requisitionExport);
        GenerateDocumentPdf::dispatchSync($reportExport);

        Pdf::assertSaved(fn ($pdf, string $path): bool => $path === $requisitionExport->refresh()->path
            && str_contains($pdf->html, 'Requisición de viáticos · NC'));
        Pdf::assertSaved(fn ($pdf, string $path): bool => $path === $reportExport->refresh()->path
            && str_contains($pdf->html, "Comprobación de gastos {$expense->expenseReport->sequence} · NC"));
    }

    public function test_the_pdf_of_a_deductible_requisition_does_not_say_nc(): void
    {
        Pdf::fake();
        $export = DocumentExport::factory()->for(Requisition::factory(), 'exportable')->create();

        GenerateDocumentPdf::dispatchSync($export);

        Pdf::assertDontSee('· NC');
    }

    public function test_cannot_print_a_requisition_deleted_after_the_request_and_marks_it_failed(): void
    {
        Pdf::fake();
        $requisition = Requisition::factory()->create();
        $export = DocumentExport::factory()->for($requisition, 'exportable')->create();
        $requisition->delete();

        try {
            app(BuildDocumentPdf::class)->handle($export->refresh());
            $this->fail('A deleted requisition should not be printed.');
        } catch (LogicException) {
            (new GenerateDocumentPdf($export))->failed(new RuntimeException('Chrome crashed'));
        }

        $export->refresh();
        $this->assertSame(DocumentExportStatus::Failed, $export->status);
        $this->assertSame('No se pudo generar el PDF. Intenta de nuevo.', $export->error);
    }

    public function test_goes_to_the_configured_queue(): void
    {
        Queue::fake();
        config(['documents.queue' => 'pdfs']);

        GenerateDocumentPdf::dispatch(DocumentExport::factory()->create());

        Queue::assertPushedOn('pdfs', GenerateDocumentPdf::class);
    }
}
