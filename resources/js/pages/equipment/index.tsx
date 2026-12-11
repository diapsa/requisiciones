import { Head, Link } from '@inertiajs/react';
import {
    ChevronRight,
    PackageCheck,
    PackageOpen,
    Plus,
    Search,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import { EquipmentIcon } from '@/components/equipment/equipment-icon';
import { EmptyState } from '@/components/empty-state';
import { ConditionBadge } from '@/components/equipment/condition-badge';
import { EquipmentFormDialog } from '@/components/equipment/equipment-form-dialog';
import { BookingNotes } from '@/components/booking-notes';
import { EquipmentStatusBadge } from '@/components/equipment/equipment-status-badge';
import { EquipmentTabs } from '@/components/equipment/equipment-tabs';
import { PageHeader } from '@/components/page-header';
import { SectionHeading } from '@/components/section-heading';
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
import { formatDateRange } from '@/lib/catalogs';
import { ALL, countLabel, normalizeForSearch } from '@/lib/users';
import { index, show } from '@/routes/equipment';
import { show as showRequisition } from '@/routes/requisitions';
import type {
    EquipmentFormOptions,
    EquipmentListItem,
    EquipmentMovement,
    EquipmentOption,
} from '@/types';

type Filters = { search: string; city: string; status: string };

/**
 * Whether the equipment matches every filter. The search ignores case and accents.
 */
function matchesFilters(
    equipment: EquipmentListItem,
    filters: Filters,
): boolean {
    if (
        filters.city !== ALL &&
        String(equipment.business_unit_id) !== filters.city
    ) {
        return false;
    }

    if (filters.status !== ALL && equipment.status !== filters.status) {
        return false;
    }

    return normalizeForSearch(
        [
            equipment.name,
            equipment.description,
            equipment.serial_number,
            equipment.brand,
            equipment.model,
            equipment.holder,
        ].join(' '),
    ).includes(normalizeForSearch(filters.search.trim()));
}

/**
 * The equipment catalog, with what has to be handed out or received on top.
 */
export default function EquipmentIndex({
    equipment,
    toHandOut,
    toReceive,
    statuses,
    formOptions,
}: {
    equipment: EquipmentListItem[];
    toHandOut: EquipmentMovement[];
    toReceive: EquipmentMovement[];
    statuses: EquipmentOption[];
    formOptions: EquipmentFormOptions;
}) {
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [filters, setFilters] = useState<Filters>({
        search: '',
        city: ALL,
        status: ALL,
    });
    const visible = equipment.filter((item) => matchesFilters(item, filters));

    return (
        <>
            <Head title="Equipos" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Equipos"
                    description="Los equipos de trabajo, lo que incluye cada uno y quién lo tiene."
                >
                    <Button type="button" onClick={() => setIsFormOpen(true)}>
                        <Plus />
                        Nuevo equipo
                    </Button>
                </PageHeader>
                <EquipmentTabs />

                {(toHandOut.length > 0 || toReceive.length > 0) && (
                    <div className="grid items-start gap-6 lg:grid-cols-2">
                        <MovementList
                            id="to-hand-out"
                            title="Por entregar"
                            icon={PackageOpen}
                            movements={toHandOut}
                        />
                        <MovementList
                            id="to-receive"
                            title="En campo"
                            icon={PackageCheck}
                            movements={toReceive}
                        />
                    </div>
                )}

                {equipment.length === 0 ? (
                    <EmptyState
                        icon={EquipmentIcon}
                        title="Todavía no hay equipos"
                        description="Registra cada equipo y después agrega los artículos que incluye."
                    />
                ) : (
                    <section
                        aria-labelledby="equipment-list-title"
                        className="min-w-0 rounded-xl border bg-card"
                    >
                        <div className="grid gap-4 border-b p-4">
                            <div className="flex flex-wrap items-baseline justify-between gap-2">
                                <h2
                                    id="equipment-list-title"
                                    className="font-semibold"
                                >
                                    Lista de equipos
                                </h2>
                                <p
                                    aria-live="polite"
                                    className="text-sm text-muted-foreground"
                                >
                                    Mostrando {visible.length} de{' '}
                                    {countLabel(
                                        equipment.length,
                                        'equipo',
                                        'equipos',
                                    )}
                                </p>
                            </div>
                            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,2fr)_repeat(2,minmax(0,1fr))]">
                                <div className="grid gap-1.5 sm:col-span-2 lg:col-span-1">
                                    <Label
                                        htmlFor="equipment-search"
                                        className="text-xs text-muted-foreground"
                                    >
                                        Buscar
                                    </Label>
                                    <div className="relative">
                                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                        <Input
                                            id="equipment-search"
                                            type="search"
                                            value={filters.search}
                                            onChange={(event) =>
                                                setFilters({
                                                    ...filters,
                                                    search: event.target.value,
                                                })
                                            }
                                            placeholder="Nombre, serie, marca o quién lo tiene"
                                            autoComplete="off"
                                            className="pl-9"
                                        />
                                    </div>
                                </div>
                                <FilterSelect
                                    id="equipment-city"
                                    label="Ciudad"
                                    allLabel="Todas"
                                    options={formOptions.businessUnits.map(
                                        ({ id, name }) => ({
                                            value: String(id),
                                            label: name,
                                        }),
                                    )}
                                    value={filters.city}
                                    onChange={(city) =>
                                        setFilters({ ...filters, city })
                                    }
                                />
                                <FilterSelect
                                    id="equipment-status"
                                    label="Disponibilidad"
                                    allLabel="Todas"
                                    options={statuses}
                                    value={filters.status}
                                    onChange={(status) =>
                                        setFilters({ ...filters, status })
                                    }
                                />
                            </div>
                        </div>

                        {visible.length === 0 ? (
                            <p className="p-8 text-center text-sm text-muted-foreground">
                                Ningún equipo coincide con la búsqueda.
                            </p>
                        ) : (
                            <ul className="divide-y">
                                {visible.map((item) => (
                                    <EquipmentRow key={item.id} item={item} />
                                ))}
                            </ul>
                        )}
                    </section>
                )}
            </div>

            <EquipmentFormDialog
                open={isFormOpen}
                onOpenChange={setIsFormOpen}
                options={formOptions}
            />
        </>
    );
}

