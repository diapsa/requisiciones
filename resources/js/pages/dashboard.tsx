import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    CircleCheck,
    ClipboardList,
    Plus,
    Wallet,
} from 'lucide-react';
import { PendingDecisionList } from '@/components/authorizations/pending-decision-list';
import { AttentionList } from '@/components/dashboard/attention-list';
import {
    EquipmentToConfirmList,
    PendingEquipmentLink,
} from '@/components/dashboard/equipment-notices';
import { StatBand } from '@/components/dashboard/stat-band';
import type { Stat } from '@/components/dashboard/stat-band';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { AssignedVehicleInspections } from '@/components/requisitions/assigned-vehicle-inspections';
import { PendingVehicleArrivals } from '@/components/requisitions/pending-vehicle-arrivals';
import { RequisitionList } from '@/components/requisitions/requisition-list';
import { SectionHeading } from '@/components/section-heading';
import { Button } from '@/components/ui/button';
import { DueServices } from '@/components/vehicles/due-services';
import { ExpiringDocuments } from '@/components/vehicles/expiring-documents';
import { formatCurrency } from '@/lib/catalogs';
import { dashboard } from '@/routes';
import { index as authorizationsIndex } from '@/routes/authorizations';
import { index as balancesIndex } from '@/routes/balances';
import { index as requisitionsIndex, show } from '@/routes/requisitions';
import type {
    AssignedVehicleInspection,
    AttentionItem,
    DashboardApprovals,
    DashboardBalances,
    DashboardCounts,
    EquipmentToConfirm,
    PendingEquipmentCounts,
    PendingVehicleArrival,
    RequisitionListItem,
    VehicleWithDueServices,
    VehicleWithExpiringDocuments,
} from '@/types';

const todayFormatter = new Intl.DateTimeFormat('es-MX', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
});

function greeting(hour: number): string {
    if (hour < 12) {
        return 'Buenos días';
    }

    return hour < 19 ? 'Buenas tardes' : 'Buenas noches';
}

/**
 * The figures each role looks at first: the money to move for whoever closes settlements, what waits for a decision
 * for whoever authorizes, and where their own requisitions are for the rest.
 */
function statsFor(
    counts: DashboardCounts,
    approvals: DashboardApprovals | null,
    balances: DashboardBalances | null,
): Stat[] {
    const ownRequisitions = (status: 'submitted' | 'approved') =>
        requisitionsIndex.url({ query: { scope: 'own', status } });
    const inApproval: Stat = {
        label: approvals ? 'Mías en autorización' : 'En autorización',
        value: String(counts.in_approval),
        hint: 'Enviadas, en espera de respuesta',
        href: ownRequisitions('submitted'),
    };
    const toReport: Stat = {
        label: approvals ? 'Mías por comprobar' : 'Por comprobar',
        value: String(counts.to_report),
        hint: 'Viajes con gastos pendientes de comprobar',
        href: requisitionsIndex.url({ query: { scope: 'own' } }),
        isPending: counts.to_report > 0,
    };

    if (approvals && balances) {
        const waiting =
            approvals.requisitions_count + approvals.expense_reports_count;

        return [
            {
                label: 'Esperan tu decisión',
                value: String(waiting),
                hint: `${approvals.requisitions_count} por autorizar · ${approvals.expense_reports_count} por revisar`,
                href: authorizationsIndex.url(),
                isPending: waiting > 0,
            },
            {
                label: 'Por depositar',
                value: formatCurrency(balances.summary.to_deposit),
                hint: 'Anticipos ya autorizados',
                href: balancesIndex.url(),
                isPending: Number(balances.summary.to_deposit) > 0,
            },
            {
                label: 'Por reembolsar',
                value: formatCurrency(balances.summary.to_reimburse),
                hint: 'Lo que DIAPSA debe a los empleados',
                href: balancesIndex.url(),
            },
            {
                label: 'Por recuperar',
                value: formatCurrency(balances.summary.to_recover),
                hint: 'Anticipo sobrante por regresar',
                href: balancesIndex.url(),
            },
        ];
    }

    if (approvals) {
        return [
            {
                label: 'Por autorizar',
                value: String(approvals.requisitions_count),
                hint: 'Requisiciones que esperan tu decisión',
                href: authorizationsIndex.url(),
                isPending: approvals.requisitions_count > 0,
            },
            {
                label: 'Por revisar',
                value: String(approvals.expense_reports_count),
                hint: 'Comprobaciones que esperan tu decisión',
                href: authorizationsIndex.url(),
                isPending: approvals.expense_reports_count > 0,
            },
            inApproval,
            toReport,
        ];
    }

    return [
        inApproval,
        {
            label: 'Por recibir depósito',
            value: String(counts.awaiting_deposit),
            hint: 'Autorizadas, sin depósito registrado',
            href: ownRequisitions('approved'),
            isPending: counts.awaiting_deposit > 0,
        },
        toReport,
    ];
}

