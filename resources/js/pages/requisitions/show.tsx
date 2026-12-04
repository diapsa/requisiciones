import { Head, setLayoutProps } from '@inertiajs/react';
import { Pencil } from 'lucide-react';
import { useState } from 'react';
import { destroy } from '@/actions/App/Http/Controllers/RequisitionController';
import { DeleteCatalogItemDialog } from '@/components/delete-catalog-item-dialog';
import { RequisitionApprovalsCard } from '@/components/requisitions/requisition-approvals-card';
import { RequisitionDecisionCard } from '@/components/requisitions/requisition-decision-card';
import { RequisitionDepositsCard } from '@/components/requisitions/requisition-deposits-card';
import { RequisitionExpenseReportsCard } from '@/components/requisitions/requisition-expense-reports-card';
import { RequisitionSettlementCard } from '@/components/requisitions/requisition-settlement-card';
import { RequisitionFormDialog } from '@/components/requisitions/requisition-form-dialog';
import { RequisitionItemsCard } from '@/components/requisitions/requisition-items-card';
import { RequisitionStatusBadge } from '@/components/requisitions/requisition-status-badge';
import { RequisitionVehicleInspectionsCard } from '@/components/requisitions/requisition-vehicle-inspections-card';
import { SubmitRequisitionDialog } from '@/components/requisitions/submit-requisition-dialog';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { formatCurrency, formatDate } from '@/lib/catalogs';
import { index, show } from '@/routes/requisitions';
import type {
    ExpenseReportSummary,
    PaymentMethodOption,
    RequisitionApproval,
    RequisitionDeposit,
    RequisitionDetail,
    RequisitionFormOptions,
    RequisitionFormValues,
    RequisitionItem,
    RequisitionSettlement,
    RequisitionItemFormOptions,
    RequisitionVehicleInspection,
    VehicleInspectionOptions,
} from '@/types';

const millisecondsPerDay = 24 * 60 * 60 * 1000;

/**
 * From authorization on, the requisition has an advance to follow.
 */
const statusesWithAdvance: RequisitionDetail['status'][] = [
    'approved',
    'advance_received',
    'closed',
];

/**
 * Days of the service, counting the first and the last ("YYYY-MM-DD" dates, read as UTC so the time zone cannot shift them).
 */
function serviceDays(startsOn: string, endsOn: string): number {
    const start = Date.parse(`${startsOn}T00:00:00Z`);
    const end = Date.parse(`${endsOn}T00:00:00Z`);

    return Math.round((end - start) / millisecondsPerDay) + 1;
}

