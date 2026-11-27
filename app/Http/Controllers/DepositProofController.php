<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Requisition;
use App\Services\Requisitions\RegisterDeposit;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DepositProofController extends Controller
{
    /**
     * Open the proof of a deposit in the browser, for whoever can see the requisition.
     * The route binds the payment scoped to the requisition, so another requisition's proof is not found.
     */
    public function show(Requisition $requisition, Payment $payment): StreamedResponse
    {
        Gate::authorize('view', $requisition);

        $disk = Storage::disk(RegisterDeposit::ProofDisk);

        abort_if($payment->proof_path === null || ! $disk->exists($payment->proof_path), 404);

        $extension = pathinfo($payment->proof_path, PATHINFO_EXTENSION);

        return $disk->response($payment->proof_path, "comprobante-{$requisition->number}-{$payment->id}.{$extension}");
    }
}
