<?php

namespace Tests\Feature\Database\Seeders;

use App\Models\BusinessUnit;
use Database\Seeders\BusinessUnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessUnitSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_saltillo_with_the_code_used_in_the_folio(): void
    {
        $this->seed(BusinessUnitSeeder::class);

        $this->assertDatabaseHas('business_units', ['code' => 'SALT', 'name' => 'Saltillo']);
    }

    public function test_running_it_again_neither_duplicates_nor_overwrites_edits(): void
    {
        $this->seed(BusinessUnitSeeder::class);
        BusinessUnit::query()->where('code', 'SALT')->update(['name' => 'Saltillo, Coahuila']);

        $this->seed(BusinessUnitSeeder::class);

        $this->assertDatabaseCount('business_units', 1);
        $this->assertDatabaseHas('business_units', ['code' => 'SALT', 'name' => 'Saltillo, Coahuila']);
    }
}
