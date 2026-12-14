<?php

namespace App\Services\Equipment;

use App\Enums\EquipmentCondition;
use App\Enums\EquipmentEventType;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewEquipment
{
    public function __construct(private CheckEquipment $checkEquipment, private TrackEquipment $trackEquipment) {}

    /**
     * Register that an equipment and each of its articles were looked for where they are kept, and how they were found
     * (docs/reglas-de-negocio.md#equipos). What is out on a trip cannot be reviewed.
     *
     * @param  array<int, array{condition: EquipmentCondition, comment: string|null}>  $items  By the id of the article.
     */
    public function handle(Equipment $equipment, User $user, EquipmentCondition $condition, ?string $notes, array $items): void
    {
        DB::transaction(function () use ($equipment, $user, $condition, $notes, $items): void {
            $equipment = Equipment::query()->lockForUpdate()->findOrFail($equipment->id);

            if ($equipment->openLoan !== null) {
                throw ValidationException::withMessages(['equipment' => 'Este equipo está en campo: revísalo cuando regrese.']);
            }

            if ($equipment->condition === $condition) {
                $this->trackEquipment->record($equipment, $user, EquipmentEventType::Reviewed, $notes);
            }

            $this->checkEquipment->handle($equipment, $user, EquipmentEventType::Reviewed, $condition, $notes, $items);
        });
    }
}
