import { FileText, HandCoins } from 'lucide-react';
import { show as proof } from '@/actions/App/Http/Controllers/DepositProofController';
import { FileViewer } from '@/components/file-viewer';
import { RegisterDepositDialog } from '@/components/requisitions/register-deposit-dialog';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { formatCurrency, formatDate } from '@/lib/catalogs';
import { cn } from '@/lib/utils';
import type { PaymentMethodOption, RequisitionDeposit } from '@/types';

/**
 * The advance of an authorized requisition: how much was authorized, how much the requester registered as
 * received and each deposit with its receipt. Highlighted while the requester still has to register the first one.
 */
export function RequisitionDepositsCard({
    requisitionId,
    number,
    total,
    deposited,
    deposits,
    paymentMethods,
}: {
    requisitionId: number;
    number: string;
    total: string;
    deposited: string;
    deposits: RequisitionDeposit[];
    paymentMethods: PaymentMethodOption[] | null;
}) {
    const authorized = Number(total);
    const received = Number(deposited);
    const pending = Math.max(authorized - received, 0);
    const receivedPercentage =
        authorized > 0 ? Math.min((received / authorized) * 100, 100) : 0;
    const isWaitingForFirstDeposit =
        paymentMethods !== null && deposits.length === 0;

    return (
        <Card
            className={cn(
                isWaitingForFirstDeposit &&
                    'border-brand-orange/50 bg-brand-orange/5',
            )}
        >
            <CardHeader className="flex-row flex-wrap items-center justify-between gap-3">
                <h2 className="font-semibold">Anticipo</h2>
                {paymentMethods && deposits.length > 0 && (
                    <RegisterDepositDialog
                        requisitionId={requisitionId}
                        number={number}
                        pending={pending}
                        paymentMethods={paymentMethods}
                    />
                )}
            </CardHeader>
            <CardContent className="grid gap-5">
                <dl className="grid gap-4 text-sm sm:grid-cols-3">
                    <Amount label="Autorizado" amount={total} />
                    <Amount label="Recibido" amount={deposited} />
                    <Amount
                        label="Por recibir"
                        amount={pending.toFixed(2)}
                        muted={pending === 0}
                    />
                </dl>

                <div
                    role="progressbar"
                    aria-label="Anticipo recibido"
                    aria-valuemin={0}
                    aria-valuemax={100}
                    aria-valuenow={Math.round(receivedPercentage)}
                    className="h-2 overflow-hidden rounded-full bg-muted"
                >
                    <div
                        className="h-full rounded-full bg-emerald-500 transition-[width]"
                        style={{ width: `${receivedPercentage}%` }}
                    />
                </div>

                {received > authorized && (
                    <p className="text-sm text-amber-700 dark:text-amber-300">
                        Se registraron{' '}
                        {formatCurrency((received - authorized).toFixed(2))} más
                        de lo autorizado; se aclara en la comprobación.
                    </p>
                )}

                {deposits.length === 0 ? (
                    <div className="flex flex-col items-center gap-3 rounded-lg border border-dashed bg-background px-4 py-6 text-center text-sm">
                        <span className="flex size-10 items-center justify-center rounded-full bg-brand-orange/15 text-brand-navy dark:text-brand-orange">
                            <HandCoins className="size-5" />
                        </span>
                        {paymentMethods ? (
                            <>
                                <p className="max-w-md text-muted-foreground">
                                    Tu requisición ya está autorizada. Cuando
                                    recibas el depósito, regístralo aquí con su
                                    comprobante.
                                </p>
                                <RegisterDepositDialog
                                    requisitionId={requisitionId}
                                    number={number}
                                    pending={pending}
                                    paymentMethods={paymentMethods}
                                    prominent
                                />
                            </>
                        ) : (
                            <p className="text-muted-foreground">
                                El solicitante todavía no registra el depósito.
                            </p>
                        )}
                    </div>
                ) : (
                    <ul
                        aria-label="Depósitos"
                        className="divide-y rounded-lg border"
                    >
                        {deposits.map((deposit) => (
                            <li
                                key={deposit.id}
                                className="flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-3 text-sm"
                            >
                                <div className="grid min-w-0 flex-1 gap-0.5">
                                    <p className="font-medium">
                                        {formatDate(deposit.paid_on)} ·{' '}
                                        {deposit.payment_method_label}
                                    </p>
                                    {deposit.reference && (
                                        <p className="text-xs wrap-anywhere text-muted-foreground">
                                            Referencia {deposit.reference}
                                        </p>
                                    )}
                                </div>
                                {deposit.has_proof && (
                                    <FileViewer
                                        url={proof.url({
                                            requisition: requisitionId,
                                            payment: deposit.id,
                                        })}
                                        title={`Depósito del ${formatDate(deposit.paid_on)} · ${formatCurrency(deposit.amount)}`}
                                    >
                                        <button
                                            type="button"
                                            className="inline-flex items-center gap-1.5 text-sm font-medium text-brand-navy underline-offset-4 hover:underline dark:text-brand-orange"
                                        >
                                            <FileText className="size-4" />
                                            Ver comprobante
                                        </button>
                                    </FileViewer>
                                )}
                                <p className="w-28 text-right font-semibold tabular-nums">
                                    {formatCurrency(deposit.amount)}
                                </p>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}

function Amount({
    label,
    amount,
    muted = false,
}: {
    label: string;
    amount: string;
    muted?: boolean;
}) {
    return (
        <div className="grid gap-1">
            <dt className="text-muted-foreground">{label}</dt>
            <dd
                className={cn(
                    'text-lg font-semibold tabular-nums',
                    muted && 'text-muted-foreground',
                )}
            >
                {formatCurrency(amount)}
            </dd>
        </div>
    );
}
