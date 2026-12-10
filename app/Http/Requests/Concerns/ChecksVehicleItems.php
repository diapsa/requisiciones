<?php

namespace App\Http\Requests\Concerns;

use App\Enums\EquipmentCondition;
use App\Models\VehicleItemCheck;
use Illuminate\Validation\Rule;

/**
 * The part of a form that asks how each article of the vehicle is. What is newly broken or lost has to be explained.
 */
trait ChecksVehicleItems
{
    /**
     * @param  iterable<VehicleItemCheck>  $checks
     * @return array<string, array<mixed>>
     */
    protected function articleRules(iterable $checks): array
    {
        $rules = [];

        foreach ($checks as $check) {
            $key = "articles.{$check->vehicle_item_id}";
            $found = EquipmentCondition::tryFrom($this->string("{$key}.condition")->toString());

            $rules["{$key}.condition"] = ['required', Rule::enum(EquipmentCondition::class)];
            $rules["{$key}.comment"] = [Rule::requiredIf($found?->needsExplanation($check->knownCondition()) === true), 'nullable', 'string', 'max:500'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    protected function articleMessages(): array
    {
        return [
            'articles.*.condition.*' => 'Elige cómo está este artículo.',
            'articles.*.comment.required' => 'Explica qué pasó con este artículo.',
            'articles.*.comment.max' => 'El comentario no puede tener más de 500 caracteres.',
        ];
    }

    /**
     * How each article is, by the id of the vehicle item.
     *
     * @return array<int, array{condition: EquipmentCondition, comment: string|null}>
     */
    public function articles(): array
    {
        /** @var array<int, array{condition: string, comment?: string|null}> $articles */
        $articles = $this->validated('articles') ?? [];

        return array_map(fn (array $article): array => [
            'condition' => EquipmentCondition::from($article['condition']),
            'comment' => $article['comment'] ?? null,
        ], $articles);
    }
}
