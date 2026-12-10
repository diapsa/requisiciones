import { Form } from '@inertiajs/react';
import { TriangleAlert } from 'lucide-react';
import { update } from '@/actions/App/Http/Controllers/RequisitionEquipmentController';
import { EquipmentIcon } from '@/components/equipment/equipment-icon';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { formatDateRange } from '@/lib/catalogs';
import type {
    RequisitionEquipmentLoan,
    RequisitionEquipmentOption,
} from '@/types';

/**
 * The requester chooses the equipment of the trip. What another trip has or wants on the same days is a warning, not
 * a block; what already left cannot be unchecked.
 */
export function ChooseEquipmentDialog({
    open,
    onOpenChange,
    requisitionId,
    options,
    loans,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    requisitionId: number;
    options: RequisitionEquipmentOption[];
    loans: RequisitionEquipmentLoan[];
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                keepOpenOnOutsideClick
                className="gap-0 overflow-hidden p-0 sm:max-w-lg"
            >
                <DialogHeader className="flex-row items-center gap-4 border-b px-6 py-5 text-left">
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-orange/15 text-brand-navy dark:text-brand-orange">
                        <EquipmentIcon className="size-5" />
                    </span>
                    <div className="grid gap-1">
                        <DialogTitle>Equipos del viaje</DialogTitle>
                        <DialogDescription>
                            Marca los equipos que vas a llevar.
                        </DialogDescription>
                    </div>
                </DialogHeader>

                <Form
                    {...update.form(requisitionId)}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="relative scrollbar-subtle grid max-h-[calc(100dvh-17rem)] gap-3 overflow-y-auto px-6 py-5 sm:max-h-[calc(100dvh-13rem)]">
                                <InputError
                                    role="alert"
                                    message={errors.equipment}
                                />
                                <ul className="divide-y rounded-lg border">
                                    {options.map((option) => (
                                        <EquipmentOptionRow
                                            key={option.id}
                                            option={option}
                                            loan={loans.find(
                                                ({ equipment }) =>
                                                    equipment.id === option.id,
                                            )}
                                            disabled={processing}
                                        />
                                    ))}
                                </ul>
                            </div>

                            <div className="flex flex-col-reverse gap-3 border-t bg-muted/40 px-6 py-4 sm:flex-row sm:justify-end">
                                <Button
                                    type="button"
                                    variant="ghost"
                                    onClick={() => onOpenChange(false)}
                                    disabled={processing}
                                >
                                    Cancelar
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Guardar equipos
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

function EquipmentOptionRow({
    option,
    loan,
    disabled,
}: {
    option: RequisitionEquipmentOption;
    loan?: RequisitionEquipmentLoan;
    disabled: boolean;
}) {
    const id = `choose-equipment-${option.id}`;
    const hasLeft = loan !== undefined && loan.status !== 'requested';

    return (
        <li>
            <label
                htmlFor={id}
                className="flex cursor-pointer items-start gap-3 px-4 py-3 text-sm has-disabled:cursor-default"
            >
                <Checkbox
                    id={id}
                    name="equipment[]"
                    value={String(option.id)}
                    defaultChecked={loan !== undefined}
                    disabled={disabled || hasLeft}
                    className="mt-0.5"
                />
                <span className="grid min-w-0 flex-1 gap-0.5">
                    <span className="font-medium wrap-anywhere">
                        {option.name}
                    </span>
                    <span className="wrap-anywhere text-muted-foreground">
                        {[
                            option.description,
                            option.serial_number &&
                                `Serie ${option.serial_number}`,
                            option.city,
                        ]
                            .filter(Boolean)
                            .join(' · ')}
                    </span>
                    {hasLeft && (
                        <span className="text-muted-foreground">
                            {loan.status === 'out'
                                ? 'Ya te lo entregaron.'
                                : 'Ya lo devolviste.'}
                        </span>
                    )}
                    {option.conflicts.map((conflict) => (
                        <span
                            key={conflict.number}
                            className="flex items-start gap-1.5 text-amber-700 dark:text-amber-300"
                        >
                            <TriangleAlert className="mt-0.5 size-4 shrink-0" />
                            {conflict.is_out ? 'Lo tiene' : 'Lo pidió'}{' '}
                            {conflict.requester},{' '}
                            {formatDateRange(
                                conflict.starts_on,
                                conflict.ends_on,
                            )}
                        </span>
                    ))}
                </span>
            </label>
        </li>
    );
}
