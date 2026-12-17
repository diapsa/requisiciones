<?php

namespace App\Http\Requests;

use App\Enums\FuelLevel;
use App\Http\Requests\Concerns\ChecksVehicleItems;
use App\Http\Requests\Concerns\ReceivesVehicleShots;
use App\Models\VehicleInspection;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * How the vehicle comes back from the trip: the odometer, the fuel, any damage, what it carries and its photos.
 */
class RecordVehicleArrivalRequest extends FormRequest
{
    use ChecksVehicleItems;
    use ReceivesVehicleShots;

    /**
     * See VehicleInspectionPolicy::recordArrival.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('recordArrival', $this->inspection()) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'arrival_km' => ['required', 'integer', 'min:0', 'max:'.SaveVehicleInspectionRequest::MaxOdometerKm],
            'arrival_fuel_level' => ['required', Rule::enum(FuelLevel::class)],
            'has_damage' => ['required', 'boolean'],
            'arrival_damage' => ['nullable', 'required_if_accepted:has_damage', 'string', 'max:500'],
            ...$this->articleRules($this->inspection()->itemsToReturn()),
            ...$this->shotRules($this->inspection()->arrived_at === null),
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
            'arrival_km.required' => 'Escribe el kilometraje con el que regresó el vehículo.',
            'arrival_km.*' => 'Escribe el kilometraje en números enteros, sin puntos ni comas.',
            'arrival_fuel_level.required' => 'Marca el nivel de combustible con el que regresó.',
            'arrival_fuel_level.*' => 'Elige un nivel de combustible de la lista.',
            'has_damage.*' => 'Marca si el vehículo regresó con algún daño.',
            'arrival_damage.required_if_accepted' => 'Describe el daño.',
            'arrival_damage.max' => 'La descripción no puede tener más de 500 caracteres.',
            ...$this->articleMessages(),
            ...$this->shotMessages(),
        ];
    }

    /**
     * How the vehicle came back. Without damage, the description and the photo are left out even if they were sent.
     *
     * @return array{arrival_km: int, arrival_fuel_level: FuelLevel, arrival_damage: string|null}
     */
    public function arrival(): array
    {
        return [
            'arrival_km' => $this->integer('arrival_km'),
            'arrival_fuel_level' => $this->enum('arrival_fuel_level', FuelLevel::class) ?? FuelLevel::Full,
            'arrival_damage' => $this->boolean('has_damage') ? $this->string('arrival_damage')->trim()->toString() : null,
        ];
    }

    /**
     * Without damage there is no damage photo to keep: the new ones are left out and the saved ones go away.
     */
    public function hasDamage(): bool
    {
        return $this->boolean('has_damage');
    }

    /**
     * The inspection bound to the {vehicleInspection} route parameter.
     */
    private function inspection(): VehicleInspection
    {
        /** @var VehicleInspection */
        return $this->route('vehicleInspection');
    }
}
