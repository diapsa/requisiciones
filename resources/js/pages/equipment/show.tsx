import { Head, Link, setLayoutProps } from '@inertiajs/react';
import {
    ClipboardCheck,
    FileText,
    MapPin,
    Package,
    Pencil,
    Plus,
} from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { show as calibration } from '@/actions/App/Http/Controllers/EquipmentCalibrationController';
import { destroy } from '@/actions/App/Http/Controllers/EquipmentController';
import { destroy as retireArticle } from '@/actions/App/Http/Controllers/EquipmentItemController';
import { store as replaceArticle } from '@/actions/App/Http/Controllers/EquipmentReplacementController';
import { Pagination } from '@/components/pagination';
import { FileViewer } from '@/components/file-viewer';
import { DeleteCatalogItemDialog } from '@/components/delete-catalog-item-dialog';
import { EmptyState } from '@/components/empty-state';
import {
    ReplaceArticleButton,
    RetireArticleButton,
} from '@/components/equipment/article-actions';
import { ConditionBadge } from '@/components/equipment/condition-badge';
import { isUnusable } from '@/components/equipment/equipment-check';
import { EquipmentFormDialog } from '@/components/equipment/equipment-form-dialog';
import { EquipmentHistory } from '@/components/equipment/equipment-history';
import { EquipmentItemFormDialog } from '@/components/equipment/equipment-item-form-dialog';
import { EquipmentStatusBadge } from '@/components/equipment/equipment-status-badge';
import { ReviewEquipmentDialog } from '@/components/equipment/review-equipment-dialog';
import { SectionHeading } from '@/components/section-heading';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { formatDate } from '@/lib/catalogs';
import { formatShortDate } from '@/lib/users';
import { index, show } from '@/routes/equipment';
import { show as showRequisition } from '@/routes/requisitions';
import type {
    EquipmentArticle,
    EquipmentDetail,
    EquipmentFormOptions,
    EquipmentHistoryEvent,
    EquipmentTrip,
    HistorySubject,
    Paginated,
} from '@/types';

/**
 * One equipment: where it is, the articles it includes, the trips it has gone on and everything that happened to it.
 */
