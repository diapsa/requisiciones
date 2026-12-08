<?php

namespace App\Http\Requests;

use App\Enums\FuelLevel;
use App\Models\VehicleInspection;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * How the vehicle comes back from the trip: the odometer, the fuel and any damage.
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
            'arrival_fuel_level' => ['required', Rule::enum(FuelLevel::class)],
            'has_damage' => ['required', 'boolean'],
            'arrival_damage' => ['nullable', 'required_if_accepted:has_damage', 'string', 'max:500'],
            'arrival_photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.SaveVehicleInspectionRequest::MaxPhotoKilobytes],
            'remove_arrival_photo' => ['nullable', 'boolean'],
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
            'arrival_fuel_level.required' => 'Marca el nivel de combustible con el que llegó.',
            'arrival_fuel_level.*' => 'Elige un nivel de combustible de la lista.',
            'has_damage.*' => 'Marca si el vehículo regresó con algún daño.',
            'arrival_damage.required_if_accepted' => 'Describe el daño.',
            'arrival_damage.max' => 'La descripción no puede tener más de 500 caracteres.',
            'arrival_photo.file' => 'No se pudo subir la foto. Intenta de nuevo.',
            'arrival_photo.uploaded' => 'No se pudo subir la foto. Intenta de nuevo.',
            'arrival_photo.mimes' => 'La foto debe ser JPG, PNG o WEBP.',
            'arrival_photo.max' => 'La foto no puede pesar más de 10 MB.',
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

    public function photo(): ?UploadedFile
    {
        $photo = $this->file('arrival_photo');

        return $this->boolean('has_damage') && $photo instanceof UploadedFile ? $photo : null;
    }

    /**
     * The saved photo goes away when the user removes it, or when there is no damage to show.
     */
    public function removesPhoto(): bool
    {
        return ! $this->boolean('has_damage') || $this->boolean('remove_arrival_photo');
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
