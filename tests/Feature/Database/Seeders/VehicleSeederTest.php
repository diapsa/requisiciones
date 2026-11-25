<?php

namespace Tests\Feature\Database\Seeders;

use App\Models\Vehicle;
use Database\Seeders\VehicleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehicleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_the_company_vehicles_as_active(): void
    {
        $this->seed(VehicleSeeder::class);

        $this->assertSame(
            ['JMC Vigus', 'Kia Rio', 'Nissan Versa'],
            Vehicle::query()->where('is_active', true)->orderBy('model')->pluck('model')->all(),
        );
        $this->assertDatabaseHas('vehicles', ['model' => 'Kia Rio', 'tank_capacity_liters' => '45.00', 'km_per_liter' => '15.00']);
    }

    public function test_running_it_again_neither_duplicates_nor_overwrites_edits(): void
    {
        $this->seed(VehicleSeeder::class);
        Vehicle::query()->where('model', 'Kia Rio')->update(['km_per_liter' => '16.50', 'plate_number' => 'ABC-123']);

        $this->seed(VehicleSeeder::class);

        $this->assertDatabaseCount('vehicles', 3);
        $this->assertDatabaseHas('vehicles', ['model' => 'Kia Rio', 'km_per_liter' => '16.50', 'plate_number' => 'ABC-123']);
    }
}
