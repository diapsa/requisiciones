import { Link, router } from '@inertiajs/react';
import { Search, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { index } from '@/routes/requisitions';
import type {
    RequisitionFilters as Filters,
    RequisitionScope,
    RequisitionScopeOption,
    RequisitionStatusOption,
} from '@/types';

const searchDelay = 300;

/**
 * The address of the list with the given filters, leaving out the empty ones.
 */
function listUrl(scope: RequisitionScope, { search, status }: Filters): string {
    return index.url({
        query: {
            scope,
            search: search.trim() || undefined,
            status: status ?? undefined,
        },
    });
}

/**
 * Search, scope and status of the requisitions list. Everything goes in the address, so going back from a
 * requisition keeps the list as it was.
 */
export function RequisitionFilters({
    scope,
    scopes,
    filters,
    statuses,
}: {
    scope: RequisitionScope;
    scopes: RequisitionScopeOption[];
    filters: Filters;
    statuses: RequisitionStatusOption[];
}) {
    const [search, setSearch] = useState(filters.search);
    const pendingSearch = useRef<ReturnType<typeof setTimeout>>(undefined);
    const total = statuses.reduce((sum, status) => sum + status.count, 0);
    const currentFilters = { ...filters, search };

    useEffect(() => () => clearTimeout(pendingSearch.current), []);

    function visit(text: string) {
        clearTimeout(pendingSearch.current);
        router.get(
            listUrl(scope, { ...filters, search: text }),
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
        <div className="grid gap-3">
            <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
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

            <nav
                aria-label="Filtrar por estado"
                className="-mx-4 flex [scrollbar-width:none] gap-2 overflow-x-auto px-4 py-1 md:mx-0 md:flex-wrap md:px-0"
            >
                <StatusChip
                    href={listUrl(scope, { ...currentFilters, status: null })}
                    label="Cualquier estado"
                    count={total}
                    isSelected={filters.status === null}
                />
                {statuses
                    .filter(
                        (status) =>
                            status.count > 0 || status.value === filters.status,
                    )
                    .map((status) => (
                        <StatusChip
                            key={status.value}
                            href={listUrl(scope, {
                                ...currentFilters,
                                status: status.value,
                            })}
                            label={status.label}
                            count={status.count}
                            isSelected={status.value === filters.status}
                        />
                    ))}
            </nav>
        </div>
    );
}

function StatusChip({
    href,
    label,
    count,
    isSelected,
}: {
    href: string;
    label: string;
    count: number;
    isSelected: boolean;
}) {
    return (
        <Link
            href={href}
            preserveScroll
            preserveState
            aria-current={isSelected ? 'true' : undefined}
            className={cn(
                'inline-flex h-9 shrink-0 items-center gap-2 rounded-full border bg-card px-3.5 text-sm whitespace-nowrap text-muted-foreground transition-colors outline-none hover:border-foreground/30 hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring',
                isSelected &&
                    'border-foreground/60 bg-accent font-medium text-foreground hover:border-foreground/60',
            )}
        >
            {label}
            <span className="text-xs tabular-nums opacity-80">{count}</span>
        </Link>
    );
}
