import { Form } from '@inertiajs/react';
import { RequiredMark } from '@/components/ui/label';
import { TriangleAlert } from 'lucide-react';
import { useState } from 'react';
import { show as proof } from '@/actions/App/Http/Controllers/DepositProofController';
import { store } from '@/actions/App/Http/Controllers/RequisitionSettlementController';
import { FileField, UploadProgress } from '@/components/file-field';
import { FileViewer } from '@/components/file-viewer';
import InputError from '@/components/input-error';
import { RegisterRefundDialog } from '@/components/requisitions/register-refund-dialog';
import { RejectRefundDialog } from '@/components/requisitions/reject-refund-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { formatCurrency, formatDate } from '@/lib/catalogs';
import { documentFiles } from '@/lib/files';
import { cn } from '@/lib/utils';
import type {
    PaymentMethod,
    PaymentMethodOption,
    RequisitionSettlement,
    SettlementPayment,
} from '@/types';

const closureDate = new Intl.DateTimeFormat('es-MX', {
    dateStyle: 'medium',
    timeStyle: 'short',
});

/**
 * The balance of the requisition and how it was settled. The requester registers here the leftover they returned, and
 * the manager checks it before closing (docs/reglas-de-negocio.md#saldo-y-cierre).
 */
export function RequisitionSettlementCard({
    requisitionId,
    number,
    requester,
    settlement,
    refundMethods,
    canRejectRefund,
    canClose,
    closed,
    vehiclesMissingKm,
    equipmentOut,
}: {
    requisitionId: number;
    number: string;
    requester: string | null;
    settlement: RequisitionSettlement;
    /** Only for the requester while they have a leftover to return. */
    refundMethods: PaymentMethodOption[] | null;
    canRejectRefund: boolean;
    canClose: boolean;
    closed: boolean;
    /** Vehicles that left and still miss a reading of the destination or of the return. */
    vehiclesMissingKm: string[];
    /** Equipment that left and has not come back. */
    equipmentOut: string[];
}) {
    const pending = settlement.pending_balance;
    const hasBalance = pending !== '0.00';
    const amount = formatCurrency(pending.replace(/^-/, ''));
    const pendingLabel = !hasBalance
        ? 'Sin saldo pendiente'
        : pending.startsWith('-')
          ? 'Reembolso pendiente'
          : 'Sobrante pendiente';
    const refundToReview = settlement.payments.find(
        (payment) => payment.is_under_review,
    );

    return (
        <Card
            className={cn(
                refundMethods && 'border-brand-orange/50 bg-brand-orange/5',
            )}
        >
            <CardHeader className="flex-row flex-wrap items-center justify-between gap-3">
                <h2 className="font-semibold">Liquidación</h2>
                {canClose && (
                    <CloseSettlementDialog
                        key={pending}
                        requisitionId={requisitionId}
                        pending={pending}
                        refundToReview={refundToReview}
                        requester={requester}
                        vehiclesMissingKm={vehiclesMissingKm}
                        equipmentOut={equipmentOut}
                    />
                )}
            </CardHeader>
            <CardContent className="grid gap-4">
                <dl className="grid gap-4 text-sm sm:grid-cols-3">
                    <div>
                        <dt className="text-muted-foreground">
                            Anticipos recibidos
                        </dt>
                        <dd className="font-medium tabular-nums">
                            {formatCurrency(settlement.advances)}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground">
                            Gastos aprobados
                        </dt>
                        <dd className="font-medium tabular-nums">
                            {formatCurrency(settlement.approved_expenses)}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground">
                            {pendingLabel}
                        </dt>
                        <dd className="font-medium tabular-nums">{amount}</dd>
                    </div>
                </dl>
                {settlement.blocker && (
                    <p className="text-sm text-muted-foreground">
                        {settlement.blocker}
                    </p>
                )}
                {refundMethods && (
                    <div className="flex flex-col gap-3 rounded-lg border border-dashed bg-background px-4 py-4 text-sm sm:flex-row sm:items-center sm:justify-between sm:gap-6">
                        <p className="text-muted-foreground">
                            Si ya comprobaste todos tus gastos, regresa{' '}
                            <span className="font-medium text-foreground">
                                {amount}
                            </span>{' '}
                            a DIAPSA y registra aquí la devolución con su
                            comprobante. Si se te va a descontar de nómina, lo
                            registra el gerente.
                        </p>
                        <RegisterRefundDialog
                            requisitionId={requisitionId}
                            number={number}
                            pending={pending}
                            paymentMethods={refundMethods}
                        />
                    </div>
                )}
                {canClose && hasBalance && !pending.startsWith('-') && (
                    <p className="text-sm text-muted-foreground">
                        Falta que el solicitante registre la devolución. Si te
                        la entregó en efectivo o se le descuenta de nómina,
                        regístrala tú al cerrar.
                    </p>
                )}
                {refundToReview && (
                    <p className="text-sm text-muted-foreground">
                        {canRejectRefund
                            ? 'Antes de cerrar, revisa el comprobante y que el dinero haya llegado. Si algo está mal, rechaza la devolución.'
                            : 'La devolución ya está registrada. Falta que el gerente la revise y cierre la requisición.'}
                    </p>
                )}
                {settlement.payments.length > 0 && (
                    <ul
                        aria-label="Movimientos de liquidación"
                        className="divide-y rounded-md border"
                    >
                        {settlement.payments.map((payment) => (
                            <SettlementPaymentRow
                                key={payment.id}
                                requisitionId={requisitionId}
                                payment={payment}
                                canReject={canRejectRefund}
                            />
                        ))}
                    </ul>
                )}
                {closed && (
                    <p className="text-sm text-muted-foreground">
                        Requisición cerrada
                        {settlement.closed_at &&
                            ` el ${closureDate.format(new Date(settlement.closed_at))}`}
                        {settlement.closed_by && ` por ${settlement.closed_by}`}
                        .
                    </p>
                )}
            </CardContent>
        </Card>
    );
}

