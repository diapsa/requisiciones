<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The period of a report, by the date the requisitions were requested. Without dates it is the current month.
 */
class ReportPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'from' => 'fecha inicial',
            'to' => 'fecha final',
        ];
    }

    /**
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    public function period(): array
    {
        $from = $this->filled('from') ? CarbonImmutable::parse($this->string('from')->toString()) : today()->startOfMonth()->toImmutable();
        $to = $this->filled('to') ? CarbonImmutable::parse($this->string('to')->toString()) : $from->endOfMonth();

        return [$from->startOfDay(), $to->startOfDay()];
    }
}
