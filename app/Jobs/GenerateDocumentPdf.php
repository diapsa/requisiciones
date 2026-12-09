<?php

namespace App\Jobs;

use App\Enums\DocumentExportStatus;
use App\Models\DocumentExport;
use App\Services\Documents\BuildDocumentPdf;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

/**
 * Generates a requested PDF outside the request, because Chrome takes seconds to print it.
 */
class GenerateDocumentPdf implements ShouldQueue
{
    use Queueable;

    /** One retry in case Chrome failed to start. */
    public int $tries = 2;

    /** Seconds before the worker kills it; DB_QUEUE_RETRY_AFTER (180) must stay above it. */
    public int $timeout = 120;

    /** Seconds to wait before the retry. */
    public int $backoff = 15;

    /** The export may have been pruned before the worker got to it. */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public DocumentExport $export)
    {
        $this->onQueue(config()->string('documents.queue'));
    }

    /**
     * Print the PDF to the private disk and leave it ready for whoever asked for it.
     */
    public function handle(BuildDocumentPdf $buildDocumentPdf): void
    {
        $this->export->update(['status' => DocumentExportStatus::Processing]);

        $path = 'exports/'.Str::uuid().'.pdf';

        $buildDocumentPdf->handle($this->export)
            ->disk(DocumentExport::Disk)
            ->save($path);

        $this->export->update([
            'status' => DocumentExportStatus::Completed,
            'path' => $path,
            'file_name' => $buildDocumentPdf->fileName($this->export),
            'completed_at' => now(),
        ]);
    }

    /**
     * After the last attempt, so the browser stops waiting. The detail stays in failed_jobs and the log.
     */
    public function failed(?Throwable $exception): void
    {
        $this->export->update([
            'status' => DocumentExportStatus::Failed,
            'error' => 'No se pudo generar el PDF. Intenta de nuevo.',
        ]);
    }
}
