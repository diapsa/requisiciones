<?php

namespace App\Http\Controllers;

use App\Enums\EquipmentCondition;
use App\Enums\EquipmentPlace;
use App\Enums\EquipmentStatus;
use App\Enums\RequisitionStatus;
use App\Http\Requests\SaveEquipmentRequest;
use App\Models\BusinessUnit;
use App\Models\Equipment;
use App\Models\EquipmentEvent;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\User;
use App\Services\Equipment\ListHistorySubjects;
use App\Services\Equipment\SaveEquipment;
use App\Services\Requisitions\ListBookings;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class EquipmentController extends Controller
{
    /**
     * The equipment catalog with where each one is, and the equipment waiting to be handed out or to come back.
     */
    public function index(ListBookings $listBookings): Response
    {
        $bookings = $listBookings->ofEquipment();
        $movements = EquipmentLoan::query()->with(['equipment:id,name,description', 'requisition.requester:id,name']);

        return Inertia::render('equipment/index', [
            'equipment' => Equipment::query()
                ->with(['businessUnit:id,name', 'openLoan.requisition.requester:id,name'])
                ->withCount('items')
                ->orderByDesc('is_active')
                ->orderBy('name')
                ->orderBy('id')
                ->get()
                ->map(fn (Equipment $equipment): array => [
                    ...$equipment->only(['id', 'name', 'description', 'serial_number', 'brand', 'model', 'business_unit_id', 'items_count']),
                    'city' => $equipment->businessUnit?->name,
                    'place' => $equipment->place->label(),
                    'condition' => $equipment->condition->value,
                    'condition_label' => $equipment->condition->label(),
                    'status' => $equipment->status()->value,
                    'status_label' => $equipment->status()->label(),
                    'holder' => $equipment->openLoan?->requisition?->requester?->name,
                    'bookings' => $bookings[$equipment->id] ?? [],
                ]),
            'toHandOut' => (clone $movements)
                ->requested([RequisitionStatus::Approved, RequisitionStatus::AdvanceReceived])
                ->get()
                ->sortBy('requisition.starts_on')
                ->values()
                ->map($this->movement(...)),
            'toReceive' => (clone $movements)
                ->out()
                ->get()
                ->sortBy('requisition.ends_on')
                ->values()
                ->map($this->movement(...)),
            'statuses' => EquipmentStatus::options(),
            'formOptions' => $this->formOptions(),
        ]);
    }

    /**
     * An equipment with the articles it includes, the trips it has gone on and its history, the most recent first. The
     * trips and the history each go a page at a time, and the history can show only what happened to one part.
     */
    public function show(Request $request, Equipment $equipment, ListHistorySubjects $listHistorySubjects): Response
    {
        $history = $listHistorySubjects->handle($equipment->events(), 'equipment_item_id', $request->string('history')->toString(), 'Solo el equipo');
        $equipment->load(['businessUnit:id,name', 'caseBusinessUnit:id,name', 'openLoan.requisition' => ['requester:id,name', 'project:id,name']]);
        $trip = $equipment->openLoan?->requisition;

        return Inertia::render('equipment/show', [
            'equipment' => [
                ...$equipment->only(['id', 'name', 'description', 'serial_number', 'brand', 'model', 'business_unit_id', 'case_business_unit_id', 'supplier', 'comments', 'is_active']),
                'city' => $equipment->businessUnit?->name,
                'case_city' => $equipment->caseBusinessUnit?->name,
                'place' => $equipment->place->value,
                'place_label' => $equipment->place->label(),
                'condition' => $equipment->condition->value,
                'condition_label' => $equipment->condition->label(),
                'purchased_on' => $equipment->purchased_on?->toDateString(),
                'has_calibration' => $equipment->calibration_path !== null,
                'status' => $equipment->status()->value,
                'status_label' => $equipment->status()->label(),
                'has_history' => $equipment->hasHistory(),
                'reviewed_at' => $equipment->reviewed_at?->toIso8601String(),
                'trip' => $trip === null ? null : [
                    'requisition_id' => $trip->id,
                    'number' => $trip->number,
                    'requester' => $trip->requester?->name,
                    'project' => $trip->project?->name,
                    'ends_on' => $trip->ends_on->toDateString(),
                ],
            ],
            'items' => $equipment->items()
                ->with('businessUnit:id,name')
                ->orderBy('id')
                ->get()
                ->map(fn (EquipmentItem $item): array => [
                    ...$item->only(['id', 'name', 'serial_number', 'brand', 'model', 'business_unit_id', 'comments']),
                    'city' => $item->businessUnit?->name,
                    'place' => $item->place->value,
                    'place_label' => $item->place->label(),
                    'condition' => $item->condition->value,
                    'condition_label' => $item->condition->label(),
                ]),
            'loans' => $equipment->loans()
                ->whereNotNull('handed_out_at')
                ->with(['requisition' => ['requester:id,name', 'project:id,name']])
                ->latest('handed_out_at')
                ->latest('id')
                ->paginate(self::PER_PAGE, pageName: 'loans_page')
                ->withQueryString()
                ->fragment('loans')
                ->through(fn (EquipmentLoan $loan): array => [
                    'id' => $loan->id,
                    'requisition_id' => $loan->requisition_id,
                    'number' => $loan->requisition?->number,
                    'requester' => $loan->requisition?->requester?->name,
                    'project' => $loan->requisition?->project?->name,
                    'handed_out_at' => $loan->handed_out_at?->toIso8601String(),
                    'returned_at' => $loan->returned_at?->toIso8601String(),
                    'return_condition' => $loan->return_condition?->value,
                    'return_condition_label' => $loan->return_condition?->label(),
                    'return_notes' => $loan->return_notes,
                ]),
            'events' => $equipment->events()
                ->with(['user:id,name', 'loan.requisition.requester:id,name'])
                ->when($history['subject'] !== null, fn (Builder $query) => $query->where('equipment_item_id', $history['item_id']))
                ->latest('id')
                ->paginate(self::PER_PAGE, pageName: ListHistorySubjects::PageName)
                ->withQueryString()
                ->fragment('history')
                ->through(fn (EquipmentEvent $event): array => [
                    ...$event->only(['id', 'item_name', 'changes', 'reason']),
                    'item_id' => $event->equipment_item_id,
                    'type_label' => $event->type->label(),
                    'user' => $event->user?->name,
                    'created_at' => $event->created_at->toIso8601String(),
                    'trip' => $event->loan?->requisition === null ? null : [
                        'requisition_id' => $event->loan->requisition_id,
                        'number' => $event->loan->requisition->number,
                        'requester' => $event->loan->requisition->requester?->name,
                    ],
                ]),
            'historySubject' => $history['subject'],
            'historySubjects' => $history['subjects'],
            'formOptions' => $this->formOptions(),
        ]);
    }

    /**
     * Save a new equipment and open it, to add the articles it includes.
     */
    public function store(SaveEquipmentRequest $request, #[CurrentUser] User $user, SaveEquipment $saveEquipment): RedirectResponse
    {
        $equipment = $saveEquipment->handle(new Equipment, $request->equipment(), $request->calibration(), $user, null);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Equipo creado. Agrega los artículos que incluye.']);

        return to_route('equipment.show', $equipment);
    }

    /**
     * Update an equipment.
     */
    public function update(SaveEquipmentRequest $request, Equipment $equipment, #[CurrentUser] User $user, SaveEquipment $saveEquipment): RedirectResponse
    {
        $saveEquipment->handle($equipment, $request->equipment(), $request->calibration(), $user, $request->reason());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Equipo actualizado.']);

        return to_route('equipment.show', $equipment);
    }

    /**
     * Delete an equipment registered by mistake, with its calibration; one with history can only be deactivated.
     */
    public function destroy(Equipment $equipment): RedirectResponse
    {
        if ($equipment->hasHistory()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'No se puede eliminar: el equipo ya tiene historial. Desactívalo en su lugar.']);

            return to_route('equipment.show', $equipment);
        }

        $equipment->delete();

        if ($equipment->calibration_path !== null) {
            Storage::disk(SaveEquipment::CalibrationDisk)->delete($equipment->calibration_path);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Equipo eliminado.']);

        return to_route('equipment.index');
    }

    /**
     * An equipment that has to leave or come back, with the trip that asked for it.
     *
     * @return array<string, mixed>
     */
    private function movement(EquipmentLoan $loan): array
    {
        return [
            'id' => $loan->id,
            'equipment' => $loan->equipment?->name,
            'description' => $loan->equipment?->description,
            'requisition_id' => $loan->requisition_id,
            'number' => $loan->requisition?->number,
            'requester' => $loan->requisition?->requester?->name,
            'starts_on' => $loan->requisition?->starts_on->toDateString(),
            'ends_on' => $loan->requisition?->ends_on->toDateString(),
        ];
    }

    /**
     * What the selects of the equipment and article dialogs offer.
     *
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'businessUnits' => BusinessUnit::query()->orderBy('name')->get(['id', 'name']),
            'places' => EquipmentPlace::options(),
            'conditions' => EquipmentCondition::options(),
        ];
    }
}
