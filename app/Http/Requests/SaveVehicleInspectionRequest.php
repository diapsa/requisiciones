<?php

namespace App\Http\Requests;

use App\Enums\InspectionResult;
use App\Enums\VehicleCheckPoint;
use App\Models\VehicleInspection;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/**
 * The person responsible fills in the vehicle checklist, or checks the vehicle again. Every point is sent each time.
 */
class SaveVehicleInspectionRequest extends FormRequest
{
    /**
     * Largest photo accepted, in kilobytes (10 MB, enough for a photo taken with a phone).
     */
    public const int MaxPhotoKilobytes = 10240;

    /**
     * See VehicleInspectionPolicy::update: the person responsible, while the requisition is open.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->inspection()) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array:'.implode(',', array_column(VehicleCheckPoint::cases(), 'value'))],
        ];

        foreach (VehicleCheckPoint::cases() as $point) {
            $key = "items.{$point->value}";

            $rules["{$key}.result"] = ['required', Rule::enum(InspectionResult::class)];
            $rules["{$key}.comment"] = ['nullable', "required_if:{$key}.result,".InspectionResult::NeedsAttention->value, 'string', 'max:500'];
            $rules["{$key}.photo"] = ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MaxPhotoKilobytes];
            $rules["{$key}.remove_photo"] = ['nullable', 'boolean'];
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
            'notes.max' => 'Las observaciones no pueden tener más de 1,000 caracteres.',
            'items.required' => 'Marca cómo encontraste cada punto.',
            'items.array' => 'Marca cómo encontraste cada punto.',
            'items.*.result.required' => 'Marca cómo encontraste este punto.',
            'items.*.result.*' => 'Elige Bien, Requiere atención o No aplica.',
            'items.*.comment.required_if' => 'Explica qué requiere atención.',
            'items.*.comment.max' => 'El comentario no puede tener más de 500 caracteres.',
            'items.*.photo.file' => 'No se pudo subir la foto. Intenta de nuevo.',
            'items.*.photo.uploaded' => 'No se pudo subir la foto. Intenta de nuevo.',
            'items.*.photo.mimes' => 'La foto debe ser JPG, PNG o WEBP.',
            'items.*.photo.max' => 'La foto no puede pesar más de 10 MB.',
        ];
    }

    public function notes(): ?string
    {
        return $this->filled('notes') ? $this->string('notes')->trim()->toString() : null;
    }

    /**
     * Every point as it is saved, in checklist order. The comment is trimmed and an empty one is kept as null.
     *
     * @return array<string, array{result: InspectionResult, comment: string|null, photo: UploadedFile|null, remove_photo: bool}>
     */
    public function points(): array
    {
        $points = [];

        foreach (VehicleCheckPoint::cases() as $point) {
            $key = "items.{$point->value}";
            $comment = trim($this->string("{$key}.comment")->toString());
            $photo = $this->file("{$key}.photo");

            $points[$point->value] = [
                'result' => $this->enum("{$key}.result", InspectionResult::class) ?? InspectionResult::Ok,
                'comment' => $comment === '' ? null : $comment,
                'photo' => $photo instanceof UploadedFile ? $photo : null,
                'remove_photo' => $this->boolean("{$key}.remove_photo"),
            ];
        }

        return $points;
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
