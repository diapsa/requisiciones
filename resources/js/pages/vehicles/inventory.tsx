import { Head, setLayoutProps } from '@inertiajs/react';
import { ChevronRight, Package, Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import { destroy } from '@/actions/App/Http/Controllers/VehicleItemController';
import { store as replace } from '@/actions/App/Http/Controllers/VehicleItemReplacementController';
import { EmptyState } from '@/components/empty-state';
import {
    ReplaceArticleButton,
    RetireArticleButton,
} from '@/components/equipment/article-actions';
import { ConditionBadge } from '@/components/equipment/condition-badge';
import { EquipmentHistory } from '@/components/equipment/equipment-history';
import { statusLabels } from '@/components/requisitions/vehicle-articles';
import { SectionHeading } from '@/components/section-heading';
import { Button } from '@/components/ui/button';
import { PresenceBadge } from '@/components/vehicles/presence-badge';
import { VehicleItemFormDialog } from '@/components/vehicles/vehicle-item-form-dialog';
import { VehicleHeader } from '@/components/vehicles/vehicle-header';
import { cn } from '@/lib/utils';
import { index as vehiclesIndex } from '@/routes/vehicles';
import { index } from '@/routes/vehicles/items';
import type {
    EquipmentHistoryEvent,
    HistorySubject,
    Paginated,
    VehicleArticle,
    VehicleHeading,
    VehicleItemStatus,
} from '@/types';

/**
 * What one vehicle carries, how each thing is and everything that has happened to it.
 */
export default function VehicleInventory({
    vehicle,
    items,
    events,
    historySubject,
    historySubjects,
}: {
    vehicle: VehicleHeading;
    items: VehicleArticle[];
    events: Paginated<EquipmentHistoryEvent>;
    historySubject: string | null;
    historySubjects: HistorySubject[];
}) {
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [editingId, setEditingId] = useState<number | null>(null);

    setLayoutProps({
        breadcrumbs: [
            { title: 'Vehículos', href: vehiclesIndex() },
            { title: vehicle.model, href: index(vehicle.id) },
        ],
    });

    const editing = items.find(({ id }) => id === editingId);

    function openForm(itemId: number | null) {
        setEditingId(itemId);
        setIsFormOpen(true);
    }

    return (
        <>
            <Head title={`Inventario de ${vehicle.model}`} />

            <div className="flex h-full flex-1 flex-col gap-8 p-4 md:p-6">
                <VehicleHeader vehicle={vehicle} />

                <section aria-labelledby="items-title" className="grid gap-3">
                    <div className="grid gap-1">
                        <SectionHeading
                            id="items-title"
                            title="Lo que lleva el vehículo"
                        >
                            <Button
                                type="button"
                                size="sm"
                                onClick={() => openForm(null)}
                                aria-haspopup="dialog"
                            >
                                <Plus />
                                Agregar artículo
                            </Button>
                        </SectionHeading>
                        <p className="text-sm text-muted-foreground">
                            Se revisa al salir y al regresar de cada viaje.
                        </p>
                    </div>
                    {items.length === 0 ? (
                        <EmptyState
                            icon={Package}
                            title="Todavía no tiene artículos"
                            description="Agrega el extintor, el gato, la llanta de refacción y todo lo que lleva el vehículo."
                        />
                    ) : (
                        <ArticleTable
                            vehicleId={vehicle.id}
                            items={items}
                            onEdit={openForm}
                        />
                    )}
                </section>

                <EquipmentHistory
                    events={events}
                    subject={historySubject}
                    subjects={historySubjects}
                />
            </div>

            <VehicleItemFormDialog
                key={`${editingId}-${isFormOpen}`}
                open={isFormOpen}
                onOpenChange={setIsFormOpen}
                vehicle={vehicle}
                item={editing}
                pieceCount={
                    items.filter(({ name }) => name === editing?.name).length
                }
            />
        </>
    );
}

function ArticleTable({
    vehicleId,
    items,
    onEdit,
}: {
    vehicleId: number;
    items: VehicleArticle[];
    onEdit: (itemId: number) => void;
}) {
    const articles = [...new Set(items.map(({ name }) => name))].map(
        (articleName) => items.filter(({ name }) => name === articleName),
    );

    return (
        <div className="overflow-x-auto rounded-xl border bg-card">
            <table
                aria-labelledby="items-title"
                className="w-full text-sm [&_:is(td,th)]:border-r [&_:is(td,th)]:border-b [&_:is(td,th)]:px-1 [&_:is(td,th)]:py-2.5 sm:[&_:is(td,th)]:px-4 [&_:is(td,th):last-child]:border-r-0 [&_tbody_tr:last-child_td]:border-b-0 [&_th]:font-medium"
            >
                <thead className="bg-muted/50 text-left text-muted-foreground">
                    <tr>
                        <th scope="col">Artículo</th>
                        <th scope="col" className="hidden md:table-cell">
                            Número de serie
                        </th>
                        <th scope="col" className="hidden md:table-cell">
                            Comentarios
                        </th>
                        <th
                            scope="col"
                            className="hidden w-px text-center whitespace-nowrap sm:table-cell"
                        >
                            ¿Lo lleva?
                        </th>
                        <th scope="col" className="w-px text-center">
                            Estado
                        </th>
                        <th scope="col" className="w-px text-center">
                            Acciones
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {articles.map((pieces) =>
                        pieces.length > 1 ? (
                            <ArticleGroup
                                key={pieces[0].name}
                                vehicleId={vehicleId}
                                pieces={pieces}
                                onEdit={onEdit}
                            />
                        ) : (
                            <ArticleRow
                                key={pieces[0].id}
                                vehicleId={vehicleId}
                                item={pieces[0]}
                                onEdit={onEdit}
                            />
                        ),
                    )}
                </tbody>
            </table>
        </div>
    );
}

/**
 * An article with several pieces: a single row that opens to show each one. Closed, it already says how they are.
 */
function ArticleGroup({
    vehicleId,
    pieces,
    onEdit,
}: {
    vehicleId: number;
    pieces: VehicleArticle[];
    onEdit: (itemId: number) => void;
}) {
    const [isOpen, setIsOpen] = useState(false);
    const missingCount = pieces.filter(
        ({ status }) => status === 'missing',
    ).length;

    return (
        <>
            <tr className="relative transition-colors hover:bg-muted/40">
                <td>
                    <button
                        type="button"
                        aria-expanded={isOpen}
                        onClick={() => setIsOpen(!isOpen)}
                        className="flex w-full cursor-pointer items-center gap-1 rounded-sm text-left outline-none after:absolute after:inset-0 focus-visible:ring-2 focus-visible:ring-ring sm:gap-2"
                    >
                        <ChevronRight
                            aria-hidden="true"
                            className={cn(
                                'size-4 shrink-0 text-muted-foreground transition-transform motion-reduce:transition-none',
                                isOpen && 'rotate-90',
                            )}
                        />
                        <span>
                            <span className="block font-medium wrap-break-word">
                                {pieces[0].name}
                            </span>
                            <span className="block text-xs text-muted-foreground">
                                {pieces.length} piezas
                            </span>
                        </span>
                    </button>
                </td>
                <td className="hidden md:table-cell" />
                <td className="hidden md:table-cell" />
                <td className="hidden text-center whitespace-nowrap sm:table-cell">
                    {missingCount > 0 && missingCount < pieces.length ? (
                        `${pieces.length - missingCount} de ${pieces.length}`
                    ) : (
                        <PresenceBadge isPresent={missingCount === 0} />
                    )}
                </td>
                <td>
                    <PieceStatuses pieces={pieces} />
                </td>
                <td />
            </tr>
            {isOpen &&
                pieces.map((piece) => (
                    <ArticleRow
                        key={piece.id}
                        vehicleId={vehicleId}
                        item={piece}
                        isPiece
                        onEdit={onEdit}
                    />
                ))}
        </>
    );
}

const statusDots: Record<VehicleItemStatus, string> = {
    good: 'bg-emerald-500',
    fair: 'bg-amber-400',
    poor: 'bg-red-500',
    missing: 'border-2 border-red-500',
};

/**
 * A dot per piece with the color of its status, hollow when it is missing. Hovering it says which one it is.
 */
function PieceStatuses({ pieces }: { pieces: VehicleArticle[] }) {
    return (
        <ul className="flex flex-wrap justify-center gap-1.5">
            {pieces.map(({ id, name, number, status }) => {
                const description = `${name} ${number}: ${statusLabels[status]}`;

                return (
                    <li key={id} title={description} className="relative z-10">
                        <span
                            aria-hidden="true"
                            className={cn(
                                'block size-3 rounded-full',
                                statusDots[status],
                            )}
                        />
                        <span className="sr-only">{description}</span>
                    </li>
                );
            })}
        </ul>
    );
}

/**
 * On a phone the serial number and the comments go under the name, and the status also says whether it is missing.
 */
function ArticleRow({
    vehicleId,
    item,
    isPiece = false,
    onEdit,
}: {
    vehicleId: number;
    item: VehicleArticle;
    /** Whether it is one of several, under the row of its article. */
    isPiece?: boolean;
    onEdit: (itemId: number) => void;
}) {
    const route = { vehicle: vehicleId, item: item.id };
    const piece = {
        id: item.id,
        name: isPiece ? `${item.name} ${item.number}` : item.name,
    };

    return (
        <tr className={cn(isPiece && 'bg-muted/30')}>
            <td className={cn(isPiece && 'pl-6! sm:pl-10!')}>
                <p
                    className={cn(
                        'wrap-break-word',
                        isPiece ? 'text-muted-foreground' : 'font-medium',
                    )}
                >
                    {piece.name}
                </p>
                <div className="text-xs text-muted-foreground md:hidden">
                    {item.serial_number && (
                        <p className="wrap-anywhere">
                            Serie {item.serial_number}
                        </p>
                    )}
                    {item.comments && (
                        <p className="wrap-anywhere whitespace-pre-line">
                            {item.comments}
                        </p>
                    )}
                </div>
            </td>
            <td className="hidden wrap-anywhere text-muted-foreground md:table-cell">
                {item.serial_number}
            </td>
            <td className="hidden wrap-anywhere whitespace-pre-line text-muted-foreground md:table-cell">
                {item.comments}
            </td>
            <td className="hidden text-center sm:table-cell">
                <PresenceBadge isPresent={item.status !== 'missing'} />
            </td>
            <td className="text-center">
                <span className={cn(item.status === 'missing' && 'sm:hidden')}>
                    <ConditionBadge
                        condition={item.status}
                        label={statusLabels[item.status]}
                    />
                </span>
            </td>
            <td>
                <div className="-my-1 flex flex-col items-end justify-end gap-1 sm:flex-row sm:items-center">
                    {(item.status === 'poor' || item.status === 'missing') && (
                        <ReplaceArticleButton
                            item={piece}
                            form={replace.form(route)}
                        />
                    )}
                    <div className="flex">
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            onClick={() => onEdit(item.id)}
                            aria-haspopup="dialog"
                        >
                            <Pencil />
                            <span className="sr-only">Editar {piece.name}</span>
                        </Button>
                        <RetireArticleButton
                            item={piece}
                            form={destroy.form(route)}
                        />
                    </div>
                </div>
            </td>
        </tr>
    );
}
