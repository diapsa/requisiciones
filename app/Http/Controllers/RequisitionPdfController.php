<?php

namespace App\Http\Controllers;

use App\Enums\DocumentType;
use App\Models\Requisition;
use App\Models\User;
use App\Services\Documents\RequestDocumentPdf;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class RequisitionPdfController extends Controller
{
    /**
     * Queue the PDF of the requisition for whoever can see it.
     */
    public function store(Requisition $requisition, #[CurrentUser] User $user, RequestDocumentPdf $requestDocumentPdf): JsonResponse
    {
        Gate::authorize('view', $requisition);

        $export = $requestDocumentPdf->handle($user, DocumentType::Requisition, $requisition);

        return response()->json(['id' => $export->id], 202);
    }
}
