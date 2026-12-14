<?php

namespace Database\Seeders;

use App\Enums\CalculationMethod;
use App\Models\ExpenseType;
use Illuminate\Database\Seeder;

class ExpenseTypeSeeder extends Seeder
{
    /**
     * Initial catalog from docs/reglas-de-negocio.md#tipos-de-gasto, in screen order:
     * code, name, calculation method, unit and whether it can be requested in a requisition.
     *
     * @var list<array{string, string, CalculationMethod, string, bool}>
     */
    private const EXPENSE_TYPES = [
        ['fuel', 'Combustibles y lubricantes', CalculationMethod::FuelByDistance, 'CARGA', true],
        ['tolls', 'Casetas', CalculationMethod::Fixed, 'TICKET', true],
        ['meals', 'Comida', CalculationMethod::PerPersonMeals, 'CONSUMO', true],
        ['breakfast', 'Desayuno', CalculationMethod::PerPersonDaily, 'DESAYUNO', true],
        ['pantry', 'Despensa', CalculationMethod::PerPersonDaily, 'DÍA', true],
        ['lodging', 'Hospedaje', CalculationMethod::PerNight, 'NOCHE', true],
        ['materials', 'Materiales', CalculationMethod::Fixed, 'ÚNICO', true],
        ['airfare', 'Boletos de avión', CalculationMethod::Fixed, 'ÚNICO', false],
        ['bus_fare', 'Boletos de autobús', CalculationMethod::Fixed, 'ÚNICO', false],
        ['taxi', 'Taxis', CalculationMethod::Fixed, 'ÚNICO', false],
        ['parking', 'Estacionamiento', CalculationMethod::Fixed, 'ÚNICO', false],
        ['office_supplies', 'Papelería', CalculationMethod::Fixed, 'ÚNICO', false],
        ['courier', 'Mensajería', CalculationMethod::Fixed, 'ÚNICO', false],
        ['other', 'Otros', CalculationMethod::Fixed, 'ÚNICO', true],
    ];

    /**
     * Most a meal invoice can be per person before it needs a justification; administration can change it.
     */
    private const MealCapPerPerson = '170.00';

    /**
     * Create the missing expense types. Safe to run more than once, and it keeps the administrator's edits.
     */
    public function run(): void
    {
        foreach (self::EXPENSE_TYPES as $index => [$code, $name, $calculationMethod, $defaultUnit, $isRequestable]) {
            ExpenseType::query()->firstOrCreate(['code' => $code], [
                'name' => $name,
                'calculation_method' => $calculationMethod,
                'default_unit' => $defaultUnit,
                'cap_per_person' => $code === 'meals' ? self::MealCapPerPerson : null,
                'is_requestable' => $isRequestable,
                'sort_order' => $index + 1,
            ]);
        }
    }
}
