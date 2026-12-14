<?php

namespace Tests\Feature\Models;

use App\Models\DocumentExport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_prunes_exports_older_than_the_retention_with_their_file(): void
    {
        config(['documents.ttl_hours' => 24]);
        Storage::fake(DocumentExport::Disk);
        Storage::disk(DocumentExport::Disk)->put('exports/old.pdf', '%PDF-fake');

        $old = DocumentExport::factory()->completed()->create([
            'path' => 'exports/old.pdf',
            'created_at' => now()->subHours(25),
        ]);
        $recent = DocumentExport::factory()->create(['created_at' => now()->subHours(23)]);

        $this->artisan('model:prune', ['--model' => [DocumentExport::class]])->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertModelExists($recent);
        Storage::disk(DocumentExport::Disk)->assertMissing('exports/old.pdf');
    }
}
