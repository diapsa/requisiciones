import { SlidersHorizontal, X } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { formatDate } from '@/lib/catalogs';
import type {
    RequisitionFilterOptions,
    RequisitionFilters as Filters,
} from '@/types';

/** The filters that live in the panel, apart from the search and the status. */
export type ExtraFilters = Omit<Filters, 'search' | 'status'>;

export const noExtraFilters: ExtraFilters = {
    project: null,
    type: null,
    from: null,
    to: null,
    requester: null,
    business_unit: null,
    department: null,
};

/** Value of a menu for "any"; a menu cannot hold an empty value. */
const any = 'any';

const types = [
    { value: 'deductible', label: 'Solo comprobables' },
    { value: 'nc', label: 'Solo NC' },
] as const;

/**
 * One label per active filter, the dates together, with what removes it.
 */
function activeFilters(
    filters: ExtraFilters,
    options: RequisitionFilterOptions,
): { key: string; label: string; clear: Partial<ExtraFilters> }[] {
    const project = options.projects.find(({ id }) => id === filters.project);
    const requester = options.requesters.find(
        ({ id }) => id === filters.requester,
    );
    const businessUnit = options.businessUnits.find(
        ({ id }) => id === filters.business_unit,
    );
    const department = options.departments.find(
        ({ id }) => id === filters.department,
    );
    const dates =
        filters.from && filters.to
            ? `Del ${formatDate(filters.from)} al ${formatDate(filters.to)}`
            : filters.from
              ? `Desde el ${formatDate(filters.from)}`
              : filters.to
                ? `Hasta el ${formatDate(filters.to)}`
                : null;

    return [
        filters.project !== null && {
            key: 'project',
            label: `Proyecto: ${project?.code ?? 'otro'}`,
            clear: { project: null },
        },
        dates !== null && {
            key: 'dates',
            label: dates,
            clear: { from: null, to: null },
        },
        filters.type !== null && {
            key: 'type',
            label:
                types.find(({ value }) => value === filters.type)?.label ?? '',
            clear: { type: null },
        },
        filters.requester !== null && {
            key: 'requester',
            label: `Solicitante: ${requester?.name ?? 'otro'}`,
            clear: { requester: null },
        },
        filters.business_unit !== null && {
            key: 'business_unit',
            label: `Unidad: ${businessUnit?.code ?? 'otra'}`,
            clear: { business_unit: null },
        },
        filters.department !== null && {
            key: 'department',
            label: `Área: ${department?.name ?? 'otra'}`,
            clear: { department: null },
        },
    ].filter((filter) => filter !== false);
}

/**
 * "Más filtros": a side panel with the project, the trip dates, deductible or NC and, for everyone's list, the
 * requester, the business unit and the department. They apply together when the panel says so, and each active one
 * shows below the bar with what removes it.
 */
