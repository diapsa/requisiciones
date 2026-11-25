import { Link, usePage } from '@inertiajs/react';
import { TriangleAlert } from 'lucide-react';
import { index as bankAccountsIndex } from '@/routes/bank-accounts';

/**
 * A requisition needs an active bank account for the deposit. Whoever manages the catalogs
 * can register it right away; everyone else has to ask the administrator.
 */
export function MissingBankAccountNotice() {
    const { auth } = usePage().props;
    const canManageCatalogs = auth.permissions.includes('manage catalogs');

    return (
        <p className="flex gap-2 rounded-xl border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-sm text-amber-900 dark:text-amber-100">
            <TriangleAlert className="mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-400" />
            <span>
                Para crear una requisición se necesita una cuenta bancaria
                activa donde recibir el depósito.{' '}
                {canManageCatalogs ? (
                    <>
                        Regístrala en{' '}
                        <Link
                            href={bankAccountsIndex()}
                            className="font-medium underline underline-offset-4"
                        >
                            Cuentas bancarias
                        </Link>{' '}
                        y vuelve aquí.
                    </>
                ) : (
                    'Pídele al administrador que la registre.'
                )}
            </span>
        </p>
    );
}