/**
 * One movement of the settlement, with its receipt. A refund says whether it is waiting to be checked or why it was
 * rejected.
 */
function SettlementPaymentRow({
    requisitionId,
    payment,
    canReject,
}: {
    requisitionId: number;
    payment: SettlementPayment;
    canReject: boolean;
}) {
    return (
        <li className="grid gap-3 p-3 text-sm">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div className="grid gap-0.5">
                    <p className="flex flex-wrap items-center gap-2 font-medium">
                        <span
                            className={cn(
                                payment.rejection &&
                                    'text-muted-foreground line-through',
                            )}
                        >
                            {payment.type_label} ·{' '}
                            {formatCurrency(payment.amount)}
                        </span>
                        {payment.is_under_review && (
                            <Badge
                                variant="outline"
                                className="border-transparent bg-amber-500/10 text-amber-700 dark:bg-amber-400/15 dark:text-amber-300"
                            >
                                Por revisar
                            </Badge>
                        )}
                        {payment.rejection && (
                            <Badge
                                variant="outline"
                                className="border-transparent bg-red-500/10 text-red-700 dark:bg-red-400/15 dark:text-red-300"
                            >
                                Rechazada
                            </Badge>
                        )}
                    </p>
                    <p className="wrap-anywhere text-muted-foreground">
                        {formatDate(payment.paid_on)} ·{' '}
                        {payment.payment_method_label}
                        {payment.reference && ` · ${payment.reference}`}
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    {payment.has_proof && (
                        <FileViewer
                            url={proof.url([requisitionId, payment.id])}
                            title={`${payment.type_label} · ${formatCurrency(payment.amount)}`}
                        >
                            <Button type="button" size="sm" variant="outline">
                                Ver comprobante
                            </Button>
                        </FileViewer>
                    )}
                    {canReject && payment.is_under_review && (
                        <RejectRefundDialog
                            requisitionId={requisitionId}
                            paymentId={payment.id}
                            amount={payment.amount}
                        />
                    )}
                </div>
            </div>
            {payment.rejection && (
                <p className="rounded-md bg-muted px-3 py-2 whitespace-pre-line">
                    {payment.rejection.rejected_by &&
                        `${payment.rejection.rejected_by}: `}
                    {payment.rejection.reason}
                </p>
            )}
        </li>
    );
}

const fieldClass = 'grid gap-1.5 text-sm font-medium';
const selectClass =
    'h-9 rounded-md border border-input bg-background px-3 font-normal';

