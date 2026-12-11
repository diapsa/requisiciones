<?php

namespace App\Http\Requests;

use App\Models\VehicleInspection;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * What the odometer reads when the vehicle gets to the destination and when it leaves it to come back. The second one
 * is left empty until then.
 */
class RecordVehicleDestinationRequest extends FormRequest
{
    /**
     * See VehicleInspectionPolicy::recordArrival: whoever records the return also records the destination.
     */
    public function authorize(): bool
    {
        /** @var VehicleInspection $inspection */
        $inspection = $this->route('vehicleInspection');

        return $this->user()?->can('recordArrival', $inspection) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $odometer = ['integer', 'min:0', 'max:'.SaveVehicleInspectionRequest::MaxOdometerKm];

        return [
            'destination_arrival_km' => ['nullable', 'required_without:destination_departure_km', ...$odometer],
            'destination_departure_km' => ['nullable', ...$odometer],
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
            'destination_arrival_km.required_without' => 'Escribe el kilometraje con el que llegaron al destino.',
            'destination_arrival_km.*' => 'Escribe el kilometraje en números enteros, sin puntos ni comas.',
            'destination_departure_km.*' => 'Escribe el kilometraje en números enteros, sin puntos ni comas.',
        ];
    }

    /**
     * @return array{destination_arrival_km: int|null, destination_departure_km: int|null}
     */
    public function readings(): array
    {
        return [
            'destination_arrival_km' => $this->filled('destination_arrival_km') ? $this->integer('destination_arrival_km') : null,
            'destination_departure_km' => $this->filled('destination_departure_km') ? $this->integer('destination_departure_km') : null,
        ];
    }
}
