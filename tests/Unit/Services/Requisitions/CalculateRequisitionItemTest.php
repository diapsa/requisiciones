<?php

namespace Tests\Unit\Services\Requisitions;

use App\Enums\CalculationMethod;
use App\Services\Requisitions\CalculateRequisitionItem;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CalculateRequisitionItemTest extends TestCase
{
    /**
     * @param  array<string, numeric-string|int>  $inputs
     * @param  array{unit_price: string, quantity: string, amount: string}  $expected
     */
    #[DataProvider('calculations')]
    public function test_calculates_the_unit_price_quantity_and_amount(CalculationMethod $method, array $inputs, array $expected): void
    {
        $this->assertSame($expected, (new CalculateRequisitionItem)->handle($method, $inputs));
    }

    /**
     * Examples from docs/reglas-de-negocio.md#cálculo-de-cada-partida, plus cases where using a rounded unit price would change the amount.
     *
     * @return array<string, array{CalculationMethod, array<string, numeric-string|int>, array{unit_price: string, quantity: string, amount: string}}>
     */
    public static function calculations(): array
    {
        return [
            'fuel: 650 km at 15 km/L and $25 per liter' => [
                CalculationMethod::FuelByDistance,
                ['distance_km' => '650', 'km_per_liter' => '15', 'fuel_price_per_liter' => '25', 'quantity' => 1],
                ['unit_price' => '1083.33', 'quantity' => '1.00', 'amount' => '1083.33'],
            ],
            'fuel: two trips come from the exact cost, not from 1083.33 × 2' => [
                CalculationMethod::FuelByDistance,
                ['distance_km' => '650', 'km_per_liter' => '15', 'fuel_price_per_liter' => '25', 'quantity' => 2],
                ['unit_price' => '1083.33', 'quantity' => '2.00', 'amount' => '2166.67'],
            ],
            'fuel: three trips are exactly 3250' => [
                CalculationMethod::FuelByDistance,
                ['distance_km' => '650', 'km_per_liter' => '15', 'fuel_price_per_liter' => '25', 'quantity' => 3],
                ['unit_price' => '1083.33', 'quantity' => '3.00', 'amount' => '3250.00'],
            ],
            'meals: 2 people, 3 days, 2 meals a day at $170' => [
                CalculationMethod::PerPersonMeals,
                ['people_count' => 2, 'days' => 3, 'meals_per_day' => 2, 'unit_price' => '170'],
                ['unit_price' => '170.00', 'quantity' => '6.00', 'amount' => '2040.00'],
            ],
            'lodging: 3 nights at $850' => [
                CalculationMethod::PerNight,
                ['unit_price' => '850', 'quantity' => 3],
                ['unit_price' => '850.00', 'quantity' => '3.00', 'amount' => '2550.00'],
            ],
            'fixed: a fraction of a cent goes to the nearest cent' => [
                CalculationMethod::Fixed,
                ['unit_price' => '99.99', 'quantity' => '1.5'],
                ['unit_price' => '99.99', 'quantity' => '1.50', 'amount' => '149.99'],
            ],
            'pantry: 4 people, 7 days at $47.16' => [
                CalculationMethod::PerPersonDaily,
                ['unit_price' => '47.16', 'people_count' => 4, 'days' => 7],
                ['unit_price' => '47.16', 'quantity' => '7.00', 'amount' => '1320.48'],
            ],
        ];
    }

    /**
     * @param  array<string, numeric-string|int>  $inputs
     */
    #[DataProvider('invalidInputs')]
    public function test_rejects_a_missing_or_non_positive_input(CalculationMethod $method, array $inputs, string $field): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("The {$field} input must be greater than zero.");

        (new CalculateRequisitionItem)->handle($method, $inputs);
    }

    public function test_rejects_an_input_that_is_not_a_number(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The unit_price input must be a number.');

        (new CalculateRequisitionItem)->handle(CalculationMethod::Fixed, ['unit_price' => 'cien', 'quantity' => 1]);
    }

    /**
     * @return array<string, array{CalculationMethod, array<string, numeric-string|int>, string}>
     */
    public static function invalidInputs(): array
    {
        return [
            'fuel without km per liter' => [
                CalculationMethod::FuelByDistance,
                ['distance_km' => '650', 'fuel_price_per_liter' => '25', 'quantity' => 1],
                'km_per_liter',
            ],
            'fuel with zero km per liter' => [
                CalculationMethod::FuelByDistance,
                ['distance_km' => '650', 'km_per_liter' => '0', 'fuel_price_per_liter' => '25', 'quantity' => 1],
                'km_per_liter',
            ],
            'meals without people' => [
                CalculationMethod::PerPersonMeals,
                ['days' => 3, 'meals_per_day' => 2, 'unit_price' => '170'],
                'people_count',
            ],
            'fixed with a negative quantity' => [
                CalculationMethod::Fixed,
                ['unit_price' => '100', 'quantity' => '-1'],
                'quantity',
            ],
        ];
    }
}
