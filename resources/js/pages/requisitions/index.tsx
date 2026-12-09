import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import { AssignedVehicleInspections } from '@/components/requisitions/assigned-vehicle-inspections';
import { MissingBankAccountNotice } from '@/components/requisitions/missing-bank-account-notice';
import { RequisitionFormDialog } from '@/components/requisitions/requisition-form-dialog';
import { RequisitionStatusBadge } from '@/components/requisitions/requisition-status-badge';
import { Button } from '@/components/ui/button';
import { formatCurrency, formatDate } from '@/lib/catalogs';
import { cn } from '@/lib/utils';
import { index, show } from '@/routes/requisitions';
import type {
    AssignedVehicleInspection,
    RequisitionFormOptions,
    RequisitionListItem,
    RequisitionScope,
    RequisitionScopeOption,
} from '@/types';

/**
 * Title, description and empty message of each scope.
 */
const scopeTexts: Record<
    RequisitionScope,
    { title: string; description: string; empty: string }
> = {
    own: {
        title: 'Mis requisiciones',
        description: 'Tus solicitudes de viáticos y en qué etapa va cada una.',
        empty: 'Todavía no tienes requisiciones.',
    },
    all: {
        title: 'Todas las requisiciones',
        description: 'Las solicitudes de viáticos de toda la empresa.',
        empty: 'Todavía no hay requisiciones.',
    },
};

export default function RequisitionsIndex({
    requisitions,
    scope,
    scopes,
    formOptions,
    assignedInspections,
}: {
    requisitions: RequisitionListItem[];
    scope: RequisitionScope;
    scopes: RequisitionScopeOption[];
    formOptions: RequisitionFormOptions;
    assignedInspections: AssignedVehicleInspection[];
}) {
    const [isFormOpen, setIsFormOpen] = useState(false);
    const hasBankAccount = formOptions.bankAccounts.length > 0;
    const texts = scopeTexts[scope];
    const showsRequester = scope !== 'own';

    return (
        <>
            <Head title={texts.title} />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <header className="flex flex-wrap items-center justify-between gap-4">
                    <div className="border-l-4 border-brand-orange pl-3">
                        <h2 className="text-xl font-semibold tracking-tight">
                            {texts.title}
                        </h2>
                        <p className="text-sm text-muted-foreground">
                            {texts.description}
                        </p>
                    </div>
                    <Button
                        type="button"
                        onClick={() => setIsFormOpen(true)}
                        disabled={!hasBankAccount}
                        aria-haspopup="dialog"
                    >
                        <Plus />
                        Nueva requisición
                    </Button>
                </header>

                {scopes.length > 1 && (
                    <nav
                        aria-label="Qué requisiciones ver"
                        className="inline-flex w-fit rounded-lg border bg-muted/40 p-1"
                    >
                        {scopes.map((option) => (
                            <Link
                                key={option.value}
                                href={index({ query: { scope: option.value } })}
                                preserveScroll
                                aria-current={
                                    option.value === scope ? 'page' : undefined
                                }
                                className={cn(
                                    'rounded-md px-3 py-1.5 text-sm font-medium text-muted-foreground transition-colors hover:text-foreground',
                                    option.value === scope &&
                                        'bg-background text-foreground shadow-sm',
                                )}
                            >
                                {option.label}
                            </Link>
                        ))}
                    </nav>
                )}

                {assignedInspections.length > 0 && (
                    <AssignedVehicleInspections
                        inspections={assignedInspections}
                    />
                )}

                {!hasBankAccount && <MissingBankAccountNotice />}

                {requisitions.length === 0 ? (
                    <div className="flex flex-col items-center gap-2 rounded-xl border border-dashed border-sidebar-border/70 px-4 py-12 text-center dark:border-sidebar-border">
                        <p className="font-medium">{texts.empty}</p>
                        {scope === 'own' && (
                            <>
                                <p className="text-sm text-muted-foreground">
                                    Cuando crees una, aquí verás su folio, su
                                    estado y el total.
                                </p>
                                {hasBankAccount && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        className="mt-2"
                                        onClick={() => setIsFormOpen(true)}
                                        aria-haspopup="dialog"
                                    >
                                        <Plus />
                                        Crear la primera
                                    </Button>
                                )}
                            </>
                        )}
                    </div>
                ) : (
                    <div className="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                        <table
                            aria-label={texts.title}
                            className="w-full text-sm"
                        >
                            <thead className="bg-muted/50 text-left text-xs tracking-wide text-muted-foreground uppercase">
                                <tr>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 font-medium"
                                    >
                                        Folio
                                    </th>
                                    {showsRequester && (
                                        <th
                                            scope="col"
                                            className="px-4 py-3 font-medium"
                                        >
                                            Solicitante
                                        </th>
                                    )}
                                    <th
                                        scope="col"
                                        className="px-4 py-3 font-medium"
                                    >
                                        Servicio
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 font-medium"
                                    >
                                        Fechas
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 font-medium"
                                    >
                                        Estado
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 text-right font-medium"
                                    >
                                        Total
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-sidebar-border/70 dark:divide-sidebar-border">
                                {requisitions.map((requisition) => (
                                    <tr
                                        key={requisition.id}
                                        className="hover:bg-muted/40"
                                    >
                                        <td className="px-4 py-3">
                                            <Link
                                                href={show(requisition)}
                                                className="font-mono font-medium wrap-anywhere underline-offset-4 hover:underline"
                                            >
                                                {requisition.number}
                                            </Link>
                                        </td>
                                        {showsRequester && (
                                            <td className="px-4 py-3 whitespace-nowrap">
                                                {requisition.requester ?? '—'}
                                            </td>
                                        )}
                                        <td className="max-w-md px-4 py-3">
                                            <div className="truncate">
                                                {
                                                    requisition.service_description
                                                }
                                            </div>
                                            {requisition.project && (
                                                <div className="truncate text-xs text-muted-foreground">
                                                    {requisition.project.name}
                                                </div>
                                            )}
                                        </td>
                                        <td className="px-4 py-3 whitespace-nowrap tabular-nums">
                                            {formatDate(requisition.starts_on)}{' '}
                                            – {formatDate(requisition.ends_on)}
                                        </td>
                                        <td className="px-4 py-3">
                                            <RequisitionStatusBadge
                                                status={requisition.status}
                                                label={requisition.status_label}
                                            />
                                        </td>
                                        <td className="px-4 py-3 text-right whitespace-nowrap tabular-nums">
                                            {formatCurrency(requisition.total)}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            <RequisitionFormDialog
                open={isFormOpen}
                onOpenChange={setIsFormOpen}
                options={formOptions}
            />
        </>
    );
}

RequisitionsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Requisiciones',
            href: index(),
        },
    ],
};
