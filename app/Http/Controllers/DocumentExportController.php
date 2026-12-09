<?php

namespace App\Http\Controllers;

use App\Enums\DocumentExportStatus;
use App\Models\DocumentExport;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentExportController extends Controller
{
    /**
     * Where the PDF is, for the browser that is waiting for it.
     */
    public function show(DocumentExport $documentExport): JsonResponse
    {
        Gate::authorize('view', $documentExport);

        return response()->json([
            'status' => $documentExport->status->value,
            'is_finished' => $documentExport->status->isFinished(),
            'error' => $documentExport->error,
            'download_url' => $documentExport->status === DocumentExportStatus::Completed
                ? route('document-exports.download', $documentExport)
                : null,
        ]);
    }

    /**
     * Download the generated PDF with its readable name, for example requisicion-089_SALT_CLIENTE.pdf.
     */
    public function download(DocumentExport $documentExport): StreamedResponse
    {
        Gate::authorize('view', $documentExport);

        $disk = Storage::disk(DocumentExport::Disk);

        abort_if($documentExport->path === null || ! $disk->exists($documentExport->path), 404);

        return $disk->download($documentExport->path, $documentExport->file_name ?? 'documento.pdf');
    }
}
