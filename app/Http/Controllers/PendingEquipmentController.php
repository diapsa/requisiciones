<?php

namespace App\Http\Controllers;

use App\Services\Equipment\ListPendingEquipment;
use Inertia\Inertia;
use Inertia\Response;

class PendingEquipmentController extends Controller
{
    /**
     * What broke, got lost, has not come back or has not been looked for in a while.
     */
    public function index(ListPendingEquipment $listPendingEquipment): Response
    {
        return Inertia::render('equipment/pending', $listPendingEquipment->handle());
    }
}
