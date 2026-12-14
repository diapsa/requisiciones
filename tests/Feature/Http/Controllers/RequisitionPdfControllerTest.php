<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\DocumentExportStatus;
use App\Enums\DocumentType;
use App\Enums\Role;
use App\Jobs\GenerateDocumentPdf;
use App\Models\DocumentExport;
use App\Models\Requisition;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class RequisitionPdfControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Queue::fake();
    }

    public function test_the_requester_asks_for_the_pdf_of_their_requisition(): void
    {
        $requester = User::factory()->create()->assignRole(Role::Requester);
        $requisition = Requisition::factory()->for($requester, 'requester')->create();

        $response = $this->actingAs($requester)
            ->postJson(route('requisitions.pdf.store', $requisition))
            ->assertAccepted();

        $export = DocumentExport::sole();
        $response->assertExactJson(['id' => $export->id]);
        $this->assertSame(DocumentType::Requisition, $export->type);
        $this->assertSame(DocumentExportStatus::Pending, $export->status);
        $this->assertTrue($export->user->is($requester));
        $this->assertTrue($export->exportable?->is($requisition));
        Queue::assertPushed(GenerateDocumentPdf::class, fn (GenerateDocumentPdf $job): bool => $job->export->is($export));
    }

    public function test_someone_who_cannot_see_the_requisition_does_not_get_its_pdf(): void
    {
        $requisition = Requisition::factory()->create();
        $otherRequester = User::factory()->create()->assignRole(Role::Requester);

        $this->actingAs($otherRequester)
            ->postJson(route('requisitions.pdf.store', $requisition))
            ->assertForbidden();

        $this->assertDatabaseEmpty('document_exports');
        Queue::assertNothingPushed();
    }
}
