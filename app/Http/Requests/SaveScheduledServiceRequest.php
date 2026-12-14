<?php

namespace App\Http\Requests;

use App\Models\Vehicle;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Schedule a service of a vehicle or change how often it is due. The permission is checked by the route, like the rest
 * of the vehicles catalog.
 */
class SaveScheduledServiceRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Vehicle $vehicle */
        $vehicle = $this->route('vehicle');

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('scheduled_services')->where('vehicle_id', $vehicle->id)->ignore($this->route('scheduled_service'))],
            'interval_km' => ['nullable', 'required_without:interval_months', 'integer', 'min:1000', 'max:500000'],
            'interval_months' => ['nullable', 'integer', 'min:1', 'max:120'],
            'baseline_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'baseline_km' => ['required', 'integer', 'min:0', 'max:'.SaveVehicleInspectionRequest::MaxOdometerKm],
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
            'name.required' => 'Escribe qué servicio es.',
            'name.max' => 'El nombre no puede tener más de 100 caracteres.',
            'name.unique' => 'Este vehículo ya tiene programado ese servicio.',
            'interval_km.required_without' => 'Escribe cada cuántos kilómetros o cada cuántos meses toca.',
            'interval_km.*' => 'Escribe entre 1,000 y 500,000 km, sin puntos ni comas.',
            'interval_months.*' => 'Escribe entre 1 y 120 meses.',
            'baseline_on.before_or_equal' => 'La fecha no puede ser posterior a hoy.',
            'baseline_on.*' => 'Escribe cuándo se hizo por última vez.',
            'baseline_km.required' => 'Escribe con qué kilometraje se hizo por última vez.',
            'baseline_km.*' => 'Escribe el kilometraje en números enteros, sin puntos ni comas.',
        ];
    }
}
