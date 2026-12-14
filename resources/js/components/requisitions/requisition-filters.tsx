import { Link, router } from '@inertiajs/react';
import { Search, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import {
    RequisitionMoreFilters,
    type ExtraFilters,
} from '@/components/requisitions/requisition-more-filters';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { cn } from '@/lib/utils';
import { index } from '@/routes/requisitions';
import type {
    RequisitionFilterOptions,
    RequisitionFilters as Filters,
    RequisitionScope,
    RequisitionScopeOption,
    RequisitionStatusOption,
} from '@/types';

const searchDelay = 300;

/** Value of the status menu for every status; the menu cannot hold an empty value. */
const anyStatus = 'any';

/**
 * The address of the list with the given filters, leaving out the empty ones.
 */
function listUrl(scope: RequisitionScope, filters: Filters): string {
    return index.url({
        query: {
            scope,
            search: filters.search.trim() || undefined,
            status: filters.status ?? undefined,
            project: filters.project ?? undefined,
            type: filters.type ?? undefined,
            from: filters.from ?? undefined,
            to: filters.to ?? undefined,
            requester: filters.requester ?? undefined,
            business_unit: filters.business_unit ?? undefined,
            department: filters.department ?? undefined,
        },
    });
}

/**
 * Search, status, the rest of the filters and scope of the requisitions list, in one row. Everything goes in the
 * address, so going back from a requisition keeps the list as it was. The status is a menu that shows how many
 * requisitions each one has with the other filters.
 */
export function RequisitionFilters({
    scope,
    scopes,
    filters,
    filterOptions,
    statuses,
}: {
    scope: RequisitionScope;
    scopes: RequisitionScopeOption[];
    filters: Filters;
    filterOptions: RequisitionFilterOptions;
    statuses: RequisitionStatusOption[];
}) {
    const [search, setSearch] = useState(filters.search);
    const pendingSearch = useRef<ReturnType<typeof setTimeout>>(undefined);
    const total = statuses.reduce((sum, status) => sum + status.count, 0);
    const currentFilters = { ...filters, search };
    const selectedStatus = statuses.find(
        (status) => status.value === filters.status,
    );
    const statusOptions = statuses.filter(
        (status) => status.count > 0 || status.value === filters.status,
    );

    useEffect(() => () => clearTimeout(pendingSearch.current), []);

    function visit(text: string) {
        clearTimeout(pendingSearch.current);
        router.get(
            listUrl(scope, { ...filters, search: text }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    function changeStatus(value: string) {
        const status =
            statuses.find((option) => option.value === value)?.value ?? null;

        router.get(
            listUrl(scope, { ...currentFilters, status }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    function applyExtraFilters(extra: ExtraFilters) {
        router.get(
            listUrl(scope, { ...currentFilters, ...extra }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    function changeSearch(text: string) {
        setSearch(text);
        clearTimeout(pendingSearch.current);
        pendingSearch.current = setTimeout(() => visit(text), searchDelay);
    }

    return (
        <div className="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
            <form
                role="search"
                className="relative flex-1 sm:max-w-md"
                onSubmit={(event) => {
                    event.preventDefault();
                    visit(search);
                }}
            >
                <Search
                    aria-hidden="true"
                    className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    type="text"
                    inputMode="search"
                    enterKeyHint="search"
                    autoComplete="off"
                    aria-label="Buscar requisiciones"
                    placeholder={
                        scope === 'own'
                            ? 'Folio, servicio o proyecto…'
                            : 'Folio, solicitante, servicio o proyecto…'
                    }
                    maxLength={100}
                    value={search}
                    onChange={(event) => changeSearch(event.target.value)}
                    className="h-10 bg-card px-9"
                />
                {search !== '' && (
                    <button
                        type="button"
                        aria-label="Borrar la búsqueda"
                        onClick={() => {
                            setSearch('');
                            visit('');
                        }}
                        className="absolute inset-y-0 right-0 flex w-10 items-center justify-center rounded-r-md text-muted-foreground outline-none hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring"
                    >
                        <X className="size-4" />
                    </button>
                )}
            </form>

            <Select
                value={filters.status ?? anyStatus}
                onValueChange={changeStatus}
            >
                <SelectTrigger
                    aria-label="Filtrar por estado"
                    className="h-10 w-full bg-card sm:w-56 dark:bg-card"
                >
                    <SelectValue>
                        {selectedStatus?.label ?? 'Cualquier estado'}
                    </SelectValue>
                </SelectTrigger>
                <SelectContent>
                    <SelectItem
                        value={anyStatus}
                        className="*:[span]:last:flex-1"
                    >
                        <StatusOption label="Cualquier estado" count={total} />
                    </SelectItem>
                    {statusOptions.map((status) => (
                        <SelectItem
                            key={status.value}
                            value={status.value}
                            className="*:[span]:last:flex-1"
                        >
                            <StatusOption
                                label={status.label}
                                count={status.count}
                            />
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>

            <RequisitionMoreFilters
                filters={{
                    project: filters.project,
                    type: filters.type,
                    from: filters.from,
                    to: filters.to,
                    requester: filters.requester,
                    business_unit: filters.business_unit,
                    department: filters.department,
                }}
                options={filterOptions}
                onApply={applyExtraFilters}
            />

            {scopes.length > 1 && (
                <nav
                    aria-label="Qué requisiciones ver"
                    className="grid auto-cols-fr grid-flow-col rounded-lg border bg-muted/60 p-1"
                >
                    {scopes.map((option) => (
                        <Link
                            key={option.value}
                            href={listUrl(option.value, currentFilters)}
                            preserveScroll
                            preserveState
                            aria-current={
                                option.value === scope ? 'page' : undefined
                            }
                            className={cn(
                                'rounded-md px-4 py-1.5 text-center text-sm font-medium text-muted-foreground transition-colors outline-none hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring',
                                option.value === scope &&
                                    'bg-card text-foreground shadow-xs dark:bg-accent',
                            )}
                        >
                            {option.label}
                        </Link>
                    ))}
                </nav>
            )}
        </div>
    );
}

function StatusOption({ label, count }: { label: string; count: number }) {
    return (
        <span className="flex w-full items-center justify-between gap-6">
            {label}
            <span className="text-xs text-muted-foreground tabular-nums">
                {count}
            </span>
        </span>
    );
}
