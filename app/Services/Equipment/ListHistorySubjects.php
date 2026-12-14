<?php

namespace App\Services\Equipment;

use App\Models\Equipment;
use App\Models\EquipmentEvent;
use App\Models\Vehicle;
use App\Models\VehicleItemEvent;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * What the history of an equipment or of the inventory of a vehicle can be narrowed to: the equipment itself or one of
 * its articles. Equipment and vehicle share the screen of their history.
 */
final class ListHistorySubjects
{
    /** The subject of what happened to the equipment itself, not to one of its articles. */
    public const string Own = 'equipment';

    /** The page parameter of the history, apart from the other lists of the same screen. */
    public const string PageName = 'history_page';

    /**
     * The subjects with events, the equipment itself first when something happened to it and then each article with the
     * last name it had, by name; and the chosen one when it is among them, with the article it narrows to (null for the
     * equipment itself).
     *
     * @param  HasMany<EquipmentEvent, Equipment>|HasMany<VehicleItemEvent, Vehicle>  $events
     * @param  string  $itemColumn  The column of the article the event is about.
     * @param  string  $chosen  What the person chose: an article id, self::Own or empty for everything.
     * @param  string|null  $ownLabel  How the equipment itself is called; null when its history is only about articles.
     * @return array{subject: string|null, item_id: int|null, subjects: list<array{value: string, label: string}>}
     */
    public function handle(HasMany $events, string $itemColumn, string $chosen, ?string $ownLabel): array
    {
        $query = $events->getQuery()->toBase();
        $subjects = array_values((clone $query)
            ->whereIn('id', (clone $query)->selectRaw('max(id)')->whereNotNull($itemColumn)->groupBy($itemColumn))
            ->orderBy('item_name')
            ->get([$itemColumn, 'item_name'])
            ->map(fn (object $event): array => ['value' => (string) $event->{$itemColumn}, 'label' => (string) $event->item_name])
            ->all());

        if ($ownLabel !== null && (clone $query)->whereNull($itemColumn)->exists()) {
            $subjects = [['value' => self::Own, 'label' => $ownLabel], ...$subjects];
        }

        $subject = in_array($chosen, array_column($subjects, 'value'), true) ? $chosen : null;

        return [
            'subject' => $subject,
            'item_id' => $subject === null || $subject === self::Own ? null : (int) $subject,
            'subjects' => $subjects,
        ];
    }
}
