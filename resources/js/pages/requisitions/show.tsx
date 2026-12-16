import { Head, setLayoutProps } from '@inertiajs/react';
import { Ban, Pencil } from 'lucide-react';
import { useState } from 'react';
import { NonDeductibleBadge } from '@/components/requisitions/non-deductible-badge';
import { destroy } from '@/actions/App/Http/Controllers/RequisitionController';
import { store as decide } from '@/actions/App/Http/Controllers/RequisitionDecisionController';
import { store as requestPdf } from '@/actions/App/Http/Controllers/RequisitionPdfController';
import { DecisionBar } from '@/components/authorizations/decision-bar';
import { DeleteCatalogItemDialog } from '@/components/delete-catalog-item-dialog';
import { DocumentPdfButton } from '@/components/document-pdf-button';
import { CancelRequisitionDialog } from '@/components/requisitions/cancel-requisition-dialog';
import { RequisitionApprovalsCard } from '@/components/requisitions/requisition-approvals-card';
import { RequisitionDepositsCard } from '@/components/requisitions/requisition-deposits-card';
import { RequisitionEquipmentCard } from '@/components/requisitions/requisition-equipment-card';
import { RequisitionExpenseReportsCard } from '@/components/requisitions/requisition-expense-reports-card';
import { RequisitionSettlementCard } from '@/components/requisitions/requisition-settlement-card';
import { RequisitionFormDialog } from '@/components/requisitions/requisition-form-dialog';
import { RequisitionItemsCard } from '@/components/requisitions/requisition-items-card';
import { RequisitionProgress } from '@/components/requisitions/requisition-progress';
import { RequisitionStatusBadge } from '@/components/requisitions/requisition-status-badge';
import { RequisitionVehicleInspectionsCard } from '@/components/requisitions/requisition-vehicle-inspections-card';
import { vehicleName } from '@/components/requisitions/vehicle-inspection-dialog';
import { SubmitRequisitionDialog } from '@/components/requisitions/submit-requisition-dialog';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { formatCurrency, formatDate, formatDateRange } from '@/lib/catalogs';
import { index, show } from '@/routes/requisitions';
import type {
    EquipmentConditionOption,
    ExpenseReportSummary,
    PaymentMethodOption,
    RequisitionApproval,
    RequisitionDeposit,
    RequisitionDetail,
    RequisitionEquipmentLoan,
    RequisitionEquipmentOption,
    RequisitionFormOptions,
    RequisitionFormValues,
    RequisitionItem,
    RequisitionSettlement,
    RequisitionItemFormOptions,
    RequisitionVehicleInspection,
    VehicleInspectionOptions,
} from '@/types';

const millisecondsPerDay = 24 * 60 * 60 * 1000;

