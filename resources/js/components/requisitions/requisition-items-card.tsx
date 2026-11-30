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
                item.people_count === 1
                    ? '1 persona'
                    : `${item.people_count} personas`,
                item.days === 1 ? '1 día' : `${item.days} días`,
                item.meals_per_day === 1
                    ? '1 comida al día'
                    : `${item.meals_per_day} comidas al día`,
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
                <h3 className="font-semibold">Partidas</h3>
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
                    <div className="overflow-x-auto">
                        <table aria-label="Partidas" className="w-full text-sm">
                            <thead className="border-b text-left text-xs tracking-wide text-muted-foreground uppercase">
                                <tr>
                                    <th
                                        scope="col"
                                        className="py-2 pr-4 font-medium"
                                    >
                                        Concepto
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-2 text-right font-medium"
                                    >
                                        Precio
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-2 text-right font-medium"
                                    >
                                        Cantidad
                                    </th>
                                    <th
                                        scope="col"
                                        className="py-2 pl-4 text-right font-medium"
                                    >
                                        Importe
                                    </th>
                                    {itemForm && (
                                        <th
                                            scope="col"
                                            className="w-px py-2 pl-2"
                                        >
                                            <span className="sr-only">
                                                Acciones
                                            </span>
                                        </th>
                                    )}
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {items.map((item) => (
                                    <tr key={item.id}>
                                        <td className="py-3 pr-4">
                                            <div className="font-medium">
                                                {item.expense_type}
                                            </div>
                                            <div className="text-xs wrap-anywhere text-muted-foreground">
                                                {itemDetail(item)}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3 text-right whitespace-nowrap tabular-nums">
                                            {formatCurrency(item.unit_price)}
                                        </td>
                                        <td className="px-4 py-3 text-right whitespace-nowrap tabular-nums">
                                            {formatNumber(item.quantity)}{' '}
                                            <span className="text-xs text-muted-foreground">
                                                {formatUnit(
                                                    item.unit,
                                                    Number(item.quantity),
                                                )}
                                            </span>
                                        </td>
                                        <td className="py-3 pl-4 text-right font-medium whitespace-nowrap tabular-nums">
                                            {formatCurrency(item.amount)}
                                        </td>
                                        {itemForm && (
                                            <td className="py-2 pl-2">
                                                <div className="flex justify-end gap-1">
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
                                                            Editar{' '}
                                                            {item.expense_type}
                                                        </span>
                                                    </Button>
                                                    <DeleteCatalogItemDialog
                                                        itemName={
                                                            item.expense_type ??
                                                            'la partida'
                                                        }
                                                        description="La partida se quitará y el total se recalculará."
                                                        form={destroy.form({
                                                            requisition:
                                                                requisitionId,
                                                            item: item.id,
                                                        })}
                                                    />
                                                </div>
                                            </td>
                                        )}
                                    </tr>
                                ))}
                            </tbody>
                            <tfoot className="border-t">
                                <tr>
                                    <th
                                        scope="row"
                                        colSpan={3}
                                        className="py-3 pr-4 text-right font-medium"
                                    >
                                        Total
                                    </th>
                                    <td className="py-3 pl-4 text-right text-base font-semibold whitespace-nowrap tabular-nums">
                                        {formatCurrency(total)}
                                    </td>
                                    {itemForm && <td />}
                                </tr>
                            </tfoot>
                        </table>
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
