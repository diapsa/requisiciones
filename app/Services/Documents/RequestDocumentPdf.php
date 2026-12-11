<?php

namespace App\Services\Documents;

use App\Enums\DocumentExportStatus;
use App\Enums\DocumentType;
use App\Jobs\GenerateDocumentPdf;
use App\Models\DocumentExport;
use App\Models\ExpenseReport;
use App\Models\Requisition;
use App\Models\User;

class RequestDocumentPdf
{
    /**
     * Record who asked for the PDF and queue it; the browser then asks for its status until it is ready.
     */
    public function handle(User $user, DocumentType $type, Requisition|ExpenseReport $document): DocumentExport
    {
        $export = new DocumentExport([
            'type' => $type,
            'status' => DocumentExportStatus::Pending,
        ]);
        $export->user()->associate($user);
        $export->exportable()->associate($document);
        $export->save();

        GenerateDocumentPdf::dispatch($export);

        return $export;
    }
}
