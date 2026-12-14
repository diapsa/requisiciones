<?php

namespace App\Http\Requests;

use App\Enums\MaintenanceType;
use App\Models\Vehicle;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/**
 * Register or correct a maintenance. The permission is checked by the route, like the rest of the vehicles catalog.
 */
class SaveVehicleMaintenanceRequest extends FormRequest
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
            'type' => ['required', Rule::enum(MaintenanceType::class)],
            'performed_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'odometer_km' => ['required', 'integer', 'min:0', 'max:'.SaveVehicleInspectionRequest::MaxOdometerKm],
            'description' => ['required', 'string', 'max:1000'],
            'workshop' => ['nullable', 'string', 'max:150'],
            'cost' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999.99'],
            'receipt' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'services' => ['nullable', 'array'],
            'services.*' => ['integer', Rule::exists('scheduled_services', 'id')->where('vehicle_id', $vehicle->id)],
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
            'type.*' => 'Elige si fue preventivo o correctivo.',
            'performed_on.before_or_equal' => 'La fecha no puede ser posterior a hoy.',
            'performed_on.*' => 'Escribe la fecha del mantenimiento.',
            'odometer_km.required' => 'Escribe el kilometraje del vehículo.',
            'odometer_km.*' => 'Escribe el kilometraje en números enteros, sin puntos ni comas.',
            'description.required' => 'Describe qué se le hizo.',
            'description.max' => 'La descripción no puede tener más de 1,000 caracteres.',
            'workshop.max' => 'El taller no puede tener más de 150 caracteres.',
            'cost.*' => 'Escribe el costo en pesos, con hasta dos decimales.',
            'receipt.mimes' => 'El comprobante debe ser PDF, JPG, PNG o WEBP.',
            'receipt.max' => 'El comprobante no puede pesar más de 10 MB.',
            'receipt.*' => 'No se pudo subir el comprobante. Intenta de nuevo.',
            'services' => 'Elige servicios programados de este vehículo.',
            'services.*' => 'Elige servicios programados de este vehículo.',
        ];
    }

    /**
     * What is saved as it was written; the receipt and the services go apart.
     *
     * @return array<string, mixed>
     */
    public function maintenance(): array
    {
        return Arr::except($this->validated(), ['receipt', 'services']);
    }

    /**
     * The scheduled services that were done.
     *
     * @return list<int>
     */
    public function scheduledServiceIds(): array
    {
        return array_values(array_map(intval(...), $this->array('services')));
    }

    public function receipt(): ?UploadedFile
    {
        $receipt = $this->file('receipt');

        return $receipt instanceof UploadedFile ? $receipt : null;
    }
}
