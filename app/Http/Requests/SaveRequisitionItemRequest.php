<?php

namespace App\Http\Requests;

use App\Enums\CalculationMethod;
use App\Models\ExpenseType;
use App\Models\Requisition;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Adding and changing an item validate the same fields, which depend on how the chosen expense type is calculated.
 */
class SaveRequisitionItemRequest extends FormRequest
{
    private ?ExpenseType $expenseType = null;

    /**
     * Only whoever can change the draft adds or changes its items (see RequisitionPolicy::update).
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->requisition()) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $money = ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999'];

        return [
            'expense_type_id' => [
                'required',
                'integer',
                Rule::exists('expense_types', 'id')->where('is_requestable', true),
                $this->fuelOnlyWhenDeductible(...),
            ],
            ...match ($this->expenseType()?->calculation_method) {
                CalculationMethod::FuelByDistance => [
                    'vehicle_id' => ['required', 'integer', Rule::exists('vehicles', 'id')->where('is_active', true)],
                    'origin' => ['required', 'string', 'max:150'],
                    'destination' => ['required', 'string', 'max:150'],
                    'distance_km' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999'],
                    'fuel_price_per_liter' => $money,
                    'quantity' => ['required', 'integer', 'min:1', 'max:99'],
                ],
                CalculationMethod::PerPersonMeals => [
                    'people_count' => ['required', 'integer', 'min:1', 'max:50'],
                    'days' => ['required', 'integer', 'min:1', 'max:365'],
                    'meals_per_day' => ['required', 'integer', 'min:1', 'max:2'],
                    'unit_price' => $money,
                ],
                CalculationMethod::PerPersonDaily => [
                    'people_count' => ['required', 'integer', 'min:1', 'max:50'],
                    'days' => ['required', 'integer', 'min:1', 'max:365'],
                    'unit_price' => $money,
                ],
                CalculationMethod::PerNight => [
                    'description' => ['nullable', 'string', 'max:255'],
                    'unit_price' => $money,
                    'quantity' => ['required', 'integer', 'min:1', 'max:365'],
                ],
                CalculationMethod::Fixed => [
                    'description' => ['required', 'string', 'max:255'],
                    'unit_price' => $money,
                    'quantity' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999'],
                ],
                null => [],
            },
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'expense_type_id.required' => 'Elige el tipo de gasto.',
            'expense_type_id.integer' => 'Elige un tipo de gasto de la lista.',
            'expense_type_id.exists' => 'Elige un tipo de gasto de la lista.',
            'vehicle_id.required' => 'Elige el vehículo.',
            'vehicle_id.integer' => 'Elige un vehículo activo de la lista.',
            'vehicle_id.exists' => 'Elige un vehículo activo de la lista.',
            'origin.required' => 'Escribe el origen.',
            'origin.max' => 'El origen no puede tener más de 150 caracteres.',
            'destination.required' => 'Escribe el destino.',
            'destination.max' => 'El destino no puede tener más de 150 caracteres.',
            'distance_km.required' => 'Escribe la distancia.',
            'distance_km.*' => 'Escribe una distancia en km mayor a cero, con hasta dos decimales.',
            'fuel_price_per_liter.required' => 'Escribe el precio del litro.',
            'fuel_price_per_liter.*' => 'Escribe un precio mayor a cero, con hasta dos decimales.',
            'people_count.required' => 'Escribe cuántas personas viajan.',
            'people_count.*' => 'Escribe un número de personas entre 1 y 50.',
            'days.required' => 'Escribe los días.',
            'days.*' => 'Escribe un número de días entre 1 y 365.',
            'meals_per_day.required' => 'Escribe cuántas comidas al día.',
            'meals_per_day.*' => 'Escribe 1 o 2 comidas al día: comida y cena. El desayuno va en su propia partida.',
            'description.required' => 'Describe el gasto.',
            'description.max' => 'La descripción no puede tener más de 255 caracteres.',
            'unit_price.required' => 'Escribe el precio.',
            'unit_price.*' => 'Escribe un precio mayor a cero, con hasta dos decimales.',
            'quantity.required' => 'Escribe la cantidad.',
            'quantity.*' => 'Escribe una cantidad mayor a cero.',
        ];
    }

    /**
     * The validated item with the types SaveRequisitionItem expects. Fields the expense type does not use are
     * null, so changing the type of an item does not leave old data behind.
     *
     * @return array{expense_type_id: int, vehicle_id: int|null, description: string|null, origin: string|null, destination: string|null, distance_km: string|null, fuel_price_per_liter: string|null, people_count: int|null, days: int|null, meals_per_day: int|null, unit_price: string|null, quantity: string|null}
     */
    public function itemAttributes(): array
    {
        $method = $this->expenseType()?->calculation_method;
        $isFuel = $method === CalculationMethod::FuelByDistance;
        $isMeals = $method === CalculationMethod::PerPersonMeals;
        $isPerPerson = $isMeals || $method === CalculationMethod::PerPersonDaily;

        return [
            'expense_type_id' => $this->integer('expense_type_id'),
            'vehicle_id' => $isFuel ? $this->integer('vehicle_id') : null,
            'description' => $isFuel || $isPerPerson ? null : $this->text('description'),
            'origin' => $isFuel ? $this->text('origin') : null,
            'destination' => $isFuel ? $this->text('destination') : null,
            'distance_km' => $isFuel ? $this->text('distance_km') : null,
            'fuel_price_per_liter' => $isFuel ? $this->text('fuel_price_per_liter') : null,
            'people_count' => $isPerPerson ? $this->integer('people_count') : null,
            'days' => $isPerPerson ? $this->integer('days') : null,
            'meals_per_day' => $isMeals ? $this->integer('meals_per_day') : null,
            'unit_price' => $isFuel ? null : $this->text('unit_price'),
            'quantity' => $isPerPerson ? null : $this->text('quantity'),
        ];
    }

    /**
     * The requestable expense type the item is for, looked up once.
     */
    /**
     * Fuel needs a vehicle and gas stations always invoice, so it goes in the deductible requisition of the trip
     * (docs/reglas-de-negocio.md#requisiciones-nc).
     */
    private function fuelOnlyWhenDeductible(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->requisition()->is_deductible && $this->expenseType()?->calculation_method === CalculationMethod::FuelByDistance) {
            $fail('La gasolina va en la requisición comprobable.');
        }
    }

    private function expenseType(): ?ExpenseType
    {
        return $this->expenseType ??= ExpenseType::query()
            ->where('is_requestable', true)
            ->find($this->integer('expense_type_id'));
    }

    private function text(string $key): ?string
    {
        return $this->filled($key) ? $this->string($key)->trim()->toString() : null;
    }

    /**
     * The requisition bound to the {requisition} route parameter.
     */
    private function requisition(): Requisition
    {
        /** @var Requisition */
        return $this->route('requisition');
    }
}
