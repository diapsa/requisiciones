<?php

namespace Tests\Feature\Database\Seeders;

use App\Enums\CalculationMethod;
use App\Models\ExpenseType;
use Database\Seeders\ExpenseTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseTypeSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_the_initial_expense_types_in_screen_order(): void
    {
        $this->seed(ExpenseTypeSeeder::class);

        $expenseTypes = ExpenseType::query()->orderBy('sort_order')->get();

        $this->assertCount(14, $expenseTypes);
        $this->assertSame('fuel', $expenseTypes->first()->code);
        $this->assertSame(CalculationMethod::FuelByDistance, $expenseTypes->first()->calculation_method);
        $this->assertSame('other', $expenseTypes->last()->code);
        $this->assertFalse($expenseTypes->firstWhere('code', 'airfare')->is_requestable);
        $this->assertTrue($expenseTypes->firstWhere('code', 'lodging')->is_requestable);
        $this->assertSame(['breakfast', 'pantry'], $expenseTypes->where('calculation_method', CalculationMethod::PerPersonDaily)->pluck('code')->all());
    }

    public function test_running_it_again_neither_duplicates_nor_overwrites_edits(): void
    {
        $this->seed(ExpenseTypeSeeder::class);
        ExpenseType::query()->where('code', 'tolls')->update(['name' => 'Peajes']);

        $this->seed(ExpenseTypeSeeder::class);

        $this->assertDatabaseCount('expense_types', 14);
        $this->assertDatabaseHas('expense_types', ['code' => 'tolls', 'name' => 'Peajes']);
    }
}
