<?php

namespace App\Services\Requisitions;

use App\Models\ExpenseType;
use App\Models\Requisition;
use App\Models\RequisitionItem;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;

class SaveRequisitionItem
{
    public function __construct(private CalculateRequisitionItem $calculateRequisitionItem) {}

    /**
     * Add an item to a draft, or change one, with its amount calculated and the requisition total updated.
     * Fuel items copy the vehicle's tank and mileage, so later changes to the vehicle do not move the requisition.
     *
     * @param  array{expense_type_id: int, vehicle_id: int|null, description: string|null, origin: string|null, destination: string|null, distance_km: string|null, fuel_price_per_liter: string|null, people_count: int|null, days: int|null, meals_per_day: int|null, unit_price: string|null, quantity: string|null}  $attributes
     */
    public function handle(Requisition $requisition, RequisitionItem $item, array $attributes): RequisitionItem
    {
        return DB::transaction(function () use ($requisition, $item, $attributes): RequisitionItem {
            $requisition = $requisition->lockForOpenMutation();
            $expenseType = ExpenseType::query()->findOrFail($attributes['expense_type_id']);
            $vehicle = $attributes['vehicle_id'] === null ? null : Vehicle::query()->findOrFail($attributes['vehicle_id']);

            $item->fill([
                ...$attributes,
                'tank_capacity_liters' => $vehicle?->tank_capacity_liters,
                'km_per_liter' => $vehicle?->km_per_liter,
                'unit' => $expenseType->default_unit,
            ]);
            $item->fill($this->calculateRequisitionItem->handle($expenseType->calculation_method, [
                'unit_price' => $attributes['unit_price'],
                'quantity' => $attributes['quantity'],
                'distance_km' => $attributes['distance_km'],
                'km_per_liter' => $vehicle?->km_per_liter,
                'fuel_price_per_liter' => $attributes['fuel_price_per_liter'],
                'people_count' => $attributes['people_count'],
                'days' => $attributes['days'],
                'meals_per_day' => $attributes['meals_per_day'],
            ]));

            $requisition->items()->save($item);
            $requisition->refreshTotal();

            return $item;
        });
    }
}
