<?php

namespace Tests\Feature\Jobs;

use App\Enums\DocumentExportStatus;
use App\Enums\DocumentType;
use App\Jobs\GenerateDocumentPdf;
use App\Models\DocumentExport;
use App\Models\Expense;
use App\Models\Requisition;
use App\Models\RequisitionItem;
use App\Services\Documents\BuildDocumentPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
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