function EquipmentRow({ item }: { item: EquipmentListItem }) {
    return (
        <li>
            <Link
                href={show(item.id)}
                className="flex items-center gap-4 px-4 py-3 text-sm transition-colors outline-none hover:bg-muted/50 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset"
            >
                <div className="grid min-w-0 flex-1 gap-x-4 gap-y-1 md:grid-cols-[minmax(0,2fr)_minmax(0,1.5fr)_minmax(0,1.5fr)] md:items-center">
                    <span className="grid min-w-0 gap-0.5">
                        <span className="font-medium wrap-anywhere">
                            {item.name}
                        </span>
                        <span className="wrap-anywhere text-muted-foreground">
                            {item.description}
                        </span>
                    </span>
                    <span className="grid gap-0.5 text-muted-foreground">
                        <span className="wrap-anywhere">
                            {item.serial_number
                                ? `Serie ${item.serial_number}`
                                : 'Sin número de serie'}
                        </span>
                        <span className="flex flex-wrap items-center gap-x-2 gap-y-1">
                            {countLabel(
                                item.items_count,
                                'artículo',
                                'artículos',
                            )}
                            <ConditionBadge
                                condition={item.condition}
                                label={item.condition_label}
                            />
                        </span>
                    </span>
                    <div className="grid gap-0.5 wrap-anywhere text-muted-foreground">
                        {item.status === 'out'
                            ? `Con ${item.holder ?? 'alguien'}`
                            : `${item.city} · ${item.place}`}
                        <BookingNotes bookings={item.bookings} />
                    </div>
                </div>
                <EquipmentStatusBadge
                    status={item.status}
                    label={item.status_label}
                />
                <ChevronRight
                    aria-hidden="true"
                    className="size-4 shrink-0 text-muted-foreground"
                />
            </Link>
        </li>
    );
}

/**
 * The equipment that has to leave or come back; each row opens the requisition, where it is registered.
 */
function MovementList({
    id,
    title,
    icon: Icon,
    movements,
}: {
    id: string;
    title: string;
    icon: LucideIcon;
    movements: EquipmentMovement[];
}) {
    if (movements.length === 0) {
        return null;
    }

    return (
        <section aria-labelledby={id} className="grid gap-3">
            <SectionHeading id={id} title={title} count={movements.length} />
            <ul className="grid gap-2">
                {movements.map((movement) => (
                    <li key={movement.id}>
                        <Link
                            href={`${showRequisition.url(movement.requisition_id)}#equipos`}
                            className="flex items-center gap-3 rounded-lg border bg-card px-4 py-3 text-sm transition-colors hover:bg-muted/50"
                        >
                            <Icon className="size-5 shrink-0 text-muted-foreground" />
                            <span className="grid min-w-0 flex-1 gap-0.5">
                                <span className="font-medium wrap-anywhere">
                                    {movement.equipment} ·{' '}
                                    {movement.description}
                                </span>
                                <span className="wrap-anywhere text-muted-foreground">
                                    {movement.requester} ·{' '}
                                    {formatDateRange(
                                        movement.starts_on,
                                        movement.ends_on,
                                    )}{' '}
                                    ·{' '}
                                    <span className="font-mono">
                                        {movement.number}
                                    </span>
                                </span>
                            </span>
                            <ChevronRight className="size-4 shrink-0 text-muted-foreground" />
                        </Link>
                    </li>
                ))}
            </ul>
        </section>
    );
}

function FilterSelect({
    id,
    label,
    allLabel,
    options,
    value,
    onChange,
}: {
    id: string;
    label: string;
    allLabel: string;
    options: EquipmentOption[];
    value: string;
    onChange: (value: string) => void;
}) {
    return (
        <div className="grid gap-1.5">
            <Label htmlFor={id} className="text-xs text-muted-foreground">
                {label}
            </Label>
            <Select value={value} onValueChange={onChange}>
                <SelectTrigger id={id} className="w-full">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value={ALL}>{allLabel}</SelectItem>
                    {options.map((option) => (
                        <SelectItem key={option.value} value={option.value}>
                            {option.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </div>
    );
}

EquipmentIndex.layout = {
    breadcrumbs: [
        {
            title: 'Equipos',
            href: index(),
        },
    ],
};