export default function RequisitionsShow({
    requisition,
    items,
    deposits,
    expenseReports,
    settlement,
    approvals,
    vehicleInspections,
    inspectionOptions,
    pendingStage,
    can,
    paymentMethods,
    editForm,
    itemForm,
}: {
    requisition: RequisitionDetail;
    items: RequisitionItem[];
    deposits: RequisitionDeposit[];
    expenseReports: ExpenseReportSummary[];
    settlement: RequisitionSettlement | null;
    approvals: RequisitionApproval[];
    vehicleInspections: RequisitionVehicleInspection[];
    inspectionOptions: VehicleInspectionOptions;
    pendingStage: string | null;
    can: {
        update: boolean;
        delete: boolean;
        decide: boolean;
        registerDeposit: boolean;
        createExpenseReport: boolean;
        closeSettlement: boolean;
        assignInspectors: boolean;
    };
    paymentMethods: PaymentMethodOption[] | null;
    editForm: {
        options: RequisitionFormOptions;
        values: RequisitionFormValues;
    } | null;
    itemForm: RequisitionItemFormOptions | null;
}) {
    const [isFormOpen, setIsFormOpen] = useState(false);

    setLayoutProps({
        breadcrumbs: [
            { title: 'Requisiciones', href: index() },
            { title: requisition.number, href: show(requisition) },
        ],
    });

    const days = serviceDays(requisition.starts_on, requisition.ends_on);

    return (
        <>
            <Head title={requisition.number} />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <header className="flex flex-wrap items-start justify-between gap-4">
                    <div className="border-l-4 border-brand-orange pl-3">
                        <div className="flex flex-wrap items-center gap-3">
                            <h2 className="font-mono text-xl font-semibold tracking-tight wrap-anywhere">
                                {requisition.number}
                            </h2>
                            <RequisitionStatusBadge
                                status={requisition.status}
                                label={requisition.status_label}
                            />
                        </div>
                        <p className="text-sm text-muted-foreground">
                            Solicitada el {formatDate(requisition.requested_on)}
                            {requisition.requester &&
                                ` por ${requisition.requester}`}
                        </p>
                    </div>

                    {(can.update || can.delete) && (
                        <div className="flex flex-wrap items-center gap-2">
                            {can.update && (
                                <SubmitRequisitionDialog
                                    requisitionId={requisition.id}
                                    number={requisition.number}
                                    total={requisition.total}
                                    itemsCount={items.length}
                                />
                            )}
                            {editForm && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setIsFormOpen(true)}
                                    aria-haspopup="dialog"
                                >
                                    <Pencil />
                                    Editar datos
                                </Button>
                            )}
                            {can.delete && (
                                <DeleteCatalogItemDialog
                                    itemName={requisition.number}
                                    description="El borrador se eliminará con sus partidas. Su folio no se volverá a usar."
                                    form={destroy.form(requisition)}
                                />
                            )}
                        </div>
                    )}
                </header>

                {can.decide && pendingStage && (
                    <RequisitionDecisionCard
                        requisitionId={requisition.id}
                        number={requisition.number}
                        total={requisition.total}
                        stage={pendingStage}
                    />
                )}

                {vehicleInspections.length > 0 && (
                    <RequisitionVehicleInspectionsCard
                        requisitionId={requisition.id}
                        entries={vehicleInspections}
                        options={inspectionOptions}
                        canAssign={can.assignInspectors}
                    />
                )}

                {(statusesWithAdvance.includes(requisition.status) ||
                    deposits.length > 0) && (
                    <RequisitionDepositsCard
                        requisitionId={requisition.id}
                        number={requisition.number}
                        total={requisition.total}
                        deposited={requisition.deposited}
                        deposits={deposits}
                        paymentMethods={
                            can.registerDeposit ? paymentMethods : null
                        }
                    />
                )}

                {(statusesWithAdvance.includes(requisition.status) ||
                    expenseReports.length > 0) && (
                    <RequisitionExpenseReportsCard
                        requisitionId={requisition.id}
                        expenseReports={expenseReports}
                        canCreate={can.createExpenseReport}
                    />
                )}

                {settlement && (
                    <RequisitionSettlementCard
                        requisitionId={requisition.id}
                        settlement={settlement}
                        canClose={can.closeSettlement}
                        closed={requisition.status === 'closed'}
                    />
                )}

                <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(16rem,20rem)]">
                    <Card>
                        <CardHeader>
                            <h3 className="font-semibold">Datos del viaje</h3>
                        </CardHeader>
                        <CardContent>
                            <dl className="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                                <Detail label="Servicio" wide>
                                    <span className="whitespace-pre-line">
                                        {requisition.service_description}
                                    </span>
                                </Detail>
                                <Detail label="Proyecto">
                                    {requisition.project
                                        ? `${requisition.project.code} · ${requisition.project.name}`
                                        : '—'}
                                </Detail>
                                <Detail label="Unidad de negocio">
                                    {requisition.business_unit
                                        ? `${requisition.business_unit.code} · ${requisition.business_unit.name}`
                                        : '—'}
                                </Detail>
                                <Detail label="Área">
                                    {requisition.department ?? '—'}
                                </Detail>
                                <Detail label="Fechas del servicio">
                                    {formatDate(requisition.starts_on)} –{' '}
                                    {formatDate(requisition.ends_on)}
                                    <span className="text-muted-foreground">
                                        {' '}
                                        ({days === 1 ? '1 día' : `${days} días`}
                                        )
                                    </span>
                                </Detail>
                            </dl>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <h3 className="font-semibold">Resumen</h3>
                        </CardHeader>
                        <CardContent className="grid gap-4 text-sm">
                            <div>
                                <p className="text-muted-foreground">Total</p>
                                <p className="text-2xl font-semibold tabular-nums">
                                    {formatCurrency(requisition.total)}
                                </p>
                            </div>
                            <div>
                                <p className="text-muted-foreground">
                                    Cuenta para el depósito
                                </p>
                                <p className="font-medium">
                                    {requisition.bank_account ?? '—'}
                                </p>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <RequisitionItemsCard
                    requisitionId={requisition.id}
                    items={items}
                    total={requisition.total}
                    itemForm={itemForm}
                />

                {(approvals.length > 0 || pendingStage) && (
                    <RequisitionApprovalsCard
                        approvals={approvals}
                        pendingStage={pendingStage}
                    />
                )}
            </div>

            {editForm && (
                <RequisitionFormDialog
                    open={isFormOpen}
                    onOpenChange={setIsFormOpen}
                    options={editForm.options}
                    requisition={editForm.values}
                />
            )}
        </>
    );
}

function Detail({
    label,
    wide = false,
    children,
}: {
    label: string;
    wide?: boolean;
    children: React.ReactNode;
}) {
    return (
        <div className={wide ? 'grid gap-1 sm:col-span-2' : 'grid gap-1'}>
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="font-medium wrap-anywhere">{children}</dd>
        </div>
    );
}
