<?php

namespace App\Services\Documents;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStage;
use App\Enums\DocumentType;
use App\Enums\ExpenseReportStatus;
use App\Enums\InspectionMoment;
use App\Enums\InspectionResult;
use App\Enums\RequisitionStatus;
use App\Enums\VehicleCheckPoint;
use App\Enums\VehicleShot;
use App\Models\Approval;
use App\Models\DocumentExport;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\EquipmentLoanItem;
use App\Models\ExpenseReport;
use App\Models\Requisition;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleInspection;
use App\Models\VehicleInspectionItem;
use App\Models\VehicleInspectionShot;
use App\Models\VehicleItemCheck;
use App\Services\ExpenseReports\CompareRequisitionBudget;
use App\Services\Requisitions\CalculateRequisitionSettlement;
use App\Services\VehicleInspections\SaveVehicleInspection;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Spatie\Browsershot\Browsershot;
use Spatie\LaravelPdf\Enums\Format;
use Spatie\LaravelPdf\Facades\Pdf;
use Spatie\LaravelPdf\PdfBuilder;

class BuildDocumentPdf
{
    public function __construct(
        private CompareRequisitionBudget $compareBudget,
        private CalculateRequisitionSettlement $calculateSettlement,
    ) {}

    /**
     * The PDF of the requisition or expense report the export points to, with the shared page setup.
     * Fails when the record was deleted after the export was requested.
     */
    public function handle(DocumentExport $export): PdfBuilder
    {
        $exportable = $export->exportable;

        $pdf = match (true) {
            $export->type === DocumentType::Requisition && $exportable instanceof Requisition => $this->requisition($exportable),
            $export->type === DocumentType::ExpenseReport && $exportable instanceof ExpenseReport => $this->expenseReport($exportable),
            default => throw new LogicException("Export {$export->id} has no document to print."),
        };

        return $pdf
            ->format(Format::Letter)
            ->margins(12, 10, 20, 10)
            ->footerView('pdf.footer', ['generatedAt' => now()])
            ->meta(title: $this->fileName($export), author: config()->string('app.name'), creationDate: now())
            ->withBrowsershot(fn (Browsershot $browsershot): Browsershot => $browsershot
                ->timeout(90)
                ->protocolTimeout(90)
                ->addChromiumArguments(['disable-gpu', 'disable-dev-shm-usage']));
    }

    /**
     * Name the user downloads it with, for example requisicion-089_SALT_CLIENTE.pdf.
     */
    public function fileName(DocumentExport $export): string
    {
        $exportable = $export->exportable;

        return match (true) {
            $exportable instanceof Requisition => "requisicion-{$exportable->number}.pdf",
            $exportable instanceof ExpenseReport => "comprobacion-{$exportable->requisition->number}-{$exportable->sequence}.pdf",
            default => 'documento.pdf',
        };
    }

    private function requisition(Requisition $requisition): PdfBuilder
    {
        $requisition->load([
            'requester:id,name,signature_path',
            'businessUnit:id,code,name',
            'project:id,code,name',
            'department:id,name',
            'bankAccount',
            'closedBy:id,name',
            'items' => fn (HasMany $query) => $query->with(['expenseType:id,code,name', 'vehicle:id,model,plate_number'])->orderBy('id'),
            'payments' => fn (HasMany $query) => $query->notRejected()->orderBy('paid_on')->orderBy('id'),
            'approvals' => fn (MorphMany $query) => $query->with('approver:id,name,signature_path')->orderBy('decided_at'),
        ]);

        return Pdf::view('pdf.requisition', [
            'requisition' => $requisition,
            'expenseReports' => $requisition->expenseReports()
                ->orderBy('sequence')
                ->get()
                ->map(fn (ExpenseReport $expenseReport): array => [
                    'sequence' => $expenseReport->sequence,
                    'status' => $expenseReport->status->label(),
                    'submitted_at' => $expenseReport->submitted_at,
                    'total' => $expenseReport->totalAmount(),
                ]),
            'settlement' => $this->calculateSettlement->handle($requisition),
            'tone' => $this->statusTone($requisition->status),
            'showHistory' => $this->historyAddsDetail($requisition->approvals),
            'vehicleInspections' => $this->vehicleInspections($requisition),
            'equipment' => $this->equipment($requisition),
            'signatures' => [
                $this->signature('Solicitante', 'Envió', $requisition->requester, $requisition->submitted_at),
                $this->approvalSignature('Coordinador', $requisition->approvals, ApprovalStage::Coordinator),
                $this->approvalSignature('Gerente', $requisition->approvals, ApprovalStage::Manager),
            ],
        ]);
    }