export function RequisitionMoreFilters({
    filters,
    options,
    onApply,
}: {
    filters: ExtraFilters;
    options: RequisitionFilterOptions;
    onApply: (filters: ExtraFilters) => void;
}) {
    const [isOpen, setIsOpen] = useState(false);
    const [draft, setDraft] = useState(filters);
    const active = activeFilters(filters, options);

    function open() {
        setDraft(filters);
        setIsOpen(true);
    }

    function apply(next: ExtraFilters) {
        setIsOpen(false);
        onApply(next);
    }

    function change(next: Partial<ExtraFilters>) {
        setDraft((current) => ({ ...current, ...next }));
    }

    return (
        <>
            <Button
                type="button"
                variant="outline"
                onClick={open}
                aria-haspopup="dialog"
                className="h-10 bg-card dark:bg-card"
            >
                <SlidersHorizontal />
                Más filtros
                {active.length > 0 && (
                    <Badge className="ms-1 h-5 min-w-5 rounded-full px-1.5 tabular-nums">
                        <span className="sr-only">activos: </span>
                        {active.length}
                    </Badge>
                )}
            </Button>

            {active.length > 0 && (
                <ul
                    aria-label="Filtros activos"
                    className="flex basis-full flex-wrap items-center gap-2"
                >
                    {active.map((filter) => (
                        <li key={filter.key}>
                            <button
                                type="button"
                                onClick={() =>
                                    onApply({ ...filters, ...filter.clear })
                                }
                                className="inline-flex items-center gap-1.5 rounded-full border bg-card py-1 ps-3 pe-2 text-sm transition-colors outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring"
                            >
                                {filter.label}
                                <X
                                    aria-hidden="true"
                                    className="size-3.5 text-muted-foreground"
                                />
                                <span className="sr-only">(quitar)</span>
                            </button>
                        </li>
                    ))}
                    <li>
                        <button
                            type="button"
                            onClick={() => onApply(noExtraFilters)}
                            className="rounded-sm px-1 text-sm text-muted-foreground underline-offset-4 outline-none hover:text-foreground hover:underline focus-visible:ring-2 focus-visible:ring-ring"
                        >
                            Quitar filtros
                        </button>
                    </li>
                </ul>
            )}

            <Sheet open={isOpen} onOpenChange={setIsOpen}>
                <SheetContent className="w-full gap-0 sm:max-w-md">
                    <SheetHeader className="border-b px-6 py-5">
                        <SheetTitle>Más filtros</SheetTitle>
                        <SheetDescription>
                            Se combinan con la búsqueda y el estado.
                        </SheetDescription>
                    </SheetHeader>

                    <form
                        id="requisition-more-filters"
                        className="scrollbar-subtle grid flex-1 content-start gap-5 overflow-y-auto px-6 py-5"
                        onSubmit={(event) => {
                            event.preventDefault();
                            apply(draft);
                        }}
                    >
                        <ChoiceFilter
                            id="filter-project"
                            label="Proyecto"
                            anyLabel="Cualquier proyecto"
                            value={draft.project}
                            options={options.projects.map((project) => ({
                                value: project.id,
                                label: `${project.code} · ${project.name}`,
                            }))}
                            onChange={(project) => change({ project })}
                        />

                        <fieldset className="grid gap-2">
                            <legend className="mb-2 text-sm font-medium">
                                Fechas del viaje
                            </legend>
                            <div className="grid grid-cols-2 gap-3">
                                <div className="grid gap-1.5">
                                    <Label
                                        htmlFor="filter-from"
                                        className="text-xs text-muted-foreground"
                                    >
                                        Del
                                    </Label>
                                    <Input
                                        id="filter-from"
                                        type="date"
                                        value={draft.from ?? ''}
                                        max={draft.to ?? undefined}
                                        onChange={(event) =>
                                            change({
                                                from:
                                                    event.target.value || null,
                                            })
                                        }
                                    />
                                </div>
                                <div className="grid gap-1.5">
                                    <Label
                                        htmlFor="filter-to"
                                        className="text-xs text-muted-foreground"
                                    >
                                        Al
                                    </Label>
                                    <Input
                                        id="filter-to"
                                        type="date"
                                        value={draft.to ?? ''}
                                        min={draft.from ?? undefined}
                                        onChange={(event) =>
                                            change({
                                                to: event.target.value || null,
                                            })
                                        }
                                    />
                                </div>
                            </div>
                            <p className="text-xs text-muted-foreground">
                                Entran los viajes que caen en esas fechas,
                                aunque sea en parte.
                            </p>
                        </fieldset>

                        <div className="grid gap-2">
                            <Label htmlFor="filter-type">
                                Comprobables o NC
                            </Label>
                            <Select
                                value={draft.type ?? any}
                                onValueChange={(value) =>
                                    change({
                                        type:
                                            types.find(
                                                (type) => type.value === value,
                                            )?.value ?? null,
                                    })
                                }
                            >
                                <SelectTrigger
                                    id="filter-type"
                                    className="w-full"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value={any}>
                                        Comprobables y NC
                                    </SelectItem>
                                    {types.map((type) => (
                                        <SelectItem
                                            key={type.value}
                                            value={type.value}
                                        >
                                            {type.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        {options.requesters.length > 0 && (
                            <ChoiceFilter
                                id="filter-requester"
                                label="Solicitante"
                                anyLabel="Cualquier solicitante"
                                value={draft.requester}
                                options={options.requesters.map((user) => ({
                                    value: user.id,
                                    label: user.name,
                                }))}
                                onChange={(requester) => change({ requester })}
                            />
                        )}

                        {options.businessUnits.length > 0 && (
                            <ChoiceFilter
                                id="filter-business-unit"
                                label="Unidad de negocio"
                                anyLabel="Cualquier unidad"
                                value={draft.business_unit}
                                options={options.businessUnits.map((unit) => ({
                                    value: unit.id,
                                    label: `${unit.code} · ${unit.name}`,
                                }))}
                                onChange={(business_unit) =>
                                    change({ business_unit })
                                }
                            />
                        )}

                        {options.departments.length > 0 && (
                            <ChoiceFilter
                                id="filter-department"
                                label="Área"
                                anyLabel="Cualquier área"
                                value={draft.department}
                                options={options.departments.map(
                                    (department) => ({
                                        value: department.id,
                                        label: department.name,
                                    }),
                                )}
                                onChange={(department) =>
                                    change({ department })
                                }
                            />
                        )}
                    </form>

                    <SheetFooter className="flex-row justify-end border-t px-6 py-4">
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={() => apply(noExtraFilters)}
                        >
                            Quitar filtros
                        </Button>
                        <Button type="submit" form="requisition-more-filters">
                            Ver resultados
                        </Button>
                    </SheetFooter>
                </SheetContent>
            </Sheet>
        </>
    );
}

/**
 * A menu of the panel that can also say "any".
 */
function ChoiceFilter({
    id,
    label,
    anyLabel,
    value,
    options,
    onChange,
}: {
    id: string;
    label: string;
    anyLabel: string;
    value: number | null;
    options: { value: number; label: string }[];
    onChange: (value: number | null) => void;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>{label}</Label>
            <Select
                value={value === null ? any : String(value)}
                onValueChange={(choice) =>
                    onChange(choice === any ? null : Number(choice))
                }
            >
                <SelectTrigger id={id} className="w-full">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value={any}>{anyLabel}</SelectItem>
                    {options.map((option) => (
                        <SelectItem
                            key={option.value}
                            value={String(option.value)}
                        >
                            {option.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </div>
    );
}
