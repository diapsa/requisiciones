<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRequisitionRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'business_unit_id' => ['required', 'integer', Rule::exists('business_units', 'id')],
            'project_id' => ['required', 'integer', Rule::exists('projects', 'id')],
            'department_id' => ['required', 'integer', Rule::exists('departments', 'id')],
            'bank_account_id' => [
                'required',
                'integer',
                Rule::exists('bank_accounts', 'id')->where(fn (Builder $query) => $query
                    ->where('user_id', $this->requesterId())
                    ->where('is_active', true)),
            ],
            'is_deductible' => ['required', 'boolean'],
            'vehicle_id' => ['nullable', 'integer', Rule::exists('vehicles', 'id')->where('is_active', true)],
            'service_description' => ['required', 'string', 'max:2000'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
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
            'business_unit_id.required' => 'Elige la unidad de negocio.',
            'business_unit_id.integer' => 'Elige una unidad de negocio de la lista.',
            'business_unit_id.exists' => 'Elige una unidad de negocio de la lista.',
            'project_id.required' => 'Elige el proyecto.',
            'project_id.integer' => 'Elige un proyecto de la lista.',
            'project_id.exists' => 'Elige un proyecto de la lista.',
            'department_id.required' => 'Elige el área.',
            'department_id.integer' => 'Elige un área de la lista.',
            'department_id.exists' => 'Elige un área de la lista.',
            'bank_account_id.required' => 'Elige la cuenta donde se hará el depósito.',
            'bank_account_id.integer' => 'Elige una de las cuentas activas del solicitante.',
            'bank_account_id.exists' => 'Elige una de las cuentas activas del solicitante.',
            'is_deductible.*' => 'Elige si la requisición es comprobable.',
            'vehicle_id.*' => 'Elige un vehículo activo de la lista.',
            'service_description.required' => 'Describe el servicio.',
            'service_description.max' => 'La descripción no puede tener más de 2000 caracteres.',
            'starts_on.required' => 'Escribe la fecha de inicio.',
            'starts_on.date_format' => 'Escribe una fecha de inicio válida.',
            'ends_on.required' => 'Escribe la fecha de fin.',
            'ends_on.date_format' => 'Escribe una fecha de fin válida.',
            'ends_on.after_or_equal' => 'La fecha de fin no puede ser anterior a la de inicio.',
        ];
    }

    /**
     * The validated trip data with the types the requisition actions expect. An NC requisition takes no vehicle
     * (docs/reglas-de-negocio.md#requisiciones-nc), so whatever came is dropped.
     *
     * @return array{department_id: int, business_unit_id: int, project_id: int, bank_account_id: int, vehicle_id: int|null, is_deductible: bool, service_description: string, starts_on: string, ends_on: string}
     */
    public function requisitionAttributes(): array
    {
        $isDeductible = $this->boolean('is_deductible');

        return [
            'department_id' => $this->integer('department_id'),
            'business_unit_id' => $this->integer('business_unit_id'),
            'project_id' => $this->integer('project_id'),
            'bank_account_id' => $this->integer('bank_account_id'),
            'vehicle_id' => $isDeductible && $this->filled('vehicle_id') ? $this->integer('vehicle_id') : null,
            'is_deductible' => $isDeductible,
            'service_description' => $this->string('service_description')->trim()->toString(),
            'starts_on' => $this->string('starts_on')->toString(),
            'ends_on' => $this->string('ends_on')->toString(),
        ];
    }

    /**
     * Whose bank accounts can receive the deposit: the person creating the requisition.
     */
    protected function requesterId(): ?int
    {
        return $this->user()?->id;
    }
}