    private function expenseReport(ExpenseReport $expenseReport): PdfBuilder
    {
        $expenseReport->load([
            'requisition.requester:id,name,signature_path',
            'requisition.project:id,code,name',
            'requisition.businessUnit:id,code,name',
            'expenses' => fn (HasMany $query) => $query->with('expenseType:id,code,name')->orderBy('line_number'),
            'approvals' => fn (MorphMany $query) => $query->with('approver:id,name,signature_path')->orderBy('decided_at'),
        ]);

        $budget = $this->compareBudget->handle($expenseReport->requisition);

        return Pdf::view('pdf.expense-report', [
            'expenseReport' => $expenseReport,
            'total' => $expenseReport->totalAmount(),
            'budget' => $budget,
            'usage' => $this->budgetUsage($budget['rows']),
            'tone' => $this->statusTone($expenseReport->status),
            'showHistory' => $this->historyAddsDetail($expenseReport->approvals),
            'signatures' => [
                $this->signature('Solicitante', 'Envió', $expenseReport->requisition->requester, $expenseReport->submitted_at),
                $this->approvalSignature('Coordinador', $expenseReport->approvals, ApprovalStage::Coordinator),
                $this->approvalSignature('Gerente', $expenseReport->approvals, ApprovalStage::Manager),
            ],
        ]);
    }

    /**
     * The equipment the trip takes and the articles it carries (docs/reglas-de-negocio.md#equipos). Once handed out, the
     * articles are the ones that left, with how they came back; before, the ones its catalog says it includes.
     *
     * @return list<array{name: string|null, description: string|null, serial_number: string|null, status: string, handed_out: string|null, departure_condition: string|null, confirmed_at: CarbonInterface|null, confirmation_notes: string|null, returned: string|null, return_condition: string|null, return_notes: string|null, articles: list<array{name: string, serial_number: string|null, departure: string|null, received: string|null, arrival: string|null, comment: string|null}>}>
     */
    private function equipment(Requisition $requisition): array
    {
        $describe = fn (?CarbonInterface $at, ?string $by): ?string => $at === null ? null : collect([$at->format('d/m/Y H:i'), $by])->filter()->implode(' · ');

        return array_values($requisition->equipmentLoans()
            ->with(['equipment.items', 'items', 'handedOutBy:id,name', 'receivedBy:id,name'])
            ->orderBy('id')
            ->get()
            ->map(fn (EquipmentLoan $loan): array => [
                'name' => $loan->equipment?->name,
                'description' => $loan->equipment?->description,
                'serial_number' => $loan->equipment?->serial_number,
                'status' => $loan->status()->label(),
                'handed_out' => $describe($loan->handed_out_at, $loan->handedOutBy?->name),
                'departure_condition' => $loan->departure_condition?->label(),
                'confirmed_at' => $loan->confirmed_at,
                'confirmation_notes' => $loan->confirmation_notes,
                'returned' => $describe($loan->returned_at, $loan->receivedBy?->name),
                'return_condition' => $loan->return_condition?->label(),
                'return_notes' => $loan->return_notes,
                'articles' => array_values($loan->handed_out_at !== null
                    ? $loan->items->sortBy('id')->map(fn (EquipmentLoanItem $item): array => [
                        'name' => $item->name,
                        'serial_number' => $item->serial_number,
                        'departure' => $item->condition_out->label(),
                        'received' => match ($item->was_received) {
                            true => 'Sí',
                            false => 'No',
                            null => null,
                        },
                        'arrival' => $item->condition_in?->label(),
                        'comment' => $item->comment,
                    ])->all()
                    : ($loan->equipment === null ? [] : $loan->equipment->items->sortBy('id')->map(fn (EquipmentItem $item): array => [
                        'name' => $item->name,
                        'serial_number' => $item->serial_number,
                        'departure' => null,
                        'received' => null,
                        'arrival' => null,
                        'comment' => null,
                    ])->all())),
            ])
            ->all());
    }