function CloseSettlementDialog({
    requisitionId,
    pending,
    refundToReview,
    requester,
    vehiclesMissingKm,
    equipmentOut,
}: {
    requisitionId: number;
    pending: string;
    refundToReview?: SettlementPayment;
    requester: string | null;
    vehiclesMissingKm: string[];
    equipmentOut: string[];
}) {
    const hasBalance = pending !== '0.00';
    const isReimbursement = pending.startsWith('-');
    const [type, setType] = useState<'refund' | 'payroll_deduction'>('refund');
    const [method, setMethod] = useState<PaymentMethod | ''>('');
    const payroll = !isReimbursement && type === 'payroll_deduction';
    const needsProof = payroll || method === 'transfer' || method === 'card';
    const action = hasBalance
        ? 'Registrar liquidación y cerrar'
        : 'Cerrar requisición';

    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button type="button">{action}</Button>
            </DialogTrigger>
            <DialogContent
                keepOpenOnOutsideClick
                className="scrollbar-subtle max-h-[90vh] overflow-y-auto sm:max-w-lg"
            >
                <DialogHeader>
                    <DialogTitle>{action}</DialogTitle>
                    <DialogDescription>
                        {hasBalance
                            ? `Confirma el movimiento de ${formatCurrency(pending.replace(/^-/, ''))} que ya se realizó.`
                            : refundToReview
                              ? `Confirma que DIAPSA ya recibió ${formatCurrency(refundToReview.amount)} que regresó ${requester ?? 'el solicitante'}. Al cerrar ya no se podrá rechazar.`
                              : 'El saldo está cuadrado. Confirma el cierre de la requisición.'}
                    </DialogDescription>
                </DialogHeader>

                {vehiclesMissingKm.length > 0 && (
                    <p className="flex gap-2 rounded-xl border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-sm text-amber-900 dark:text-amber-100">
                        <TriangleAlert className="mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-400" />
                        <span>
                            Faltan kilometrajes del viaje de{' '}
                            {vehiclesMissingKm.join(', ')}. Si cierras ahora, ya
                            no se podrán registrar.
                        </span>
                    </p>
                )}

                {equipmentOut.length > 0 && (
                    <p className="flex gap-2 rounded-xl border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-sm text-amber-900 dark:text-amber-100">
                        <TriangleAlert className="mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-400" />
                        <span>
                            Todavía no regresan: {equipmentOut.join(', ')}. La
                            devolución se puede registrar después de cerrar.
                        </span>
                    </p>
                )}

                <Form
                    {...store.form(requisitionId)}
                    options={{ preserveScroll: true }}
                    className="grid gap-4"
                >
                    {({ processing, errors, progress }) => (
                        <>
                            <input
                                type="hidden"
                                name="expected_balance"
                                value={pending}
                            />
                            <InputError
                                role="alert"
                                message={errors.expected_balance}
                            />
                            <InputError
                                role="alert"
                                message={errors.settlement}
                            />
                            {hasBalance && (
                                <>
                                    {isReimbursement ? (
                                        <input
                                            type="hidden"
                                            name="type"
                                            value="reimbursement"
                                        />
                                    ) : (
                                        <label className={fieldClass}>
                                            <span>
                                                Tipo de movimiento
                                                <RequiredMark />
                                            </span>
                                            <select
                                                name="type"
                                                className={selectClass}
                                                value={type}
                                                onChange={(event) =>
                                                    setType(
                                                        event.target.value ===
                                                            'payroll_deduction'
                                                            ? 'payroll_deduction'
                                                            : 'refund',
                                                    )
                                                }
                                            >
                                                <option value="refund">
                                                    Devolución del sobrante
                                                </option>
                                                <option value="payroll_deduction">
                                                    Descuento de nómina
                                                </option>
                                            </select>
                                        </label>
                                    )}
                                    <InputError
                                        role="alert"
                                        message={errors.type}
                                    />
                                    <label className={fieldClass}>
                                        <span>
                                            Fecha del movimiento
                                            <RequiredMark />
                                        </span>
                                        <Input
                                            type="date"
                                            name="paid_on"
                                            required
                                        />
                                    </label>
                                    <InputError
                                        role="alert"
                                        message={errors.paid_on}
                                    />
                                    {!payroll && (
                                        <label className={fieldClass}>
                                            <span>
                                                Forma de pago
                                                <RequiredMark />
                                            </span>
                                            <select
                                                name="payment_method"
                                                className={selectClass}
                                                value={method}
                                                onChange={(event) =>
                                                    setMethod(
                                                        event.target.value as
                                                            | PaymentMethod
                                                            | '',
                                                    )
                                                }
                                                required
                                            >
                                                <option value="">
                                                    Selecciona una opción
                                                </option>
                                                <option value="transfer">
                                                    Transferencia
                                                </option>
                                                <option value="cash">
                                                    Efectivo
                                                </option>
                                                <option value="card">
                                                    Depósito a tarjeta
                                                </option>
                                            </select>
                                        </label>
                                    )}
                                    <InputError
                                        role="alert"
                                        message={errors.payment_method}
                                    />
                                    <label className={fieldClass}>
                                        Referencia
                                        <Input
                                            name="reference"
                                            maxLength={100}
                                        />
                                    </label>
                                    <InputError
                                        role="alert"
                                        message={errors.reference}
                                    />
                                    <FileField
                                        id="settlement-proof"
                                        name="proof"
                                        label="Comprobante"
                                        accepted={documentFiles}
                                        required={needsProof}
                                        error={errors.proof}
                                        disabled={processing}
                                    />
                                    {progress && (
                                        <UploadProgress
                                            percentage={
                                                progress.percentage ?? 0
                                            }
                                        />
                                    )}
                                </>
                            )}
                            {!hasBalance && (
                                <InputError
                                    role="alert"
                                    message={errors.type}
                                />
                            )}
                            <Button
                                type="submit"
                                className="justify-self-end"
                                disabled={processing}
                            >
                                {processing && <Spinner />}
                                {action}
                            </Button>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
