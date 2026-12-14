<?php

namespace Database\Seeders;

use App\Models\Vehicle;
use Illuminate\Database\Seeder;

class VehicleSeeder extends Seeder
{
    /**
     * The company's vehicles: model, tank capacity in liters and km per liter.
     * Tank and mileage are reference values to confirm with the real vehicles; the administrator
     * can correct them, and the plates, in Catálogos > Vehículos.
     *
     * @var list<array{string, string, string}>
     */
    private const VEHICLES = [
        ['Kia Rio', '45', '15'],
        ['Nissan Versa', '41', '15'],
        ['JMC Vigus', '76', '10'],
    ];

    /**
     * Create the missing vehicles. Safe to run more than once, and it keeps the administrator's edits.
     */
    public function run(): void
    {
        foreach (self::VEHICLES as [$model, $tankCapacityLiters, $kmPerLiter]) {
            $vehicle = Vehicle::query()->firstOrCreate(['model' => $model], [
                'tank_capacity_liters' => $tankCapacityLiters,
                'km_per_liter' => $kmPerLiter,
                'is_active' => true,
            ]);

            if ($vehicle->wasRecentlyCreated) {
                $vehicle->addFirstItems();
            }
        }
    }
}
