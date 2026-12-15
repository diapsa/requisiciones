import { Form } from '@inertiajs/react';
import { PackageOpen, TriangleAlert } from 'lucide-react';
import { useState } from 'react';
import { store } from '@/actions/App/Http/Controllers/EquipmentDepartureController';
import {
    ArticleCheck,
    articleLabel,
    EquipmentCheck,
    isUnusable,
} from '@/components/equipment/equipment-check';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import type {
    EquipmentCondition,
    EquipmentConditionOption,
    RequisitionEquipmentLoan,
} from '@/types';

/**
 * An equipment leaves: how it and its articles are, starting from what the catalog says, and which articles it takes.
 * What is in poor condition or missing stays, unless it is checked.
 */
export function HandOutEquipmentDialog({
    open,
    onOpenChange,
    loan,
    conditions,
    requester,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    loan: RequisitionEquipmentLoan;
    conditions: EquipmentConditionOption[];
    requester: string | null;
}) {
    const [equipmentCondition, setEquipmentCondition] =
        useState<EquipmentCondition>(loan.equipment.condition);
    const stays = isUnusable(equipmentCondition);

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                keepOpenOnOutsideClick
                className="gap-0 overflow-hidden p-0 sm:max-w-2xl"
            >
                <DialogHeader className="flex-row items-center gap-4 border-b px-6 py-5 text-left">
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-orange/15 text-brand-navy dark:text-brand-orange">
                        <PackageOpen className="size-5" />
                    </span>
                    <div className="grid gap-1">
                        <DialogTitle>
                            Entregar {loan.equipment.name}
                        </DialogTitle>
                        <DialogDescription>
                            Se lo lleva {requester ?? 'quien solicitó el viaje'}
                            . Revisa cómo está y corrige lo que haya cambiado.
                        </DialogDescription>
                    </div>
                </DialogHeader>

                <Form
                    {...store.form(loan.id)}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="relative scrollbar-subtle grid max-h-[calc(100dvh-17rem)] gap-6 overflow-y-auto px-6 py-5 sm:max-h-[calc(100dvh-13rem)]">
                                <InputError
                                    role="alert"
                                    message={errors.equipment}
                                />
                                <div className="grid gap-3">
                                    <EquipmentCheck
                                        legend="¿Cómo está el equipo?"
                                        conditions={conditions}
                                        value={equipmentCondition}
                                        onChange={setEquipmentCondition}
                                        needsComment={stays}
                                        errors={errors}
                                        disabled={processing}
                                    />
                                    {stays && (
                                        <p
                                            role="status"
                                            className="flex gap-2 rounded-xl border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-sm text-amber-900 dark:text-amber-100"
                                        >
                                            <TriangleAlert className="mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-400" />
                                            Así no se puede entregar. Al
                                            guardar, el equipo quedará como no
                                            disponible.
                                        </p>
                                    )}
                                </div>

                                {loan.catalog_items.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        Este equipo no tiene artículos
                                        registrados: sale solo.
                                    </p>
                                ) : (
                                    <section className="grid gap-3">
                                        <div className="grid gap-1">
                                            <h3 className="font-semibold">
                                                Lo que se lleva
                                            </h3>
                                            <p className="text-sm text-muted-foreground">
                                                Desmarca lo que se queda.
                                            </p>
                                        </div>
                                        <ul className="divide-y rounded-lg border">
                                            {loan.catalog_items.map((item) => (
                                                <ItemRow
                                                    key={item.id}
                                                    item={item}
                                                    conditions={conditions}
                                                    errors={errors}
                                                    disabled={processing}
                                                />
                                            ))}
                                        </ul>
                                    </section>
                                )}
                            </div>

                            <div className="flex flex-col-reverse gap-3 border-t bg-muted/40 px-6 py-4 sm:flex-row sm:justify-end">
                                <DialogClose asChild>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        disabled={processing}
                                    >
                                        Cancelar
                                    </Button>
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    {stays
                                        ? 'Guardar sin entregar'
                                        : 'Registrar salida'}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

function ItemRow({
    item,
    conditions,
    errors,
    disabled,
}: {
    item: RequisitionEquipmentLoan['catalog_items'][number];
    conditions: EquipmentConditionOption[];
    errors: Record<string, string>;
    disabled: boolean;
}) {
    const id = `hand-out-item-${item.id}`;
    const [condition, setCondition] = useState(item.condition);
    const [isTaken, setIsTaken] = useState(!isUnusable(item.condition));
    const label = articleLabel(item);

    function changeCondition(newCondition: EquipmentCondition) {
        setCondition(newCondition);
        setIsTaken(!isUnusable(newCondition));
    }

    return (
        <li className="flex items-start gap-3 px-4 py-3">
            <Checkbox
                id={id}
                name={`items[${item.id}][taken]`}
                value="1"
                checked={isTaken}
                onCheckedChange={(checked) => setIsTaken(checked === true)}
                disabled={disabled || condition === 'missing'}
                className="mt-0.5"
            />
            <Label htmlFor={id} className="sr-only">
                Se lleva {label}
            </Label>
            <div className="min-w-0 flex-1">
                <ArticleCheck
                    id={item.id}
                    legend={label}
                    hint={`${item.city} · ${item.place}`}
                    conditions={conditions}
                    value={condition}
                    onChange={changeCondition}
                    needsComment={
                        isUnusable(condition) && condition !== item.condition
                    }
                    errors={errors}
                    disabled={disabled}
                />
            </div>
        </li>
    );
}
