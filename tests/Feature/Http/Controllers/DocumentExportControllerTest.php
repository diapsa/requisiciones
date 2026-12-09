<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\DocumentExport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentExportControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_shows_a_pending_export_without_a_download_link(): void
    {
        $export = DocumentExport::factory()->create();

        $this->actingAs($export->user)
            ->getJson(route('document-exports.show', $export))
            ->assertOk()
            ->assertExactJson([
                'status' => 'pending',
                'is_finished' => false,
                'error' => null,
                'download_url' => null,
            ]);
    }

    public function test_a_completed_export_gives_its_download_link_and_downloads_with_its_name(): void
    {
        Storage::fake(DocumentExport::Disk);
        $export = DocumentExport::factory()->completed()->create();
        Storage::disk(DocumentExport::Disk)->put((string) $export->path, '%PDF-1.7');

        $this->actingAs($export->user)
            ->getJson(route('document-exports.show', $export))
            ->assertOk()
            ->assertJsonPath('is_finished', true)
            ->assertJsonPath('download_url', route('document-exports.download', $export));

        $this->actingAs($export->user)
            ->get(route('document-exports.download', $export))
            ->assertOk()
            ->assertDownload('requisicion-001_TEST.pdf');
    }

    public function test_an_export_that_is_not_ready_cannot_be_downloaded(): void
    {
        $export = DocumentExport::factory()->create();

        $this->actingAs($export->user)
            ->get(route('document-exports.download', $export))
            ->assertNotFound();
    }

    public function test_only_whoever_asked_for_the_pdf_follows_and_downloads_it(): void
    {
        Storage::fake(DocumentExport::Disk);
        $export = DocumentExport::factory()->completed()->create();
        $someoneElse = User::factory()->create();

        $this->actingAs($someoneElse)
            ->getJson(route('document-exports.show', $export))
            ->assertForbidden();

        $this->actingAs($someoneElse)
            ->get(route('document-exports.download', $export))
            ->assertForbidden();
    }
}
