import { Form } from '@inertiajs/react';
import { Ban, TriangleAlert } from 'lucide-react';
import { useState } from 'react';
import { store as cancel } from '@/actions/App/Http/Controllers/RequisitionCancellationController';
import { ChangeReasonField } from '@/components/equipment/change-reason-field';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';

/**
 * Cancels a sent trip, before its deposit is registered (docs/reglas-de-negocio.md#cancelación).
 */
export function CancelRequisitionDialog({
    requisitionId,
    number,
    equipmentOut,
}: {
    requisitionId: number;
    number: string;
    /** Names of the equipment already handed out, which still has to come back. */
    equipmentOut: string[];
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button
                    type="button"
                    variant="outline"
                    className="text-destructive-foreground hover:text-destructive-foreground"
                >
                    <Ban />
                    Cancelar requisición
                </Button>
            </DialogTrigger>

            <DialogContent keepOpenOnOutsideClick>
                <DialogTitle>¿Cancelar {number}?</DialogTitle>
                <DialogDescription>
                    Ya no seguirá adelante y no se podrá reactivar. Su vehículo
                    y el equipo que no ha salido quedan libres para otros
                    viajes.
                </DialogDescription>

                <Form
                    {...cancel.form(requisitionId)}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="grid gap-5"
                >
                    {({ processing, errors }) => (
                        <>
                            {equipmentOut.length > 0 && (
                                <p className="flex gap-2 rounded-xl border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-sm text-amber-900 dark:text-amber-100">
                                    <TriangleAlert className="mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-400" />
                                    <span>
                                        Ya se entregó {equipmentOut.join(', ')}.
                                        Aunque se cancele, hay que devolverlo.
                                    </span>
                                </p>
                            )}
                            <ChangeReasonField
                                id="cancellation-reason"
                                label="¿Por qué se cancela?"
                                placeholder="El cliente pospuso la visita"
                                disabled={processing}
                                error={errors.reason}
                            />
                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button type="button" variant="secondary">
                                        Volver
                                    </Button>
                                </DialogClose>
                                <Button
                                    type="submit"
                                    variant="destructive"
                                    disabled={processing}
                                >
                                    {processing && <Spinner />}
                                    Cancelar requisición
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
