import { Link } from '@inertiajs/react';
import { Check, Copy } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { NonDeductibleBadge } from '@/components/requisitions/non-deductible-badge';
import { useClipboard } from '@/hooks/use-clipboard';
import { formatCurrency, formatDateRange } from '@/lib/catalogs';
import { show } from '@/routes/requisitions';
import type { PendingDeposit } from '@/types';

/**
 * Approved advances still missing money, with the full CLABE the manager deposits to.
 */
export function PendingDepositsList({
    deposits,
}: {
    deposits: PendingDeposit[];
}) {
    const [copiedText, copy] = useClipboard();

    return (
        <div className="@container overflow-hidden rounded-xl border bg-card shadow-xs">
            <ul aria-label="Anticipos por depositar" className="divide-y">
                {deposits.map((deposit) => {
                    const accountNumber = deposit.bank_account?.account_number;
                    const CopyIcon =
                        accountNumber && copiedText === accountNumber
                            ? Check
                            : Copy;

                    return (
                        <li
                            key={deposit.id}
                            className="grid gap-x-5 gap-y-3 px-4 py-4 text-sm @3xl:grid-cols-[minmax(0,1fr)_14.5rem_8rem_auto] @3xl:items-center @3xl:px-5"
                        >
                            <div className="grid min-w-0 gap-0.5">
                                <p className="truncate font-semibold">
                                    {deposit.requester}
                                </p>
                                <p className="flex min-w-0 items-center gap-1.5">
                                    <span className="truncate font-mono text-xs text-muted-foreground">
                                        {deposit.number}
                                    </span>
                                    {deposit.is_deductible === false && (
                                        <NonDeductibleBadge className="shrink-0" />
                                    )}
                                </p>
                                <p className="truncate text-muted-foreground">
                                    {formatDateRange(
                                        deposit.starts_on,
                                        deposit.ends_on,
                                    )}
                                    {deposit.project &&
                                        ` · ${deposit.project.name}`}
                                </p>
                            </div>

                            {deposit.bank_account && accountNumber ? (
                                <div className="flex items-center justify-between gap-2 rounded-lg bg-muted/60 py-1.5 pr-1.5 pl-3">
                                    <div className="grid min-w-0">
                                        <span className="text-xs text-muted-foreground">
                                            {deposit.bank_account.bank_name}
                                        </span>
                                        <span className="font-mono text-[0.8125rem] whitespace-nowrap">
                                            {accountNumber}
                                        </span>
                                    </div>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        aria-label={`Copiar CLABE de ${deposit.number}`}
                                        onClick={() => copy(accountNumber)}
                                    >
                                        <CopyIcon className="size-4" />
                                    </Button>
                                </div>
                            ) : (
                                <p className="text-muted-foreground">
                                    Sin cuenta
                                </p>
                            )}

                            <div className="flex items-baseline justify-between gap-3 @3xl:grid @3xl:justify-items-end @3xl:gap-0.5">
                                <p className="text-lg font-semibold tracking-tight tabular-nums">
                                    <span className="sr-only">Falta </span>
                                    {formatCurrency(deposit.missing_amount)}
                                </p>
                                {Number(deposit.deposited_amount) > 0 && (
                                    <p className="text-xs text-muted-foreground tabular-nums">
                                        faltan de{' '}
                                        {formatCurrency(
                                            deposit.approved_amount,
                                        )}
                                    </p>
                                )}
                            </div>

                            <Button
                                variant="outline"
                                className="h-11 @3xl:h-9"
                                asChild
                            >
                                <Link href={show(deposit.id)}>Ver</Link>
                            </Button>
                        </li>
                    );
                })}
            </ul>
        </div>
    );
}