/**
 * The start page: what each person has to do today, according to their role.
 */
export default function Dashboard({
    counts,
    attention,
    attentionTotal,
    assignedInspections,
    pendingArrivals,
    dueServices,
    expiringDocuments,
    unconfirmedEquipment,
    pendingEquipment,
    recentRequisitions,
    approvals,
    balances,
}: {
    counts: DashboardCounts;
    attention: AttentionItem[];
    attentionTotal: number;
    assignedInspections: AssignedVehicleInspection[];
    pendingArrivals: PendingVehicleArrival[];
    dueServices: VehicleWithDueServices[];
    expiringDocuments: VehicleWithExpiringDocuments[];
    unconfirmedEquipment: EquipmentToConfirm[];
    /** Null for whoever does not look after the equipment. */
    pendingEquipment: PendingEquipmentCounts | null;
    recentRequisitions: RequisitionListItem[];
    approvals: DashboardApprovals | null;
    balances: DashboardBalances | null;
}) {
    const { auth } = usePage().props;
    const now = new Date();
    const firstName = auth.user?.name.split(' ')[0] ?? '';
    const today = todayFormatter.format(now);
    const canCreate = auth.permissions.includes('create requisitions');
    const hasOwnRequisitions = recentRequisitions.length > 0;
    const newRequisition = requisitionsIndex({
        query: { scope: 'own', new: 1 },
    });

    return (
        <>
            <Head title="Panel" />

            <div className="flex h-full flex-1 flex-col gap-8 p-4 md:p-6">
                <PageHeader
                    title={`${greeting(now.getHours())}, ${firstName}`}
                    description={today.charAt(0).toUpperCase() + today.slice(1)}
                >
                    {canCreate && (
                        <Button asChild size="lg">
                            <Link href={newRequisition}>
                                <Plus />
                                Nueva requisición
                            </Link>
                        </Button>
                    )}
                </PageHeader>

                <StatBand stats={statsFor(counts, approvals, balances)} />

                {assignedInspections.length > 0 && (
                    <AssignedVehicleInspections
                        inspections={assignedInspections}
                    />
                )}

                {pendingArrivals.length > 0 && (
                    <PendingVehicleArrivals arrivals={pendingArrivals} />
                )}

                {dueServices.length > 0 && (
                    <DueServices vehicles={dueServices} />
                )}

                {expiringDocuments.length > 0 && (
                    <ExpiringDocuments vehicles={expiringDocuments} />
                )}

                {unconfirmedEquipment.length > 0 && (
                    <EquipmentToConfirmList equipment={unconfirmedEquipment} />
                )}

                {pendingEquipment && (
                    <PendingEquipmentLink counts={pendingEquipment} />
                )}

                {balances && balances.ready_to_settle > 0 && (
                    <Link
                        href={balancesIndex()}
                        className="group flex items-center gap-3 rounded-xl border bg-card px-4 py-3.5 text-sm shadow-xs transition-colors outline-none hover:bg-muted/50 focus-visible:ring-2 focus-visible:ring-ring md:px-5"
                    >
                        <Wallet
                            aria-hidden="true"
                            className="size-5 shrink-0 text-muted-foreground"
                        />
                        <span className="flex-1 font-medium">
                            {balances.ready_to_settle === 1
                                ? '1 requisición lista para liquidar y cerrar'
                                : `${balances.ready_to_settle} requisiciones listas para liquidar y cerrar`}
                        </span>
                        <ArrowRight
                            aria-hidden="true"
                            className="size-4 shrink-0 text-muted-foreground"
                        />
                    </Link>
                )}

                {approvals && (
                    <section
                        aria-labelledby="dashboard-approvals-title"
                        className="grid gap-3"
                    >
                        <SectionHeading
                            id="dashboard-approvals-title"
                            title="Requisiciones por autorizar"
                            count={approvals.requisitions_count}
                        >
                            <SectionLink href={authorizationsIndex.url()}>
                                Ver todas
                            </SectionLink>
                        </SectionHeading>
                        {approvals.oldest.length === 0 ? (
                            <EmptyState
                                icon={CircleCheck}
                                tone="done"
                                title="No tienes requisiciones pendientes"
                                description="Cuando te toque decidir sobre una, aparecerá aquí."
                            />
                        ) : (
                            <PendingDecisionList
                                label="Requisiciones por autorizar"
                                decisions={approvals.oldest.map(
                                    (requisition) => ({
                                        id: requisition.id,
                                        href: show.url(requisition.id),
                                        title: requisition.number,
                                        requester: requisition.requester,
                                        submittedAt: requisition.submitted_at,
                                        total: requisition.total,
                                    }),
                                )}
                            />
                        )}
                    </section>
                )}

                {hasOwnRequisitions && (
                    <div className="grid items-start gap-8 xl:grid-cols-2 xl:gap-6">
                        <section
                            aria-labelledby="dashboard-attention-title"
                            className="grid min-w-0 gap-3"
                        >
                            <SectionHeading
                                id="dashboard-attention-title"
                                title="Requieren tu atención"
                                count={attentionTotal}
                            />
                            {attention.length === 0 ? (
                                <EmptyState
                                    icon={CircleCheck}
                                    tone="done"
                                    title="Estás al día"
                                    description="Ninguna de tus requisiciones espera algo de ti."
                                />
                            ) : (
                                <AttentionList items={attention} />
                            )}
                            {attentionTotal > attention.length && (
                                <p className="text-sm text-muted-foreground">
                                    Se muestran las {attention.length} más
                                    urgentes de {attentionTotal}.
                                </p>
                            )}
                        </section>

                        <section
                            aria-labelledby="dashboard-recent-title"
                            className="grid min-w-0 gap-3"
                        >
                            <SectionHeading
                                id="dashboard-recent-title"
                                title="Mis requisiciones recientes"
                            >
                                <SectionLink
                                    href={requisitionsIndex.url({
                                        query: { scope: 'own' },
                                    })}
                                >
                                    Ver todas
                                </SectionLink>
                            </SectionHeading>
                            <RequisitionList
                                label="Mis requisiciones recientes"
                                requisitions={recentRequisitions}
                            />
                        </section>
                    </div>
                )}

                {!hasOwnRequisitions && !approvals && (
                    <EmptyState
                        icon={ClipboardList}
                        title="Todavía no tienes requisiciones"
                        description="Crea la primera con los datos del viaje y agrega lo que vas a necesitar. Aquí verás en qué etapa va."
                    />
                )}
            </div>
        </>
    );
}

function SectionLink({
    href,
    children,
}: {
    href: string;
    children: React.ReactNode;
}) {
    return (
        <Button asChild variant="ghost" size="sm" className="-mr-2">
            <Link href={href}>
                {children}
                <ArrowRight />
            </Link>
        </Button>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Panel',
            href: dashboard(),
        },
    ],
};