const cancelledAtFormatter = new Intl.DateTimeFormat('es-MX', {
    dateStyle: 'medium',
    timeStyle: 'short',
});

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
    equipmentLoans,
    equipmentOptions,
    equipmentConditions,
    pendingStage,
    can,
    paymentMethods,
    refundMethods,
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
    equipmentLoans: RequisitionEquipmentLoan[];
    equipmentOptions: RequisitionEquipmentOption[] | null;
    equipmentConditions: EquipmentConditionOption[];
    pendingStage: string | null;
    can: {
        update: boolean;
        delete: boolean;
        decide: boolean;
        cancel: boolean;
        registerDeposit: boolean;
        createExpenseReport: boolean;
        closeSettlement: boolean;
        registerRefund: boolean;
        rejectRefund: boolean;
        assignInspectors: boolean;
    };
    paymentMethods: PaymentMethodOption[] | null;
    refundMethods: PaymentMethodOption[] | null;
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
    const hasAdvance = statusesWithAdvance.includes(requisition.status);
    const equipmentOut = equipmentLoans
        .filter(({ status }) => status === 'out')
        .map(({ equipment }) => equipment.name);
    const vehiclesMissingKm = vehicleInspections
        .filter(
            ({ inspection }) =>
                inspection !== null &&
                inspection.inspected_at !== null &&
                (inspection.destination_arrival_km === null ||
                    inspection.destination_departure_km === null ||
                    inspection.arrival_km === null),
        )
        .map(({ vehicle }) => vehicleName(vehicle));

    /* Before authorization the items are what matters; afterwards, the money that was received and reported. */
    const itemsCard = (
        <RequisitionItemsCard
            requisitionId={requisition.id}
            items={items}
            total={requisition.total}
            itemForm={itemForm}
        />
    );

    return (
        <>
            <Head title={requisition.number} />

            <div className="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div className="grid min-w-0 gap-1.5">
                        <div className="flex flex-wrap items-center gap-x-3 gap-y-2">
                            <h1 className="font-mono text-xl font-semibold tracking-tight wrap-anywhere sm:text-2xl">
                                {requisition.number}
                            </h1>
                            {requisition.is_deductible === false && (
                                <NonDeductibleBadge />
                            )}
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

                    <div className="flex flex-wrap items-center gap-2">
                        <DocumentPdfButton
                            request={requestPdf(requisition.id)}
                        />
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
                        {can.cancel && (
                            <CancelRequisitionDialog
                                requisitionId={requisition.id}
                                number={requisition.number}
                                equipmentOut={equipmentOut}
                            />
                        )}
                        {can.delete && (
                            <DeleteCatalogItemDialog
                                itemName={requisition.number}
                                description="El borrador se eliminará con sus partidas. Su folio no se volverá a usar."
                                form={destroy.form(requisition)}
                            />
                        )}
                    </div>
                </header>

                <Card className="gap-5 py-5">
                    <CardContent className="grid gap-5 sm:grid-cols-[auto_minmax(0,1fr)] sm:items-end sm:gap-10">
                        <div>
                            <p className="text-sm text-muted-foreground">
                                {hasAdvance
                                    ? 'Total autorizado'
                                    : 'Total solicitado'}
                            </p>
                            <p className="text-4xl font-semibold tracking-tight tabular-nums">
                                {formatCurrency(requisition.total)}
                            </p>
                        </div>
                        <dl className="grid grid-cols-2 gap-x-6 gap-y-3 text-sm sm:border-l sm:pl-10 xl:grid-cols-3">
                            <Detail label="Viaje">
                                {formatDateRange(
                                    requisition.starts_on,
                                    requisition.ends_on,
                                )}
                                <span className="font-normal whitespace-nowrap text-muted-foreground">
                                    {' '}
                                    ({days === 1 ? '1 día' : `${days} días`})
                                </span>
                            </Detail>
                            <Detail label="Proyecto">
                                {requisition.project?.name}
                            </Detail>
                            <Detail label="Cuenta para el depósito">
                                {requisition.bank_account}
                            </Detail>
                        </dl>
                    </CardContent>
                    {requisition.cancellation && (
                        <CardContent className="border-t pt-5">
                            <div className="flex gap-3 text-sm">
                                <Ban
                                    aria-hidden="true"
                                    className="mt-0.5 size-4 shrink-0 text-destructive-foreground"
                                />
                                <div className="grid gap-1">
                                    <p className="font-medium">
                                        Cancelada
                                        {requisition.cancellation
                                            .cancelled_at &&
                                            ` el ${cancelledAtFormatter.format(new Date(requisition.cancellation.cancelled_at))}`}
                                        {requisition.cancellation
                                            .cancelled_by &&
                                            ` por ${requisition.cancellation.cancelled_by}`}
                                    </p>
                                    {requisition.cancellation.reason && (
                                        <p className="whitespace-pre-line text-muted-foreground">
                                            {requisition.cancellation.reason}
                                        </p>
                                    )}
                                </div>
                            </div>
                        </CardContent>
                    )}
                    {requisition.status !== 'cancelled' && (
                        <CardContent className="border-t pt-5">
                            <RequisitionProgress
                                status={requisition.status}
                                pendingStage={pendingStage}
                                approvals={approvals}
                            />
                        </CardContent>
                    )}
                </Card>

                <div className="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
                    <div className="grid min-w-0 gap-6">
                        {!hasAdvance && itemsCard}

                        {(hasAdvance || deposits.length > 0) && (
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

                        {(hasAdvance || expenseReports.length > 0) && (
                            <RequisitionExpenseReportsCard
                                requisitionId={requisition.id}
                                expenseReports={expenseReports}
                                canCreate={can.createExpenseReport}
                                dueOn={requisition.expense_report_due_on}
                                isLate={requisition.is_expense_report_late}
                            />
                        )}

                        {settlement && (
                            <RequisitionSettlementCard
                                requisitionId={requisition.id}
                                settlement={settlement}
                                number={requisition.number}
                                requester={requisition.requester}
                                canClose={can.closeSettlement}
                                canRejectRefund={can.rejectRefund}
                                refundMethods={
                                    can.registerRefund ? refundMethods : null
                                }
                                closed={requisition.status === 'closed'}
                                vehiclesMissingKm={vehiclesMissingKm}
                                equipmentOut={equipmentOut}
                            />
                        )}

                        {vehicleInspections.length > 0 && (
                            <RequisitionVehicleInspectionsCard
                                requisitionId={requisition.id}
                                trip={requisition}
                                entries={vehicleInspections}
                                vehicles={itemForm?.vehicles ?? []}
                                options={inspectionOptions}
                                canAssign={can.assignInspectors}
                            />
                        )}

                        {(equipmentLoans.length > 0 ||
                            (equipmentOptions?.length ?? 0) > 0) && (
                            <RequisitionEquipmentCard
                                requisitionId={requisition.id}
                                trip={requisition}
                                requester={requisition.requester}
                                loans={equipmentLoans}
                                options={equipmentOptions}
                                conditions={equipmentConditions}
                            />
                        )}

                        {hasAdvance && itemsCard}
                    </div>

                    <aside className="grid min-w-0 gap-6 md:grid-cols-2 xl:grid-cols-1">
                        <Card>
                            <CardHeader>
                                <h2 className="font-semibold">
                                    Datos del viaje
                                </h2>
                            </CardHeader>
                            <CardContent>
                                <dl className="grid gap-4 text-sm">
                                    <Detail label="Servicio">
                                        <span className="whitespace-pre-line">
                                            {requisition.service_description}
                                        </span>
                                    </Detail>
                                    <Detail label="Proyecto">
                                        {requisition.project
                                            ? `${requisition.project.code} · ${requisition.project.name}`
                                            : null}
                                    </Detail>
                                    <Detail label="Unidad de negocio">
                                        {requisition.business_unit
                                            ? `${requisition.business_unit.code} · ${requisition.business_unit.name}`
                                            : null}
                                    </Detail>
                                    <Detail label="Área">
                                        {requisition.department}
                                    </Detail>
                                </dl>
                            </CardContent>
                        </Card>

                        {(approvals.length > 0 || pendingStage) && (
                            <RequisitionApprovalsCard
                                approvals={approvals}
                                pendingStage={pendingStage}
                            />
                        )}
                    </aside>
                </div>

                {can.decide && pendingStage && (
                    <DecisionBar
                        form={decide.form(requisition.id)}
                        subject={requisition.number}
                        total={requisition.total}
                        stage={pendingStage}
                        options={['rejected', 'returned', 'approved']}
                        descriptions={{
                            rejected:
                                'La requisición queda rechazada y ya no sigue adelante.',
                        }}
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
    children,
}: {
    label: string;
    children: React.ReactNode;
}) {
    return (
        <div className="grid content-start gap-0.5">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="font-medium wrap-anywhere">{children}</dd>
        </div>
    );
}
