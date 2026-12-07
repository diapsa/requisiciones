import { Form } from '@inertiajs/react';
import { FileUp, HandCoins, TriangleAlert } from 'lucide-react';
import { useState } from 'react';
import { store } from '@/actions/App/Http/Controllers/RequisitionDepositController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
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
import { cn } from '@/lib/utils';
import type { PaymentMethod, PaymentMethodOption } from '@/types';

const acceptedProofTypes = 'application/pdf,image/jpeg,image/png,image/webp';

/**
 * The requester registers a deposit they received from the manager, with its receipt.
 * The amount starts with what is still pending, so the usual case is just picking the file.
 */
export function RegisterDepositDialog({
    requisitionId,
    number,
    pending,
    paymentMethods,
    prominent = false,
}: {
    requisitionId: number;
    number: string;
    pending: number;
    paymentMethods: PaymentMethodOption[];
    prominent?: boolean;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button
                    type="button"
                    variant={prominent ? 'default' : 'outline'}
                    size={prominent ? 'default' : 'sm'}
                >
                    <HandCoins />
                    Registrar depósito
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
                        <DialogTitle>Registrar depósito</DialogTitle>
                        <DialogDescription>
                            {pending > 0
                                ? `${number}: faltan ${formatCurrency(pending.toFixed(2))} por recibir.`
                                : `${number}: ya registraste todo lo autorizado.`}
                        </DialogDescription>
                    </div>
                </DialogHeader>

                <DepositForm
                    requisitionId={requisitionId}
                    pending={pending}
                    paymentMethods={paymentMethods}
                    onCancel={() => setOpen(false)}
                    onSaved={() => setOpen(false)}
                />
            </DialogContent>
        </Dialog>
    );
}

