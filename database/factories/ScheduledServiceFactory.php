<?php

namespace Database\Factories;

use App\Models\ScheduledService;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScheduledService>
 */
class ScheduledServiceFactory extends Factory
{
    /**
     * An oil change every 10,000 km or 6 months, last done a month ago at 45,000 km.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vehicle_id' => Vehicle::factory(),
            'name' => 'Cambio de aceite',
            'interval_km' => 10000,
            'interval_months' => 6,
            'baseline_on' => today()->subMonth(),
            'baseline_km' => 45000,
        ];
    }
}