    /**
     * The vehicle check of each vehicle the trip uses, so the requisition and its checklist go in one document
     * (docs/reglas-de-negocio.md#revisión-del-vehículo). A vehicle nobody has checked yet is listed as pending.
     * The photos are embedded, because Chrome cannot read the private disk.
     *
     * @return list<array{vehicle: string, inspector: string|null, inspected_at: CarbonInterface|null, departure_km: int|null, fuel_level: string|null, destination_arrival_km: int|null, destination_departure_km: int|null, arrival_km: int|null, arrival_fuel_level: string|null, arrival_damage: string|null, outbound_km: int|null, local_km: int|null, return_km: int|null, distance_km: int|null, notes: string|null, attention_count: int, points: list<array{label: string, group: string, is_carried: bool, result: InspectionResult, comment: string|null, photo: string|null}>, shots: list<array{label: string, departure: string|null, arrival: string|null}>, departure_damage_photos: list<string>, arrival_damage_photos: list<string>, articles: list<array{name: string, departure: string|null, arrival: string|null, comment: string}>}>
     */
    private function vehicleInspections(Requisition $requisition): array
    {
        $inspections = $requisition->vehicleInspections()
            ->with(['vehicle:id,model,plate_number', 'inspector:id,name', 'items', 'itemChecks', 'shots'])
            ->get()
            ->keyBy('vehicle_id');

        $vehicles = $requisition->inspectableVehicles()
            ->concat($inspections->pluck('vehicle')->filter())
            ->unique('id');

        $entries = [];

        foreach ($vehicles as $vehicle) {
            /** @var Vehicle $vehicle */
            $inspection = $inspections->get($vehicle->id);

            $entries[] = [
                'vehicle' => collect([$vehicle->model, $vehicle->plate_number])->filter()->implode(' · '),
                'inspector' => $inspection?->inspector?->name,
                'inspected_at' => $inspection?->inspected_at,
                'departure_km' => $inspection?->departure_km,
                'fuel_level' => $inspection?->departure_fuel_level?->label(),
                'destination_arrival_km' => $inspection?->destination_arrival_km,
                'destination_departure_km' => $inspection?->destination_departure_km,
                'arrival_km' => $inspection?->arrival_km,
                'arrival_fuel_level' => $inspection?->arrival_fuel_level?->label(),
                'arrival_damage' => $inspection?->arrival_damage,
                'outbound_km' => $inspection?->outboundKm(),
                'local_km' => $inspection?->localKm(),
                'return_km' => $inspection?->returnKm(),
                'distance_km' => $inspection?->distanceKm(),
                'notes' => $inspection?->notes,
                'attention_count' => $inspection === null || $inspection->isPending() ? 0 : $inspection->attentionCount(),
                'points' => $inspection === null || $inspection->isPending() ? [] : $this->inspectionPoints($inspection),
                'shots' => $inspection === null ? [] : $this->inspectionShots($inspection),
                'departure_damage_photos' => $inspection === null ? [] : $this->damagePhotos($inspection, InspectionMoment::Departure),
                'arrival_damage_photos' => $inspection === null ? [] : $this->damagePhotos($inspection, InspectionMoment::Arrival),
                'articles' => array_values(($inspection === null ? collect() : $inspection->itemChecks)
                    ->map(fn (VehicleItemCheck $check): array => [
                        'name' => $check->name,
                        'departure' => $check->departure_status?->label(),
                        'arrival' => $check->arrival_status?->label(),
                        'comment' => collect([$check->departure_comment, $check->arrival_comment])->filter()->unique()->implode(' · '),
                    ])
                    ->all()),
            ];
        }

        return $entries;
    }

    /**
     * The points in checklist order, with their section so the PDF can tick the option found, and the photo as a data URI.
     *
     * @return list<array{label: string, group: string, is_carried: bool, result: InspectionResult, comment: string|null, photo: string|null}>
     */
    private function inspectionPoints(VehicleInspection $inspection): array
    {
        $items = $inspection->items->keyBy(fn (VehicleInspectionItem $item): string => $item->check_point->value);
        $points = [];

        foreach (VehicleCheckPoint::cases() as $checkPoint) {
            $item = $items->get($checkPoint->value);

            if ($item === null) {
                continue;
            }

            $points[] = [
                'label' => $checkPoint->label(),
                'group' => $checkPoint->group(),
                'is_carried' => $checkPoint->isCarried(),
                'result' => $item->result,
                'comment' => $item->comment,
                'photo' => $this->inspectionPhoto($item->photo_path),
            ];
        }

        return $points;
    }

    /**
     * A photo of the inspection as a data URI, or null when there is none.
     */
    /**
     * The required shots that have a photo, in screen order, with the one taken when it left next to the one taken when
     * it came back. An inspection filled in before the shots existed has none.
     *
     * @return list<array{label: string, departure: string|null, arrival: string|null}>
     */
    private function inspectionShots(VehicleInspection $inspection): array
    {
        $rows = [];

        foreach (VehicleShot::required() as $shot) {
            $photos = $inspection->shots->filter(fn (VehicleInspectionShot $photo): bool => $photo->shot === $shot);
            $departure = $photos->first(fn (VehicleInspectionShot $photo): bool => $photo->moment === InspectionMoment::Departure);
            $arrival = $photos->first(fn (VehicleInspectionShot $photo): bool => $photo->moment === InspectionMoment::Arrival);

            if ($departure === null && $arrival === null) {
                continue;
            }

            $rows[] = [
                'label' => $shot->label(),
                'departure' => $this->inspectionPhoto($departure?->path),
                'arrival' => $this->inspectionPhoto($arrival?->path),
            ];
        }

        return $rows;
    }