export default function EquipmentShow({
    equipment,
    items,
    loans,
    events,
    historySubject,
    historySubjects,
    formOptions,
}: {
    equipment: EquipmentDetail;
    items: EquipmentArticle[];
    loans: Paginated<EquipmentTrip>;
    events: Paginated<EquipmentHistoryEvent>;
    historySubject: string | null;
    historySubjects: HistorySubject[];
    formOptions: EquipmentFormOptions;
}) {
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [isItemFormOpen, setIsItemFormOpen] = useState(false);
    const [isReviewing, setIsReviewing] = useState(false);
    const [editingItemId, setEditingItemId] = useState<number | null>(null);

    setLayoutProps({
        breadcrumbs: [
            { title: 'Equipos', href: index() },
            { title: equipment.name, href: show(equipment.id) },
        ],
    });

    function openItemForm(itemId: number | null) {
        setEditingItemId(itemId);
        setIsItemFormOpen(true);
    }

    return (
        <>
            <Head title={equipment.name} />

            <div className="flex h-full flex-1 flex-col gap-8 p-4 md:p-6">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div className="grid min-w-0 gap-1">
                        <div className="flex flex-wrap items-center gap-x-3 gap-y-2">
                            <h1 className="text-2xl font-semibold tracking-tight wrap-anywhere">
                                {equipment.name}
                            </h1>
                            <EquipmentStatusBadge
                                status={equipment.status}
                                label={equipment.status_label}
                            />
                        </div>
                        <p className="text-sm text-muted-foreground">
                            {equipment.description}
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        {equipment.status !== 'out' && (
                            <Button
                                type="button"
                                onClick={() => setIsReviewing(true)}
                                aria-haspopup="dialog"
                            >
                                <ClipboardCheck />
                                Revisar inventario
                            </Button>
                        )}
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setIsFormOpen(true)}
                            aria-haspopup="dialog"
                        >
                            <Pencil />
                            Editar equipo
                        </Button>
                        <DeleteCatalogItemDialog
                            itemName={equipment.name}
                            description="El equipo se borrará con su calibración. Esta acción no se puede deshacer."
                            form={destroy.form(equipment.id)}
                            blockedReason={
                                equipment.has_history
                                    ? 'No se puede eliminar: ya tiene historial. Desactívalo en su lugar.'
                                    : undefined
                            }
                        />
                    </div>
                </header>

                {equipment.trip && (
                    <p className="flex items-start gap-3 rounded-xl border border-sky-500/40 bg-sky-500/5 px-4 py-3 text-sm">
                        <MapPin className="mt-0.5 size-4 shrink-0 text-sky-600 dark:text-sky-400" />
                        <span>
                            En campo con{' '}
                            <span className="font-medium">
                                {equipment.trip.requester}
                            </span>
                            {equipment.trip.project &&
                                `, proyecto ${equipment.trip.project}`}
                            . Regresa el {formatDate(equipment.trip.ends_on)}.{' '}
                            <Link
                                href={showRequisition(
                                    equipment.trip.requisition_id,
                                )}
                                className="font-medium underline underline-offset-4"
                            >
                                Ver requisición {equipment.trip.number}
                            </Link>
                        </span>
                    </p>
                )}

                <Card className="py-5">
                    <CardContent>
                        <dl className="grid grid-cols-2 gap-x-6 gap-y-4 text-sm md:grid-cols-3 lg:grid-cols-4">
                            <Detail label="Marca">{equipment.brand}</Detail>
                            <Detail label="Modelo">{equipment.model}</Detail>
                            <Detail label="Número de serie">
                                {equipment.serial_number}
                            </Detail>
                            <Detail label="Estado">
                                <ConditionBadge
                                    condition={equipment.condition}
                                    label={equipment.condition_label}
                                />
                            </Detail>
                            <Detail label="Última revisión">
                                {equipment.reviewed_at
                                    ? formatShortDate(equipment.reviewed_at)
                                    : 'Nunca se ha revisado'}
                            </Detail>
                            <Detail label="Se guarda en">
                                {equipment.city} · {equipment.place_label}
                            </Detail>
                            <Detail label="Maletín en">
                                {equipment.case_city}
                            </Detail>
                            <Detail label="Fecha de compra">
                                {equipment.purchased_on &&
                                    formatDate(equipment.purchased_on)}
                            </Detail>
                            <Detail label="Proveedor">
                                {equipment.supplier}
                            </Detail>
                            <Detail label="Calibración">
                                {equipment.has_calibration && (
                                    <FileViewer
                                        url={calibration.url(equipment.id)}
                                        title={`Calibración de ${equipment.name}`}
                                    >
                                        <button
                                            type="button"
                                            className="inline-flex items-center gap-1.5 underline underline-offset-4"
                                        >
                                            <FileText className="size-4" />
                                            Ver calibración
                                        </button>
                                    </FileViewer>
                                )}
                            </Detail>
                            {equipment.comments && (
                                <div className="col-span-full">
                                    <Detail label="Comentarios">
                                        <span className="whitespace-pre-line">
                                            {equipment.comments}
                                        </span>
                                    </Detail>
                                </div>
                            )}
                        </dl>
                    </CardContent>
                </Card>

                <section aria-labelledby="items-title" className="grid gap-3">
                    <SectionHeading
                        id="items-title"
                        title="Lo que incluye"
                        count={items.length}
                    >
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() => openItemForm(null)}
                            aria-haspopup="dialog"
                        >
                            <Plus />
                            Agregar artículo
                        </Button>
                    </SectionHeading>
                    {items.length === 0 ? (
                        <EmptyState
                            icon={Package}
                            title="Todavía no tiene artículos"
                            description="Agrega sus baterías, cargadores, sensores y todo lo que debe regresar con él."
                        />
                    ) : (
                        <ul className="divide-y rounded-xl border bg-card">
                            {items.map((item) => (
                                <ArticleRow
                                    key={item.id}
                                    equipmentId={equipment.id}
                                    item={item}
                                    onEdit={() => openItemForm(item.id)}
                                />
                            ))}
                        </ul>
                    )}
                </section>

                <section
                    id="loans"
                    aria-labelledby="loans-title"
                    className="grid scroll-mt-4 gap-3"
                >
                    <SectionHeading id="loans-title" title="Salidas" />
                    {loans.data.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Todavía no ha salido a ningún servicio.
                        </p>
                    ) : (
                        <ul className="grid gap-2">
                            {loans.data.map((loan) => (
                                <LoanRow key={loan.id} loan={loan} />
                            ))}
                        </ul>
                    )}
                    <Pagination label="Páginas de salidas" page={loans} />
                </section>

                <EquipmentHistory
                    events={events}
                    subject={historySubject}
                    subjects={historySubjects}
                />
            </div>

            {isFormOpen && (
                <EquipmentFormDialog
                    open
                    onOpenChange={setIsFormOpen}
                    equipment={equipment}
                    options={formOptions}
                />
            )}
            {isItemFormOpen && (
                <EquipmentItemFormDialog
                    open
                    onOpenChange={setIsItemFormOpen}
                    equipment={equipment}
                    item={items.find(({ id }) => id === editingItemId)}
                    options={formOptions}
                />
            )}
            {isReviewing && (
                <ReviewEquipmentDialog
                    open
                    onOpenChange={setIsReviewing}
                    equipment={equipment}
                    items={items}
                    conditions={formOptions.conditions}
                />
            )}
        </>
    );
}

