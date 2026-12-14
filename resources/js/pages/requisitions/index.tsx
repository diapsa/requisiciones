import { Head, Link, usePage } from '@inertiajs/react';
import { ClipboardList, Plus, SearchX } from 'lucide-react';
import { useState } from 'react';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { AssignedVehicleInspections } from '@/components/requisitions/assigned-vehicle-inspections';
import { MissingBankAccountNotice } from '@/components/requisitions/missing-bank-account-notice';
import { PendingVehicleArrivals } from '@/components/requisitions/pending-vehicle-arrivals';
import { RequisitionFilters } from '@/components/requisitions/requisition-filters';
import { RequisitionFormDialog } from '@/components/requisitions/requisition-form-dialog';
import { RequisitionList } from '@/components/requisitions/requisition-list';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/requisitions';
import type {
    AssignedVehicleInspection,
    PendingVehicleArrival,
    RequisitionFilterOptions,
    RequisitionFilters as Filters,
    RequisitionFormOptions,
    RequisitionListItem,
    RequisitionScope,
    RequisitionScopeOption,
    RequisitionStatusOption,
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

/**
 * The requisitions list. "Nueva requisición" in the panel comes here with `new=1` to open the form right away.
 */
export default function RequisitionsIndex({
    requisitions,
    scope,
    scopes,
    filters,
    filterOptions,
    statuses,
    formOptions,
    assignedInspections,
    pendingArrivals,
}: {
    requisitions: {
        data: RequisitionListItem[];
        prev_page_url: string | null;
        next_page_url: string | null;
        from: number | null;
        to: number | null;
        total: number;
    };
    scope: RequisitionScope;
    scopes: RequisitionScopeOption[];
    filters: Filters;
    filterOptions: RequisitionFilterOptions;
    statuses: RequisitionStatusOption[];
    formOptions: RequisitionFormOptions;
    assignedInspections: AssignedVehicleInspection[];
    pendingArrivals: PendingVehicleArrival[];
}) {
    const hasBankAccount = formOptions.bankAccounts.length > 0;
    const { url } = usePage();
    const [isFormOpen, setIsFormOpen] = useState(
        hasBankAccount && url.includes('new=1'),
    );
    const texts = scopeTexts[scope];
    const isFiltered = Object.entries(filters).some(([key, value]) =>
        key === 'search' ? value !== '' : value !== null,
    );
    const isEmpty = requisitions.data.length === 0;

    return (
        <>
            <Head title={texts.title} />

            <div className="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader title={texts.title} description={texts.description}>
                    <Button
                        type="button"
                        size="lg"
                        onClick={() => setIsFormOpen(true)}
                        disabled={!hasBankAccount}
                        aria-haspopup="dialog"
                    >
                        <Plus />
                        Nueva requisición
                    </Button>
                </PageHeader>

                {!hasBankAccount && <MissingBankAccountNotice />}

                {assignedInspections.length > 0 && (
                    <AssignedVehicleInspections
                        inspections={assignedInspections}
                    />
                )}

                {pendingArrivals.length > 0 && (
                    <PendingVehicleArrivals arrivals={pendingArrivals} />
                )}

                {(!isEmpty || isFiltered || scopes.length > 1) && (
                    <RequisitionFilters
                        scope={scope}
                        scopes={scopes}
                        filters={filters}
                        filterOptions={filterOptions}
                        statuses={statuses}
                    />
                )}

                <p aria-live="polite" className="sr-only">
                    {requisitions.total === 1
                        ? '1 requisición encontrada'
                        : `${requisitions.total} requisiciones encontradas`}
                </p>

                {!isEmpty && (
                    <RequisitionList
                        label={texts.title}
                        requisitions={requisitions.data}
                        showsRequester={scope !== 'own'}
                        showsPdf
                    />
                )}

                {isEmpty && isFiltered && (
                    <EmptyState
                        icon={SearchX}
                        title="Ninguna requisición coincide"
                        description="Prueba con otra búsqueda o con menos filtros."
                    >
                        <Button asChild variant="outline">
                            <Link href={index({ query: { scope } })}>
                                Quitar los filtros
                            </Link>
                        </Button>
                    </EmptyState>
                )}

                {isEmpty && !isFiltered && (
                    <EmptyState
                        icon={ClipboardList}
                        title={texts.empty}
                        description={
                            scope === 'own'
                                ? 'Cuando crees una, aquí verás su folio, su estado y el total.'
                                : undefined
                        }
                    >
                        {scope === 'own' && hasBankAccount && (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setIsFormOpen(true)}
                                aria-haspopup="dialog"
                            >
                                <Plus />
                                Crear la primera
                            </Button>
                        )}
                    </EmptyState>
                )}

                <Pagination
                    label="Páginas de requisiciones"
                    previous={requisitions.prev_page_url}
                    next={requisitions.next_page_url}
                    from={requisitions.from}
                    to={requisitions.to}
                    total={requisitions.total}
                />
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
