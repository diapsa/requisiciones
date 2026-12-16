import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { store } from '@/actions/App/Http/Controllers/RefundRejectionController';
import { ChangeReasonField } from '@/components/equipment/change-reason-field';
import InputError from '@/components/input-error';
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
import { formatCurrency } from '@/lib/catalogs';

/**
 * The manager rejects a refund that did not arrive or whose receipt is wrong, so the requester registers it again.
 */
export function RejectRefundDialog({
    requisitionId,
    paymentId,
    amount,
}: {
    requisitionId: number;
    paymentId: number;
    amount: string;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    className="text-destructive-foreground hover:text-destructive-foreground"
                >
                    Rechazar
                </Button>
            </DialogTrigger>

            <DialogContent keepOpenOnOutsideClick>
                <DialogTitle>
                    ¿Rechazar la devolución de {formatCurrency(amount)}?
                </DialogTitle>
                <DialogDescription>
                    El sobrante vuelve a quedar pendiente y el solicitante tiene
                    que registrar la devolución otra vez. Esta se conserva en el
                    historial.
                </DialogDescription>

                <Form
                    {...store.form([requisitionId, paymentId])}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="grid gap-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <InputError
                                role="alert"
                                message={errors.requisition}
                            />
                            <ChangeReasonField
                                id="refund-rejection-reason"
                                label="¿Por qué se rechaza?"
                                placeholder="El comprobante no se alcanza a leer"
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
                                    Rechazar devolución
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