function ArticleRow({
    equipmentId,
    item,
    onEdit,
}: {
    equipmentId: number;
    item: EquipmentArticle;
    onEdit: () => void;
}) {
    const route = { equipment: equipmentId, item: item.id };
    const details = [
        item.brand,
        item.model,
        item.serial_number && `Serie ${item.serial_number}`,
        `${item.city} · ${item.place_label}`,
    ].filter(Boolean);

    return (
        <li className="flex flex-wrap items-start gap-x-3 gap-y-2 px-4 py-3 text-sm">
            <div className="grid min-w-40 flex-1 gap-0.5">
                <p className="font-medium wrap-anywhere">{item.name}</p>
                <p className="wrap-anywhere text-muted-foreground">
                    {details.join(' · ')}
                </p>
                {!item.serial_number && (
                    <p className="text-amber-700 dark:text-amber-400">
                        Falta capturar su número de serie.
                    </p>
                )}
                {item.comments && (
                    <p className="wrap-anywhere whitespace-pre-line text-muted-foreground">
                        {item.comments}
                    </p>
                )}
            </div>
            <ConditionBadge
                condition={item.condition}
                label={item.condition_label}
            />
            <div className="-my-1.5 ml-auto flex shrink-0 items-center gap-1">
                {isUnusable(item.condition) && (
                    <ReplaceArticleButton
                        item={item}
                        form={replaceArticle.form(route)}
                    />
                )}
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    onClick={onEdit}
                    aria-haspopup="dialog"
                >
                    <Pencil />
                    <span className="sr-only">Editar {item.name}</span>
                </Button>
                <RetireArticleButton
                    item={item}
                    form={retireArticle.form(route)}
                />
            </div>
        </li>
    );
}

function LoanRow({ loan }: { loan: EquipmentTrip }) {
    return (
        <li className="grid gap-1 rounded-lg border bg-card px-4 py-3 text-sm">
            <div className="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                <p className="font-medium wrap-anywhere">
                    {loan.requester}
                    {loan.project && (
                        <span className="font-normal text-muted-foreground">
                            {' '}
                            · {loan.project}
                        </span>
                    )}
                </p>
                <Link
                    href={showRequisition(loan.requisition_id)}
                    className="font-mono text-muted-foreground underline underline-offset-4"
                >
                    {loan.number}
                </Link>
            </div>
            <div className="flex flex-wrap items-center gap-x-2 gap-y-1 text-muted-foreground">
                <p>
                    Salió el {formatShortDate(loan.handed_out_at)}
                    {loan.returned_at
                        ? ` · regresó el ${formatShortDate(loan.returned_at)}`
                        : ' · sigue en campo'}
                </p>
                {loan.return_condition && (
                    <ConditionBadge
                        condition={loan.return_condition}
                        label={loan.return_condition_label ?? ''}
                    />
                )}
            </div>
            {loan.return_notes && (
                <p className="wrap-anywhere whitespace-pre-line">
                    {loan.return_notes}
                </p>
            )}
        </li>
    );
}

/**
 * A label with its value, empty when there is none.
 */
function Detail({ label, children }: { label: string; children?: ReactNode }) {
    return (
        <div className="grid content-start gap-0.5">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="font-medium wrap-anywhere">{children}</dd>
        </div>
    );
}
