import { Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import { destroy } from '@/actions/App/Http/Controllers/RequisitionItemController';
import { DeleteCatalogItemDialog } from '@/components/delete-catalog-item-dialog';
import { RequisitionItemDialog } from '@/components/requisitions/requisition-item-dialog';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { formatCurrency, formatNumber, formatUnit } from '@/lib/catalogs';
import type { RequisitionItem, RequisitionItemFormOptions } from '@/types';

/**
 * «1 persona» or «N personas».
 */
function formatPeople(count: number): string {
    return count === 1 ? '1 persona' : `${count} personas`;
}

/**
 * The data each item was calculated with, in one line.
 */
function itemDetail(item: RequisitionItem): string {
    switch (item.calculation_method) {
        case 'fuel_by_distance':
            return [
                item.vehicle,
                item.origin && item.destination
                    ? `${item.origin} → ${item.destination}`
                    : null,
                item.distance_km && `${formatNumber(item.distance_km)} km`,
                item.km_per_liter && `${formatNumber(item.km_per_liter)} km/L`,
                item.fuel_price_per_liter &&
                    `${formatCurrency(item.fuel_price_per_liter)} el litro`,
            ]
                .filter(Boolean)
                .join(' · ');
        case 'per_person_meals':
            return [
                formatPeople(item.people_count ?? 1),
                item.days === 1 ? '1 día' : `${item.days} días`,
                item.meals_per_day === 1
                    ? '1 comida al día'
                    : `${item.meals_per_day} comidas al día`,
            ].join(' · ');
        case 'per_person_daily':
            return [
                formatPeople(item.people_count ?? 1),
                item.days === 1 ? '1 día' : `${item.days} días`,
            ].join(' · ');
        default:
            return item.description ?? '';
    }
}

/**
 * The items of a requisition with the total. In a draft, the requester adds, changes and removes them here.
 */
export function RequisitionItemsCard({
    requisitionId,
    items,
    total,
    itemForm,
}: {
    requisitionId: number;
    items: RequisitionItem[];
    total: string;
    itemForm: RequisitionItemFormOptions | null;
}) {
    const [isDialogOpen, setIsDialogOpen] = useState(false);
    const [editingItemId, setEditingItemId] = useState<number | null>(null);
    const editingItem = items.find((item) => item.id === editingItemId);

    function openDialog(itemId: number | null) {
        setEditingItemId(itemId);
        setIsDialogOpen(true);
    }

    return (
        <Card>
            <CardHeader className="flex-row flex-wrap items-center justify-between gap-3">
                <h2 className="font-semibold">Partidas</h2>
                {itemForm && (
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() => openDialog(null)}
                        aria-haspopup="dialog"
                    >
                        <Plus />
                        Agregar partida
                    </Button>
                )}
            </CardHeader>
            <CardContent>
                {items.length === 0 ? (
                    <div className="flex flex-col items-center gap-3 rounded-lg border border-dashed px-4 py-8 text-center text-sm text-muted-foreground">
                        <p>Todavía no hay partidas.</p>
                        {itemForm && (
                            <p>
                                Agrega la gasolina, las casetas, los alimentos y
                                lo que necesites para el viaje.
                            </p>
                        )}
                    </div>
                ) : (
                    <div className="@container">
                        <ul aria-label="Partidas" className="divide-y border-y">
                            {items.map((item) => (
                                <li
                                    key={item.id}
                                    className="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-1 py-3.5 text-sm @xl:flex"
                                >
                                    <div className="col-start-1 row-start-1 grid min-w-0 flex-1 gap-0.5 self-start @xl:self-center">
                                        <p className="font-medium">
                                            {item.expense_type}
                                        </p>
                                        <p className="text-xs wrap-anywhere text-muted-foreground">
                                            {itemDetail(item)}
                                        </p>
                                    </div>
                                    <p className="col-start-2 row-start-1 self-start text-right text-base font-semibold whitespace-nowrap tabular-nums @xl:order-2 @xl:w-28 @xl:self-center @xl:text-sm">
                                        {formatCurrency(item.amount)}
                                    </p>
                                    <p className="text-xs whitespace-nowrap text-muted-foreground tabular-nums @xl:order-1 @xl:text-right @xl:text-sm">
                                        {formatNumber(item.quantity)}{' '}
                                        {formatUnit(
                                            item.unit,
                                            Number(item.quantity),
                                        )}
                                        {item.people_count !== null &&
                                            ` × ${formatPeople(item.people_count)}`}{' '}
                                        × {formatCurrency(item.unit_price)}
                                    </p>
                                    {itemForm && (
                                        <div className="-mr-2 flex justify-end gap-1 @xl:order-3">
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                onClick={() =>
                                                    openDialog(item.id)
                                                }
                                                aria-haspopup="dialog"
                                            >
                                                <Pencil />
                                                <span className="sr-only">
                                                    Editar {item.expense_type}
                                                </span>
                                            </Button>
                                            <DeleteCatalogItemDialog
                                                itemName={
                                                    item.expense_type ??
                                                    'la partida'
                                                }
                                                description="La partida se quitará y el total se recalculará."
                                                form={destroy.form({
                                                    requisition: requisitionId,
                                                    item: item.id,
                                                })}
                                            />
                                        </div>
                                    )}
                                </li>
                            ))}
                        </ul>
                        <p className="flex items-baseline justify-between pt-4">
                            <span className="text-sm text-muted-foreground">
                                Total de{' '}
                                {items.length === 1
                                    ? '1 partida'
                                    : `${items.length} partidas`}
                            </span>
                            <span className="text-xl font-semibold tracking-tight tabular-nums">
                                {formatCurrency(total)}
                            </span>
                        </p>
                    </div>
                )}
            </CardContent>

            {itemForm && (
                <RequisitionItemDialog
                    open={isDialogOpen}
                    onOpenChange={setIsDialogOpen}
                    requisitionId={requisitionId}
                    options={itemForm}
                    item={editingItem}
                />
            )}
        </Card>
    );
}