    /**
     * The damage photos of one moment as data URIs, in the order they were taken.
     *
     * @return list<string>
     */
    private function damagePhotos(VehicleInspection $inspection, InspectionMoment $moment): array
    {
        $photos = [];

        foreach ($inspection->shots->sortBy('id') as $photo) {
            if ($photo->shot === VehicleShot::Damage && $photo->moment === $moment) {
                $photos[] = $this->inspectionPhoto($photo->path);
            }
        }

        return array_values(array_filter($photos));
    }

    private function inspectionPhoto(?string $path): ?string
    {
        $disk = Storage::disk(SaveVehicleInspection::PhotoDisk);

        if ($path === null || ! $disk->exists($path)) {
            return null;
        }

        return 'data:'.($disk->mimeType($path) ?: 'image/jpeg').';base64,'.base64_encode((string) $disk->get($path));
    }

    /**
     * The latest authorization of a stage, shown as a signature box; empty while nobody has authorized.
     *
     * @param  Collection<int, Approval>  $approvals
     * @return array{role: string, action: string, name: string|null, signed_at: CarbonInterface|null, image: string|null}
     */
    private function approvalSignature(string $role, Collection $approvals, ApprovalStage $stage): array
    {
        $approval = $approvals
            ->filter(fn (Approval $approval): bool => $approval->stage === $stage && $approval->decision === ApprovalDecision::Approved)
            ->last();

        return $this->signature($role, 'Autorizó', $approval?->approver, $approval?->decided_at);
    }

    /**
     * A signature box. The image of the signature is printed only once the person sent or authorized, and only when
     * they uploaded one (docs/reglas-de-negocio.md#firmas).
     *
     * @return array{role: string, action: string, name: string|null, signed_at: CarbonInterface|null, image: string|null}
     */
    private function signature(string $role, string $action, ?User $user, ?CarbonInterface $signedAt): array
    {
        $disk = Storage::disk(User::SignatureDisk);
        $path = $user?->signature_path;

        return [
            'role' => $role,
            'action' => $action,
            'name' => $user?->name,
            'signed_at' => $signedAt,
            'image' => $signedAt === null || $path === null || ! $disk->exists($path)
                ? null
                : 'data:'.($disk->mimeType($path) ?: 'image/png').';base64,'.base64_encode((string) $disk->get($path)),
        ];
    }

    /**
     * The signatures already show who authorized; the history only adds something when a decision
     * went another way (returned, rejected, deposit not received) or someone left a comment.
     *
     * @param  Collection<int, Approval>  $approvals
     */
    private function historyAddsDetail(Collection $approvals): bool
    {
        return $approvals->contains(fn (Approval $approval): bool => $approval->comments !== null
            || ! in_array($approval->decision, [ApprovalDecision::Approved, ApprovalDecision::Confirmed], true));
    }

    /**
     * How much of each expense type's budget is spent, as a whole percentage; above 100 when it went over.
     *
     * @param  iterable<array{expense_type_id: int, expense_type: string, budgeted: string, spent: string, available: string}>  $rows
     * @return array<int, array{percent: int, over: bool}>
     */
    private function budgetUsage(iterable $rows): array
    {
        $usage = [];

        foreach ($rows as $row) {
            $budgeted = BigDecimal::of($row['budgeted']);
            $spent = BigDecimal::of($row['spent']);

            $percent = $budgeted->isZero()
                ? ($spent->isZero() ? 0 : 100)
                : $spent->multipliedBy(100)->dividedBy($budgeted, 0, RoundingMode::HalfUp)->toInt();

            $usage[$row['expense_type_id']] = [
                'percent' => $percent,
                'over' => $spent->isGreaterThan($budgeted),
            ];
        }

        return $usage;
    }

    /**
     * Color of the status stamp.
     */
    private function statusTone(RequisitionStatus|ExpenseReportStatus $status): string
    {
        return match ($status) {
            RequisitionStatus::Approved, RequisitionStatus::AdvanceReceived, RequisitionStatus::Closed, ExpenseReportStatus::Approved => 'success',
            RequisitionStatus::Submitted, ExpenseReportStatus::Submitted => 'warning',
            RequisitionStatus::Rejected, RequisitionStatus::Cancelled, ExpenseReportStatus::Rejected => 'danger',
            RequisitionStatus::Draft, ExpenseReportStatus::Draft => 'neutral',
        };
    }
}
