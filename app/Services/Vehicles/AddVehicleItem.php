<?php

namespace App\Services\Vehicles;

use App\Enums\VehicleItemEventType;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;

class AddVehicleItem
{
    public function __construct(private TrackVehicleItem $trackVehicleItem) {}

    /**
     * Add one or several pieces of an article to a vehicle. The pieces of an article share its name and are numbered
     * as soon as there are two, after the ones the vehicle already has.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Vehicle $vehicle, User $user, string $name, int $quantity, array $data): void
    {
        DB::transaction(function () use ($vehicle, $user, $name, $quantity, $data): void {
            $pieces = $vehicle->items()->where('name', $name)->get();
            $name = $pieces->first()->name ?? $name;

            foreach ($pieces->whereNull('number') as $piece) {
                $piece->update(['number' => 1]);
            }

            $last = $pieces->max('number') ?? 0;
            $isNumbered = $pieces->count() + $quantity > 1;

            for ($piece = 1; $piece <= $quantity; $piece++) {
                $item = $vehicle->items()->make([...$data, 'name' => $name, 'number' => $isNumbered ? $last + $piece : null]);
                $this->trackVehicleItem->save($item, $user, VehicleItemEventType::Added);
            }
        });
    }
}
