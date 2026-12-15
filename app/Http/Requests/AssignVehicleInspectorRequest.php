<?php

namespace App\Http\Requests;

use App\Models\Requisition;
use App\Models\User;
use App\Models\VehicleInspection;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * The requester names who checks a vehicle of the trip, or changes that person while the checklist is pending.
 */
class AssignVehicleInspectorRequest extends FormRequest
{
    /**
     * See VehicleInspectionPolicy::create and ::reassign.
     */
    public function authorize(): bool
    {
        $inspection = $this->inspection();

        return $inspection === null
            ? $this->user()?->can('create', [VehicleInspection::class, $this->requisition()]) ?? false
            : $this->user()?->can('reassign', $inspection) ?? false;
    }

    /**
     * Any user who already activated their account and is not deactivated can be responsible, the requester included.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'inspector_id' => ['required', 'integer', Rule::exists('users', 'id')->whereNotNull('email_verified_at')->whereNull('deactivated_at')],
        ];

        if ($this->inspection() === null) {
            $rules['vehicle_id'] = ['required', 'integer'];
        }

        return $rules;
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'inspector_id.required' => 'Elige quién va a revisar el vehículo.',
            'inspector_id.*' => 'Elige a un usuario activo de la lista.',
            'vehicle_id.required' => 'Elige el vehículo que se va a revisar.',
            'vehicle_id.integer' => 'Elige un vehículo de la requisición.',
        ];
    }

    /**
     * A new assignment is for a vehicle the trip uses, and there is one inspection per vehicle.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->inspection() !== null || $validator->errors()->has('vehicle_id')) {
                    return;
                }

                $requisition = $this->requisition();
                $vehicleId = $this->integer('vehicle_id');

                if (! $requisition->inspectableVehicles()->contains('id', $vehicleId)) {
                    $validator->errors()->add('vehicle_id', 'Ese vehículo no va en el viaje.');
                } elseif ($requisition->vehicleInspections()->where('vehicle_id', $vehicleId)->exists()) {
                    $validator->errors()->add('vehicle_id', 'Ese vehículo ya tiene responsable de revisión.');
                }
            },
        ];
    }

    public function inspector(): User
    {
        return User::query()->findOrFail($this->integer('inspector_id'));
    }

    /**
     * The vehicle of a new assignment; an existing inspection keeps its vehicle.
     */
    public function vehicleId(): int
    {
        return $this->integer('vehicle_id');
    }

    /**
     * The requisition bound to the {requisition} route parameter.
     */
    private function requisition(): Requisition
    {
        /** @var Requisition */
        return $this->route('requisition');
    }

    /**
     * The inspection bound to the {vehicleInspection} route parameter, when the person is being changed.
     */
    private function inspection(): ?VehicleInspection
    {
        $inspection = $this->route('vehicleInspection');

        return $inspection instanceof VehicleInspection ? $inspection : null;
    }
}
