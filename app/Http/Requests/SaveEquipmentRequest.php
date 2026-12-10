<?php

namespace App\Http\Requests;

use App\Enums\EquipmentCondition;
use App\Enums\EquipmentPlace;
use App\Models\Equipment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/**
 * Register or edit an equipment. The permission is checked by the route.
 */
class SaveEquipmentRequest extends FormRequest
{
    /**
     * Read the unchecked "active" checkbox as false.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:150'],
            'serial_number' => ['nullable', 'string', 'max:60', Rule::unique('equipment', 'serial_number')->ignore($this->route('equipment'))],
            'brand' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'business_unit_id' => ['required', 'integer', Rule::exists('business_units', 'id')],
            'place' => ['required', Rule::enum(EquipmentPlace::class)],
            'case_business_unit_id' => ['nullable', 'integer', Rule::exists('business_units', 'id')],
            'condition' => ['required', Rule::enum(EquipmentCondition::class)],
            'purchased_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'supplier' => ['nullable', 'string', 'max:150'],
            'calibration' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'comments' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
            'reason' => [Rule::requiredIf($this->needsReason()), 'nullable', 'string', 'max:500'],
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
            'name.required' => 'Escribe el nombre del equipo.',
            'name.max' => 'El nombre no puede tener más de 100 caracteres.',
            'description.required' => 'Describe qué equipo es.',
            'description.max' => 'La descripción no puede tener más de 150 caracteres.',
            'serial_number.unique' => 'Ya hay un equipo con ese número de serie.',
            'serial_number.max' => 'El número de serie no puede tener más de 60 caracteres.',
            'brand.max' => 'La marca no puede tener más de 100 caracteres.',
            'model.max' => 'El modelo no puede tener más de 100 caracteres.',
            'business_unit_id.*' => 'Elige en qué ciudad está el equipo.',
            'place.*' => 'Elige en qué lugar se guarda.',
            'case_business_unit_id.*' => 'Elige en qué ciudad está el maletín.',
            'condition.*' => 'Elige la condición del equipo.',
            'purchased_on.before_or_equal' => 'La fecha de compra no puede ser posterior a hoy.',
            'purchased_on.*' => 'Escribe la fecha de compra.',
            'supplier.max' => 'El proveedor no puede tener más de 150 caracteres.',
            'calibration.mimes' => 'La calibración debe ser PDF, JPG, PNG o WEBP.',
            'calibration.max' => 'La calibración no puede pesar más de 10 MB.',
            'calibration.*' => 'No se pudo subir la calibración. Intenta de nuevo.',
            'comments.max' => 'Los comentarios no pueden tener más de 1,000 caracteres.',
            'reason.required' => 'Explica por qué lo cambias.',
            'reason.max' => 'El motivo no puede tener más de 500 caracteres.',
        ];
    }

    /**
     * What is saved as it was written; the calibration file and the reason of the change go apart.
     *
     * @return array<string, mixed>
     */
    public function equipment(): array
    {
        return Arr::except($this->validated(), ['calibration', 'reason']);
    }

    /**
     * Why it changes, for its history.
     */
    public function reason(): ?string
    {
        return $this->filled('reason') ? $this->string('reason')->trim()->toString() : null;
    }

    public function calibration(): ?UploadedFile
    {
        $calibration = $this->file('calibration');

        return $calibration instanceof UploadedFile ? $calibration : null;
    }

    /**
     * Whether a saved equipment changes its condition, or is activated or deactivated.
     */
    private function needsReason(): bool
    {
        $equipment = $this->route('equipment');

        return $equipment instanceof Equipment
            && ($this->input('condition') !== $equipment->condition->value || $this->boolean('is_active') !== $equipment->is_active);
    }
}
