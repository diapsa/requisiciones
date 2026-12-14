<?php

namespace App\Services\Requisitions;

use App\Enums\RequisitionScope;
use App\Models\Requisition;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * What the requisitions list is narrowed to besides the scope, the search and the status, read from the address. What
 * it does not understand is left out, and the requester, business unit and department only narrow everyone's list.
 */
final readonly class RequisitionListFilters
{
    public function __construct(
        public ?int $project = null,
        public ?bool $isDeductible = null,
        public ?string $from = null,
        public ?string $to = null,
        public ?int $requester = null,
        public ?int $businessUnit = null,
        public ?int $department = null,
    ) {}

    public static function fromRequest(Request $request, RequisitionScope $scope): self
    {
        $isEveryones = $scope === RequisitionScope::All;

        return new self(
            project: self::id($request, 'project'),
            isDeductible: match ($request->string('type')->toString()) {
                'deductible' => true,
                'nc' => false,
                default => null,
            },
            from: self::date($request, 'from'),
            to: self::date($request, 'to'),
            requester: $isEveryones ? self::id($request, 'requester') : null,
            businessUnit: $isEveryones ? self::id($request, 'business_unit') : null,
            department: $isEveryones ? self::id($request, 'department') : null,
        );
    }

    /**
     * Narrow the query. The dates keep every trip that falls in the range, even partly.
     *
     * @param  Builder<Requisition>  $query
     */
    public function apply(Builder $query): void
    {
        $query
            ->when($this->project, fn (Builder $query, int $id) => $query->where('project_id', $id))
            ->when($this->isDeductible !== null, fn (Builder $query) => $query->where('is_deductible', $this->isDeductible))
            ->when($this->from, fn (Builder $query, string $date) => $query->whereDate('ends_on', '>=', $date))
            ->when($this->to, fn (Builder $query, string $date) => $query->whereDate('starts_on', '<=', $date))
            ->when($this->requester, fn (Builder $query, int $id) => $query->where('requester_id', $id))
            ->when($this->businessUnit, fn (Builder $query, int $id) => $query->where('business_unit_id', $id))
            ->when($this->department, fn (Builder $query, int $id) => $query->where('department_id', $id));
    }

    /**
     * The filters as the address carries them.
     *
     * @return array{project: int|null, type: 'deductible'|'nc'|null, from: string|null, to: string|null, requester: int|null, business_unit: int|null, department: int|null}
     */
    public function toArray(): array
    {
        return [
            'project' => $this->project,
            'type' => match ($this->isDeductible) {
                true => 'deductible',
                false => 'nc',
                null => null,
            },
            'from' => $this->from,
            'to' => $this->to,
            'requester' => $this->requester,
            'business_unit' => $this->businessUnit,
            'department' => $this->department,
        ];
    }

    private static function id(Request $request, string $key): ?int
    {
        $value = $request->string($key)->toString();

        return ctype_digit($value) && (int) $value > 0 ? (int) $value : null;
    }

    /**
     * A "YYYY-MM-DD" date that exists; "2026-02-31" does not.
     */
    private static function date(Request $request, string $key): ?string
    {
        $value = $request->string($key)->toString();
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }
}
