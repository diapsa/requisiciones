<?php

namespace App\Http\Controllers;

use App\Enums\InspectionResult;
use App\Models\Vehicle;
use App\Models\VehicleInspection;
use App\Models\VehicleInspectionItem;
use Inertia\Inertia;
use Inertia\Response;

class VehicleInspectionHistoryController extends Controller
{
    /**
     * The checklists already filled in for a vehicle across every trip, the most recent first, with what needed attention
     * and what it came back with.
     */
    public function index(Vehicle $vehicle): Response
    {
        return Inertia::render('vehicles/inspections', [
            'vehicle' => $vehicle->only(['id', 'model', 'plate_number']),
            'inspections' => $vehicle->inspections()
                ->whereNotNull('inspected_at')
                ->with(['requisition:id,number,service_description', 'inspector:id,name', 'items'])
                ->latest('inspected_at')
                ->latest('id')
                ->get()
                ->map(fn (VehicleInspection $inspection): array => [
                    'id' => $inspection->id,
                    'requisition_id' => $inspection->requisition_id,
                    'number' => $inspection->requisition?->number,
                    'service_description' => $inspection->requisition?->service_description,
                    'inspector' => $inspection->inspector?->name,
                    'inspected_on' => $inspection->inspected_at?->toDateString(),
                    'departure_km' => $inspection->departure_km,
                    'arrival_km' => $inspection->arrival_km,
                    'distance_km' => $inspection->distanceKm(),
                    'arrival_damage' => $inspection->arrival_damage,
                    'attention' => $inspection->items
                        ->where('result', InspectionResult::NeedsAttention)
                        ->map(fn (VehicleInspectionItem $item): array => [
                            'id' => $item->id,
                            'label' => $item->check_point->label(),
                            'comment' => $item->comment,
                        ])
                        ->values(),
                ]),
        ]);
    }
}
