import { Link } from '@inertiajs/react';
import { Check, Copy } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useClipboard } from '@/hooks/use-clipboard';
import { formatCurrency, formatDate } from '@/lib/catalogs';
import { show } from '@/routes/requisitions';
import type { PendingDeposit } from '@/types';

/**
 * Approved advances still missing money, with the full CLABE the manager deposits to.
 */
export function PendingDepositsTable({
    deposits,
}: {
    deposits: PendingDeposit[];
}) {
    const [copiedText, copy] = useClipboard();

    return (
        <div className="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
            <table
                aria-label="Anticipos por depositar"
                className="w-full text-sm"
            >
                <thead className="bg-muted/50 text-left text-xs tracking-wide text-muted-foreground uppercase">
                    <tr>
                        <th scope="col" className="px-4 py-3 font-medium">
                            Folio
                        </th>
                        <th scope="col" className="px-4 py-3 font-medium">
                            Solicitante
                        </th>
                        <th scope="col" className="px-4 py-3 font-medium">
                            Cuenta
                        </th>
                        <th
                            scope="col"
                            className="px-4 py-3 text-right font-medium"
                        >
                            Depositado
                        </th>
                        <th
                            scope="col"
                            className="px-4 py-3 text-right font-medium"
                        >
                            Falta
                        </th>
                        <th scope="col" className="w-px px-4 py-3">
                            <span className="sr-only">Acciones</span>
                        </th>
                    </tr>
                </thead>
                <tbody className="divide-y divide-sidebar-border/70 dark:divide-sidebar-border">
                    {deposits.map((deposit) => {
                        const accountNumber =
                            deposit.bank_account?.account_number;
                        const CopyIcon =
                            accountNumber && copiedText === accountNumber
                                ? Check
                                : Copy;

                        return (
                            <tr key={deposit.id} className="hover:bg-muted/40">
                                <td className="px-4 py-3 font-mono font-medium whitespace-nowrap">
                                    {deposit.number}
                                </td>
                                <td className="px-4 py-3">
                                    <div className="whitespace-nowrap">
                                        {deposit.requester ?? '—'}
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {formatDate(deposit.starts_on)} –{' '}
                                        {formatDate(deposit.ends_on)}
                                        {deposit.project &&
                                            ` · ${deposit.project.name}`}
                                    </div>
                                </td>
                                <td className="px-4 py-3">
                                    {deposit.bank_account && accountNumber ? (
                                        <div className="flex items-center gap-1">
                                            <div>
                                                <div className="font-mono whitespace-nowrap">
                                                    {accountNumber}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    {
                                                        deposit.bank_account
                                                            .bank_name
                                                    }
                                                </div>
                                            </div>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                className="size-8"
                                                aria-label={`Copiar CLABE de ${deposit.number}`}
                                                onClick={() =>
                                                    copy(accountNumber)
                                                }
                                            >
                                                <CopyIcon className="size-4" />
                                            </Button>
                                        </div>
                                    ) : (
                                        <span className="text-muted-foreground">
                                            Sin cuenta
                                        </span>
                                    )}
                                </td>
                                <td className="px-4 py-3 text-right whitespace-nowrap tabular-nums">
                                    <div>
                                        {formatCurrency(
                                            deposit.deposited_amount,
                                        )}
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        de{' '}
                                        {formatCurrency(
                                            deposit.approved_amount,
                                        )}
                                    </div>
                                </td>
                                <td className="px-4 py-3 text-right font-semibold whitespace-nowrap tabular-nums">
                                    {formatCurrency(deposit.missing_amount)}
                                </td>
                                <td className="px-4 py-2">
                                    <Button size="sm" variant="outline" asChild>
                                        <Link href={show(deposit.id)}>Ver</Link>
                                    </Button>
                                </td>
                            </tr>
                        );
                    })}
                </tbody>
            </table>
        </div>
    );
}
