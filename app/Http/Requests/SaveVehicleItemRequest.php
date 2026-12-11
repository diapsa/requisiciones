<?php

namespace App\Http\Requests;

use App\Enums\VehicleItemStatus;
use App\Models\VehicleItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

/**
 * Add or edit an article of a vehicle. The permission is checked by the route.
 */
class SaveVehicleItemRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $item = $this->route('item');
        $pieces = $item instanceof VehicleItem ? $item->pieces()->count() : 1;

        return [
            'name' => ['required', 'string', 'max:140', ...($item instanceof VehicleItem ? [$this->isNotAnotherArticle($item)] : [])],
            'quantity' => ['required', 'integer', "min:{$pieces}", 'max:'.max(20, $pieces)],
            'serial_number' => ['nullable', 'string', 'max:60'],
            'status' => ['required', Rule::enum(VehicleItemStatus::class)],
            'comments' => ['nullable', 'string', 'max:1000'],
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
            'name.required' => 'Escribe qué artículo es.',
            'name.max' => 'El artículo no puede tener más de 140 caracteres.',
            'name.unique' => 'El vehículo ya lleva un artículo con ese nombre.',
            'quantity.min' => $this->route('item') === null ? 'Escribe cuántas piezas son, de 1 a 20.' : 'Para quitar una pieza, dala de baja en la tabla.',
            'quantity.*' => 'Escribe cuántas piezas son, de 1 a 20.',
            'serial_number.max' => 'El número de serie no puede tener más de 60 caracteres.',
            'status.*' => 'Elige el estado del artículo.',
            'comments.max' => 'Los comentarios no pueden tener más de 1,000 caracteres.',
            'reason.required' => 'Explica por qué lo cambias.',
            'reason.max' => 'El motivo no puede tener más de 500 caracteres.',
        ];
    }

    /**
     * What is saved as it was written; how many pieces there are and the reason of the change go apart.
     *
     * @return array<string, mixed>
     */
    public function item(): array
    {
        return Arr::except($this->validated(), ['quantity', 'reason']);
    }

    /**
     * Why it changes, for its history.
     */
    public function reason(): ?string
    {
        return $this->filled('reason') ? $this->string('reason')->trim()->toString() : null;
    }

    /**
     * Renaming it must not mix its pieces with the ones of another article of the vehicle.
     */
    private function isNotAnotherArticle(VehicleItem $item): Unique
    {
        return Rule::unique(VehicleItem::class, 'name')
            ->where('vehicle_id', $item->vehicle_id)
            ->whereNot('name', $item->name)
            ->withoutTrashed();
    }

    /**
     * Whether a saved article changes its status.
     */
    private function needsReason(): bool
    {
        $item = $this->route('item');

        return $item instanceof VehicleItem && $this->input('status') !== $item->status->value;
    }
}
