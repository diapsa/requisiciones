<?php

namespace App\Http\Requests;

use App\Models\VehicleInspection;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * The odometer when the vehicle comes back from the trip.
 */
class RecordVehicleArrivalRequest extends FormRequest
{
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
            'arrival_km.required' => 'Escribe el kilometraje con el que llegó el vehículo.',
            'arrival_km.*' => 'Escribe el kilometraje en números enteros, sin puntos ni comas.',
        ];
    }

    /**
     * The car cannot come back with fewer kilometers than it left with.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $departureKm = $this->inspection()->departure_km;

                if (! $validator->errors()->has('arrival_km') && $departureKm !== null && $this->integer('arrival_km') < $departureKm) {
                    $validator->errors()->add('arrival_km', 'El kilometraje de llegada no puede ser menor que el de salida ('.number_format($departureKm).' km).');
                }
            },
        ];
    }

    public function arrivalKm(): int
    {
        return $this->integer('arrival_km');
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