function DepositForm({
    requisitionId,
    pending,
    paymentMethods,
    onCancel,
    onSaved,
}: {
    requisitionId: number;
    pending: number;
    paymentMethods: PaymentMethodOption[];
    onCancel: () => void;
    onSaved: () => void;
}) {
    const [paymentMethod, setPaymentMethod] = useState<PaymentMethod>(
        paymentMethods[0]?.value ?? 'transfer',
    );
    const proofIsRequired = paymentMethod !== 'cash';

    return (
        <Form
            {...store.form(requisitionId)}
            options={{ preserveScroll: true }}
            onSuccess={onSaved}
        >
            {({ processing, errors, progress }) => (
                <>
                    <div className="scrollbar-subtle grid max-h-[calc(100dvh-17rem)] gap-5 overflow-y-auto px-6 py-5 sm:max-h-[calc(100dvh-13rem)]">
                        {errors.requisition && (
                            <p
                                role="alert"
                                className="flex gap-2 rounded-lg border border-destructive/40 bg-destructive/10 px-3 py-2 text-sm text-destructive-foreground"
                            >
                                <TriangleAlert className="mt-0.5 size-4 shrink-0" />
                                {errors.requisition}
                            </p>
                        )}

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid content-start gap-2">
                                <Label htmlFor="deposit-amount">
                                    Importe recibido
                                </Label>
                                <div className="relative">
                                    <span className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-sm text-muted-foreground">
                                        $
                                    </span>
                                    <Input
                                        id="deposit-amount"
                                        name="amount"
                                        type="number"
                                        inputMode="decimal"
                                        min="0.01"
                                        step="0.01"
                                        defaultValue={
                                            pending > 0
                                                ? pending.toFixed(2)
                                                : undefined
                                        }
                                        required
                                        disabled={processing}
                                        aria-invalid={Boolean(errors.amount)}
                                        aria-describedby={
                                            errors.amount
                                                ? 'deposit-amount-error'
                                                : undefined
                                        }
                                        className="pl-6"
                                    />
                                </div>
                                <InputError
                                    id="deposit-amount-error"
                                    message={errors.amount}
                                />
                            </div>

                            <div className="grid content-start gap-2">
                                <Label htmlFor="deposit-paid-on">
                                    Fecha en que lo recibiste
                                </Label>
                                <Input
                                    id="deposit-paid-on"
                                    name="paid_on"
                                    type="date"
                                    defaultValue={today()}
                                    max={today()}
                                    required
                                    disabled={processing}
                                    aria-invalid={Boolean(errors.paid_on)}
                                    aria-describedby={
                                        errors.paid_on
                                            ? 'deposit-paid-on-error'
                                            : undefined
                                    }
                                />
                                <InputError
                                    id="deposit-paid-on-error"
                                    message={errors.paid_on}
                                />
                            </div>

                            <div className="grid content-start gap-2">
                                <Label htmlFor="deposit-payment-method">
                                    Cómo lo recibiste
                                </Label>
                                <Select
                                    name="payment_method"
                                    value={paymentMethod}
                                    onValueChange={(value) =>
                                        setPaymentMethod(value as PaymentMethod)
                                    }
                                    required
                                    disabled={processing}
                                >
                                    <SelectTrigger
                                        id="deposit-payment-method"
                                        className="w-full"
                                        aria-invalid={Boolean(
                                            errors.payment_method,
                                        )}
                                        aria-describedby={
                                            errors.payment_method
                                                ? 'deposit-payment-method-error'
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
                                    id="deposit-payment-method-error"
                                    message={errors.payment_method}
                                />
                            </div>

                            <div className="grid content-start gap-2">
                                <Label htmlFor="deposit-reference">
                                    Referencia{' '}
                                    <span className="font-normal text-muted-foreground">
                                        (opcional)
                                    </span>
                                </Label>
                                <Input
                                    id="deposit-reference"
                                    name="reference"
                                    maxLength={100}
                                    placeholder="Folio o clave de rastreo"
                                    disabled={processing}
                                    aria-invalid={Boolean(errors.reference)}
                                    aria-describedby={
                                        errors.reference
                                            ? 'deposit-reference-error'
                                            : undefined
                                    }
                                />
                                <InputError
                                    id="deposit-reference-error"
                                    message={errors.reference}
                                />
                            </div>

                            <ProofField
                                required={proofIsRequired}
                                error={errors.proof}
                                disabled={processing}
                            />
                        </div>

                        {progress && (
                            <div
                                role="progressbar"
                                aria-label="Subiendo el comprobante"
                                aria-valuemin={0}
                                aria-valuemax={100}
                                aria-valuenow={progress.percentage ?? 0}
                                className="h-1.5 overflow-hidden rounded-full bg-muted"
                            >
                                <div
                                    className="h-full bg-brand-orange transition-[width]"
                                    style={{
                                        width: `${progress.percentage ?? 0}%`,
                                    }}
                                />
                            </div>
                        )}
                    </div>

                    <div className="flex flex-col-reverse gap-3 border-t bg-muted/40 px-6 py-4 sm:flex-row sm:items-center sm:justify-end">
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={onCancel}
                            disabled={processing}
                        >
                            Cancelar
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing && <Spinner />}
                            Registrar depósito
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}

/**
 * A drop area that opens the file picker (or the camera on a phone) and shows the chosen file.
 */
function ProofField({
    required,
    error,
    disabled,
}: {
    required: boolean;
    error?: string;
    disabled: boolean;
}) {
    const [fileName, setFileName] = useState<string | null>(null);

    return (
        <div className="grid content-start gap-2 sm:col-span-2">
            <Label htmlFor="deposit-proof">
                Comprobante{' '}
                {!required && (
                    <span className="font-normal text-muted-foreground">
                        (opcional en efectivo)
                    </span>
                )}
            </Label>
            <label
                className={cn(
                    'flex cursor-pointer items-center gap-3 rounded-lg border border-dashed px-4 py-3 text-sm transition-colors focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/70 hover:bg-muted/50',
                    error && 'border-destructive',
                    disabled && 'pointer-events-none opacity-50',
                )}
            >
                <FileUp className="size-5 shrink-0 text-muted-foreground" />
                <span className="grid min-w-0 flex-1">
                    <span className="font-medium wrap-anywhere">
                        {fileName ?? 'Elige el archivo o toma una foto'}
                    </span>
                    <span className="text-xs text-muted-foreground">
                        {fileName
                            ? 'Toca para cambiarlo'
                            : 'PDF, JPG, PNG o WEBP de hasta 10 MB'}
                    </span>
                </span>
                <input
                    id="deposit-proof"
                    name="proof"
                    type="file"
                    accept={acceptedProofTypes}
                    required={required}
                    disabled={disabled}
                    onChange={(event) =>
                        setFileName(event.target.files?.[0]?.name ?? null)
                    }
                    aria-invalid={Boolean(error)}
                    aria-describedby={error ? 'deposit-proof-error' : undefined}
                    className="sr-only"
                />
            </label>
            <InputError id="deposit-proof-error" message={error} />
        </div>
    );
}
