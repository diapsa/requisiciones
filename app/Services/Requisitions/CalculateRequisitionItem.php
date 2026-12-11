<?php

namespace App\Services\Requisitions;

use App\Enums\CalculationMethod;
use Brick\Math\BigRational;
use Brick\Math\Exception\NumberFormatException;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

class CalculateRequisitionItem
{
    /**
     * Unit price, quantity and amount of a requisition item (see docs/reglas-de-negocio.md#cálculo-de-cada-partida).
     * Everything is calculated with exact fractions, never floats, and the amount always comes from the exact
     * values, not from a rounded unit price. Values only become pesos and cents when they are returned,
     * because the columns store two decimals.
     *
     * @param  array{unit_price?: string|int|null, quantity?: string|int|null, distance_km?: string|int|null, km_per_liter?: string|int|null, fuel_price_per_liter?: string|int|null, people_count?: int|null, days?: int|null, meals_per_day?: int|null}  $inputs
     * @return array{unit_price: string, quantity: string, amount: string}
     *
     * @throws InvalidArgumentException When an input the method needs is missing, is not a number or is not greater than zero.
     */
    public function handle(CalculationMethod $method, array $inputs): array
    {
        return match ($method) {
            // The cost of one trip is the liters it uses (distance ÷ km per liter) times the price per liter.
            CalculationMethod::FuelByDistance => $this->line(
                unitPrice: $this->positive($inputs, 'distance_km')
                    ->multipliedBy($this->positive($inputs, 'fuel_price_per_liter'))
                    ->dividedBy($this->positive($inputs, 'km_per_liter')),
                quantity: $this->positive($inputs, 'quantity'),
            ),
            CalculationMethod::PerPersonMeals => $this->line(
                unitPrice: $this->positive($inputs, 'unit_price'),
                quantity: $this->positive($inputs, 'days')->multipliedBy($this->positive($inputs, 'meals_per_day')),
                people: $this->positive($inputs, 'people_count'),
            ),
            CalculationMethod::PerPersonDaily => $this->line(
                unitPrice: $this->positive($inputs, 'unit_price'),
                quantity: $this->positive($inputs, 'days'),
                people: $this->positive($inputs, 'people_count'),
            ),
            CalculationMethod::PerNight, CalculationMethod::Fixed => $this->line(
                unitPrice: $this->positive($inputs, 'unit_price'),
                quantity: $this->positive($inputs, 'quantity'),
            ),
        };
    }

    /**
     * The amount is unit price × quantity (× people, for meals, breakfast and pantry) with the exact values.
     *
     * @return array{unit_price: string, quantity: string, amount: string}
     */
    private function line(BigRational $unitPrice, BigRational $quantity, ?BigRational $people = null): array
    {
        $amount = $unitPrice->multipliedBy($quantity)->multipliedBy($people ?? BigRational::one());

        return [
            'unit_price' => $this->toPesos($unitPrice),
            'quantity' => $this->toPesos($quantity),
            'amount' => $this->toPesos($amount),
        ];
    }

    /**
     * Two decimals, like the columns. Only a fraction of a cent, as in 650 km ÷ 15 km/L, gets rounded here.
     */
    private function toPesos(BigRational $value): string
    {
        return (string) $value->toScale(2, RoundingMode::HalfUp);
    }

    /**
     * @param  array<string, string|int|null>  $inputs
     *
     * @throws InvalidArgumentException
     */
    private function positive(array $inputs, string $key): BigRational
    {
        $value = $inputs[$key] ?? null;

        if ($value === null) {
            throw new InvalidArgumentException("The {$key} input must be greater than zero.");
        }

        try {
            $number = BigRational::of($value);
        } catch (NumberFormatException) {
            throw new InvalidArgumentException("The {$key} input must be a number.");
        }

        if ($number->isNegativeOrZero()) {
            throw new InvalidArgumentException("The {$key} input must be greater than zero.");
        }

        return $number;
    }
}
