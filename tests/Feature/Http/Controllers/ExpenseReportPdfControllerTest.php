<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\DocumentType;
use App\Enums\Role;
use App\Jobs\GenerateDocumentPdf;
use App\Models\DocumentExport;
use App\Models\ExpenseReport;
use App\Models\Requisition;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ExpenseReportPdfControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Queue::fake();
    }

    public function test_the_requester_asks_for_the_pdf_of_their_expense_report(): void
    {
        $requester = User::factory()->create()->assignRole(Role::Requester);
        $expenseReport = ExpenseReport::factory()
            ->for(Requisition::factory()->for($requester, 'requester'))
            ->create();

        $this->actingAs($requester)
            ->postJson(route('expense-reports.pdf.store', $expenseReport))
            ->assertAccepted();

        $export = DocumentExport::sole();
        $this->assertSame(DocumentType::ExpenseReport, $export->type);
        $this->assertTrue($export->exportable?->is($expenseReport));
        Queue::assertPushed(GenerateDocumentPdf::class);
    }

    public function test_someone_who_cannot_see_the_expense_report_does_not_get_its_pdf(): void
    {
        $expenseReport = ExpenseReport::factory()->create();
        $otherRequester = User::factory()->create()->assignRole(Role::Requester);

        $this->actingAs($otherRequester)
            ->postJson(route('expense-reports.pdf.store', $expenseReport))
            ->assertForbidden();

        $this->assertDatabaseEmpty('document_exports');
        Queue::assertNothingPushed();
    }
}
