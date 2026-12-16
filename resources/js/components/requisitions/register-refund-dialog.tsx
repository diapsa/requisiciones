import { Form } from '@inertiajs/react';
import { HandCoins, TriangleAlert } from 'lucide-react';
import { useState } from 'react';
import { store } from '@/actions/App/Http/Controllers/RequisitionRefundController';
import { FileField, UploadProgress } from '@/components/file-field';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { formatCurrency, today } from '@/lib/catalogs';
import { documentFiles } from '@/lib/files';
import type { PaymentMethod, PaymentMethodOption } from '@/types';

/**
 * The requester registers the leftover of the advance they already returned, with its receipt. The amount is the whole
 * pending balance, so it is only shown (docs/reglas-de-negocio.md#saldo-y-cierre).
 */
export function RegisterRefundDialog({
    requisitionId,
    number,
    pending,
    paymentMethods,
}: {
    requisitionId: number;
    number: string;
    pending: string;
    paymentMethods: PaymentMethodOption[];
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button type="button">
                    <HandCoins />
                    Registrar devolución
                </Button>
            </DialogTrigger>

            <DialogContent
                keepOpenOnOutsideClick
                className="gap-0 overflow-hidden p-0 sm:max-w-lg"
            >
                <DialogHeader className="flex-row items-center gap-4 border-b px-6 py-5 text-left">
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-orange/15 text-brand-navy dark:text-brand-orange">
                        <HandCoins className="size-5" />
                    </span>
                    <div className="grid gap-1">
                        <DialogTitle>Registrar devolución</DialogTitle>
                        <DialogDescription>
                            {number}: regresas {formatCurrency(pending)} a
                            DIAPSA.
                        </DialogDescription>
                    </div>
                </DialogHeader>

                <RefundForm
                    requisitionId={requisitionId}
                    pending={pending}
                    paymentMethods={paymentMethods}
                    onSaved={() => setOpen(false)}
                />
            </DialogContent>
        </Dialog>
    );
}

function RefundForm({
    requisitionId,
    pending,
    paymentMethods,
    onSaved,
}: {
    requisitionId: number;
    pending: string;
    paymentMethods: PaymentMethodOption[];
    onSaved: () => void;
}) {
    const [paymentMethod, setPaymentMethod] = useState<PaymentMethod>(
        paymentMethods[0]?.value ?? 'transfer',
    );

    return (
        <Form
            {...store.form(requisitionId)}
            options={{ preserveScroll: true }}
            onSuccess={onSaved}
        >
            {({ processing, errors, progress }) => {
                const blocked = errors.requisition ?? errors.expected_balance;

                return (
                    <>
                        <div className="scrollbar-subtle grid max-h-[calc(100dvh-17rem)] gap-5 overflow-y-auto px-6 py-5 sm:max-h-[calc(100dvh-13rem)]">
                            <input
                                type="hidden"
                                name="expected_balance"
                                value={pending}
                            />

                            {blocked && (
                                <p
                                    role="alert"
                                    className="flex gap-2 rounded-lg border border-destructive/40 bg-destructive/10 px-3 py-2 text-sm text-destructive-foreground"
                                >
                                    <TriangleAlert className="mt-0.5 size-4 shrink-0" />
                                    {blocked}
                                </p>
                            )}

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid content-start gap-2">
                                    <Label htmlFor="refund-paid-on" required>
                                        Fecha en que lo regresaste
                                    </Label>
                                    <Input
                                        id="refund-paid-on"
                                        name="paid_on"
                                        type="date"
                                        defaultValue={today()}
                                        max={today()}
                                        required
                                        disabled={processing}
                                        aria-invalid={Boolean(errors.paid_on)}
                                        aria-describedby={
                                            errors.paid_on
                                                ? 'refund-paid-on-error'
                                                : undefined
                                        }
                                    />
                                    <InputError
                                        id="refund-paid-on-error"
                                        message={errors.paid_on}
                                    />
                                </div>

                                <div className="grid content-start gap-2">
                                    <Label
                                        htmlFor="refund-payment-method"
                                        required
                                    >
                                        Cómo lo regresaste
                                    </Label>
                                    <Select
                                        name="payment_method"
                                        value={paymentMethod}
                                        onValueChange={(value) =>
                                            setPaymentMethod(
                                                value as PaymentMethod,
                                            )
                                        }
                                        required
                                        disabled={processing}
                                    >
                                        <SelectTrigger
                                            id="refund-payment-method"
                                            className="w-full"
                                            aria-invalid={Boolean(
                                                errors.payment_method,
                                            )}
                                            aria-describedby={
                                                errors.payment_method
                                                    ? 'refund-payment-method-error'
                                                    : undefined
                                            }
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {paymentMethods.map((option) => (
                                                <SelectItem
                                                    key={option.value}
                                                    value={option.value}
                                                >
                                                    {option.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError
                                        id="refund-payment-method-error"
                                        message={errors.payment_method}
                                    />
                                </div>

                                <div className="grid content-start gap-2 sm:col-span-2">
                                    <Label htmlFor="refund-reference">
                                        Referencia
                                    </Label>
                                    <Input
                                        id="refund-reference"
                                        name="reference"
                                        maxLength={100}
                                        placeholder="Folio o clave de rastreo"
                                        disabled={processing}
                                        aria-invalid={Boolean(errors.reference)}
                                        aria-describedby={
                                            errors.reference
                                                ? 'refund-reference-error'
                                                : undefined
                                        }
                                    />
                                    <InputError
                                        id="refund-reference-error"
                                        message={errors.reference}
                                    />
                                </div>

                                <div className="min-w-0 sm:col-span-2">
                                    <FileField
                                        id="refund-proof"
                                        name="proof"
                                        label="Comprobante"
                                        accepted={documentFiles}
                                        required={paymentMethod !== 'cash'}
                                        error={errors.proof}
                                        disabled={processing}
                                    />
                                </div>
                            </div>

                            {progress && (
                                <UploadProgress
                                    percentage={progress.percentage ?? 0}
                                />
                            )}
                        </div>

                        <div className="flex flex-col-reverse gap-3 border-t bg-muted/40 px-6 py-4 sm:flex-row sm:items-center sm:justify-end">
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
                                Registrar devolución
                            </Button>
                        </div>
                    </>
                );
            }}
        </Form>
    );
}
