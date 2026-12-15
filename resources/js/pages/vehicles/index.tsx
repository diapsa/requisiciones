import { Form, Head, Link, usePage } from '@inertiajs/react';
import { ChevronRight, Pencil, TriangleAlert } from 'lucide-react';
import { useState } from 'react';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/VehicleController';
import { BookingNotes } from '@/components/booking-notes';
import { DeleteCatalogItemDialog } from '@/components/delete-catalog-item-dialog';
import { PageHeader } from '@/components/page-header';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { DocumentWarnings } from '@/components/vehicles/document-warnings';
import { ServiceWarnings } from '@/components/vehicles/service-warnings';
import {
    formatDate,
    formatNumber,
    formatRequisitionCount,
} from '@/lib/catalogs';
import { index } from '@/routes/vehicles';
import { index as items } from '@/routes/vehicles/items';
import { index as maintenances } from '@/routes/vehicles/maintenances';
import type { Vehicle } from '@/types';

/**
 * Coordinators and managers come here for the maintenance, the inventory and the inspections of each vehicle;
 * only whoever manages the catalogs adds, edits or deletes vehicles.
 */
export default function VehiclesIndex({ vehicles }: { vehicles: Vehicle[] }) {
    const { auth } = usePage().props;
    const canManageCatalogs = auth.permissions.includes('manage catalogs');
    const [editingVehicleId, setEditingVehicleId] = useState<number | null>(
        null,
    );
    const editingVehicle = vehicles.find(
        (vehicle) => vehicle.id === editingVehicleId,
    );

    return (
        <>
            <Head title="Vehículos" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Vehículos"
                    description="Abre un vehículo para ver su mantenimiento, su inventario y sus revisiones."
                />

                <div
                    className={
                        canManageCatalogs
                            ? 'grid min-w-0 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(18rem,22rem)]'
                            : 'min-w-0'
                    }
                >
                    <VehicleList
                        vehicles={vehicles}
                        editingVehicleId={editingVehicleId}
                        onEdit={canManageCatalogs ? setEditingVehicleId : null}
                    />
                    {canManageCatalogs && (
                        <VehicleForm
                            key={editingVehicle?.id ?? 'create'}
                            vehicle={editingVehicle}
                            onCancel={() => setEditingVehicleId(null)}
                            onSaved={() =>
                                setEditingVehicleId((currentId) =>
                                    currentId === editingVehicle?.id
                                        ? null
                                        : currentId,
                                )
                            }
                        />
                    )}
                </div>
            </div>
        </>
    );
}

/**
 * What the vehicle needs, as the link to its scheduled services and its maintenance history.
 */
function MaintenanceLink({ vehicle }: { vehicle: Vehicle }) {
    return (
        <Link
            href={maintenances(vehicle.id)}
            className="group inline-flex items-center gap-1.5 rounded-sm py-1 text-muted-foreground transition-colors outline-none hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring"
        >
            <span className="sr-only">Mantenimiento de {vehicle.model}: </span>
            {vehicle.service_warnings.length > 0 ? (
                <ServiceWarnings
                    services={vehicle.service_warnings}
                    className="min-w-26 sm:min-w-36"
                />
            ) : (
                <span className="whitespace-nowrap">
                    {maintenanceSummary(vehicle)}
                </span>
            )}
            <ChevronRight
                aria-hidden="true"
                className="size-4 shrink-0 opacity-60 transition-opacity group-hover:opacity-100"
            />
        </Link>
    );
}

/**
 * When its insurance expires, or the warning once it or the verification is close to expiring.
 */
function DocumentExpiry({ vehicle }: { vehicle: Vehicle }) {
    if (vehicle.document_warnings.length > 0) {
        return (
            <DocumentWarnings
                warnings={vehicle.document_warnings}
                className="mt-1 min-w-40"
            />
        );
    }

    if (vehicle.insurance_expires_on === null) {
        return null;
    }

    return (
        <div className="text-xs whitespace-nowrap text-muted-foreground">
            Seguro al {formatDate(vehicle.insurance_expires_on)}
        </div>
    );
}

/**
 * Whether it carries everything it should, as the link to its inventory.
 */
function InventoryLink({ vehicle }: { vehicle: Vehicle }) {
    return (
        <Link
            href={items(vehicle.id)}
            className="group inline-flex items-center gap-1.5 rounded-sm py-1 whitespace-nowrap text-muted-foreground transition-colors outline-none hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring"
        >
            <span className="sr-only">Inventario de {vehicle.model}: </span>
            {vehicle.items_to_replace_count > 0 ? (
                <span className="inline-flex items-center gap-1.5 font-medium text-amber-700 dark:text-amber-300">
                    <TriangleAlert className="size-4 shrink-0" />
                    {vehicle.items_to_replace_count} por reponer
                </span>
            ) : vehicle.items_count > 0 ? (
                'Completo'
            ) : (
                'Sin artículos'
            )}
            <ChevronRight
                aria-hidden="true"
                className="size-4 shrink-0 opacity-60 transition-opacity group-hover:opacity-100"
            />
        </Link>
    );
}

/**
 * An inactive vehicle does not warn, so it cannot say it is up to date.
 */
function maintenanceSummary(vehicle: Vehicle): string {
    if (!vehicle.is_active) {
        return 'Sin avisos';
    }

    return vehicle.scheduled_services_count > 0 ? 'Al día' : 'Sin programar';
}

function VehicleList({
    vehicles,
    editingVehicleId,
    onEdit,
}: {
    vehicles: Vehicle[];
    editingVehicleId: number | null;
    /** Null when the vehicles can only be looked at, without editing or deleting them. */
    onEdit: ((vehicleId: number) => void) | null;
}) {
    return (
        <div className="overflow-x-auto rounded-xl border bg-card">
            {vehicles.length === 0 ? (
                <p className="p-8 text-center text-sm text-muted-foreground">
                    Todavía no hay vehículos.
                </p>
            ) : (
                <table
                    aria-label="Listado de vehículos"
                    className="table-sticky-actions w-full text-sm"
                >
                    <thead className="bg-muted/50 text-left text-muted-foreground">
                        <tr>
                            <th scope="col" className="px-4 py-3 font-medium">
                                Vehículo
                            </th>
                            <th scope="col" className="px-4 py-3 font-medium">
                                Ocupación
                            </th>
                            <th scope="col" className="px-4 py-3 font-medium">
                                Mantenimiento
                            </th>
                            <th scope="col" className="px-4 py-3 font-medium">
                                Inventario
                            </th>
                            <th
                                scope="col"
                                className="px-4 py-3 text-right font-medium"
                            >
                                Tanque
                            </th>
                            <th
                                scope="col"
                                className="px-4 py-3 text-right font-medium"
                            >
                                Rendimiento
                            </th>
                            <th scope="col" className="px-4 py-3 font-medium">
                                Estado
                            </th>
                            <th
                                scope="col"
                                className="px-4 py-3 text-right font-medium"
                            >
                                Requisiciones
                            </th>
                            {onEdit && (
                                <th scope="col" className="w-px px-4 py-3">
                                    <span className="sr-only">Acciones</span>
                                </th>
                            )}
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {vehicles.map((vehicle) => (
                            <tr
                                key={vehicle.id}
                                data-editing={vehicle.id === editingVehicleId}
                                className="data-[editing=true]:bg-muted/50"
                            >
                                <td className="px-4 py-3">
                                    <Link
                                        href={maintenances(vehicle.id)}
                                        className="rounded-sm font-medium wrap-anywhere underline decoration-muted-foreground/50 underline-offset-4 outline-none hover:decoration-current focus-visible:ring-2 focus-visible:ring-ring"
                                    >
                                        {vehicle.model}
                                    </Link>
                                    <div className="font-mono text-xs whitespace-nowrap text-muted-foreground">
                                        {vehicle.plate_number ?? 'Sin placas'}
                                    </div>
                                    <DocumentExpiry vehicle={vehicle} />
                                </td>
                                <td className="px-4 py-3">
                                    <BookingNotes
                                        bookings={vehicle.bookings}
                                        className="min-w-52"
                                    />
                                </td>
                                <td className="px-4 py-3">
                                    <MaintenanceLink vehicle={vehicle} />
                                </td>
                                <td className="px-4 py-3">
                                    <InventoryLink vehicle={vehicle} />
                                </td>
                                <td className="px-4 py-3 text-right whitespace-nowrap tabular-nums">
                                    {formatNumber(vehicle.tank_capacity_liters)}{' '}
                                    L
                                </td>
                                <td className="px-4 py-3 text-right whitespace-nowrap tabular-nums">
                                    {formatNumber(vehicle.km_per_liter)} km/L
                                </td>
                                <td className="px-4 py-3">
                                    <Badge
                                        variant={
                                            vehicle.is_active
                                                ? 'secondary'
                                                : 'outline'
                                        }
                                    >
                                        {vehicle.is_active
                                            ? 'Activo'
                                            : 'Inactivo'}
                                    </Badge>
                                </td>
                                <td className="px-4 py-3 text-right tabular-nums">
                                    {vehicle.requisitions_count}
                                </td>
                                {onEdit && (
                                    <td className="px-4 py-2">
                                        <div className="flex justify-end gap-1">
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                aria-controls="vehicle-form"
                                                onClick={() =>
                                                    onEdit(vehicle.id)
                                                }
                                            >
                                                <Pencil />
                                                <span className="sr-only">
                                                    Editar {vehicle.model}
                                                </span>
                                            </Button>
                                            <DeleteCatalogItemDialog
                                                itemName={vehicle.model}
                                                description="El vehículo se borrará del catálogo. Esta acción no se puede deshacer."
                                                form={destroy.form(vehicle)}
                                                blockedReason={
                                                    vehicle.requisitions_count >
                                                    0
                                                        ? `No se puede eliminar: aparece en ${formatRequisitionCount(vehicle.requisitions_count)}. Desactívalo en su lugar.`
                                                        : vehicle.maintenances_count >
                                                            0
                                                          ? 'No se puede eliminar: tiene mantenimientos registrados. Desactívalo en su lugar.'
                                                          : vehicle.item_events_count >
                                                              0
                                                            ? 'No se puede eliminar: su inventario ya tiene historial. Desactívalo en su lugar.'
                                                            : undefined
                                                }
                                            />
                                        </div>
                                    </td>
                                )}
                            </tr>
                        ))}
                    </tbody>
                </table>
            )}
        </div>
    );
}

function VehicleForm({
    vehicle,
    onCancel,
    onSaved,
}: {
    vehicle?: Vehicle;
    onCancel: () => void;
    onSaved: () => void;
}) {
    const isEditing = vehicle !== undefined;

    return (
        <Card>
            <CardHeader>
                <h3 id="vehicle-form-title" className="font-semibold">
                    {isEditing ? 'Editar vehículo' : 'Nuevo vehículo'}
                </h3>
            </CardHeader>
            <CardContent>
                <Form
                    {...(isEditing ? update.form(vehicle) : store.form())}
                    id="vehicle-form"
                    aria-labelledby="vehicle-form-title"
                    options={{ preserveScroll: true }}
                    resetOnSuccess={!isEditing}
                    onSuccess={isEditing ? onSaved : undefined}
                    className="grid gap-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="vehicle-model" required>
                                    Modelo
                                </Label>
                                <Input
                                    id="vehicle-model"
                                    name="model"
                                    defaultValue={vehicle?.model}
                                    maxLength={100}
                                    required
                                    autoFocus={isEditing}
                                    autoComplete="off"
                                    placeholder="Nissan NP300"
                                    disabled={processing}
                                    aria-invalid={Boolean(errors.model)}
                                    aria-describedby={
                                        errors.model
                                            ? 'vehicle-model-error'
                                            : undefined
                                    }
                                />
                                <InputError
                                    id="vehicle-model-error"
                                    message={errors.model}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="vehicle-plate-number">
                                    Placas
                                </Label>
                                <Input
                                    id="vehicle-plate-number"
                                    name="plate_number"
                                    defaultValue={
                                        vehicle?.plate_number ?? undefined
                                    }
                                    maxLength={20}
                                    autoComplete="off"
                                    className="font-mono uppercase"
                                    disabled={processing}
                                    aria-invalid={Boolean(errors.plate_number)}
                                    aria-describedby={
                                        errors.plate_number
                                            ? 'vehicle-plate-number-error'
                                            : undefined
                                    }
                                />
                                <InputError
                                    id="vehicle-plate-number-error"
                                    message={errors.plate_number}
                                />
                            </div>

                            <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                                <div className="grid content-start gap-2">
                                    <Label
                                        htmlFor="vehicle-tank-capacity"
                                        required
                                    >
                                        Tanque (litros)
                                    </Label>
                                    <Input
                                        id="vehicle-tank-capacity"
                                        name="tank_capacity_liters"
                                        type="number"
                                        inputMode="decimal"
                                        step="0.01"
                                        min="0.01"
                                        max="9999.99"
                                        defaultValue={
                                            vehicle?.tank_capacity_liters
                                        }
                                        required
                                        disabled={processing}
                                        aria-invalid={Boolean(
                                            errors.tank_capacity_liters,
                                        )}
                                        aria-describedby={
                                            errors.tank_capacity_liters
                                                ? 'vehicle-tank-capacity-error'
                                                : undefined
                                        }
                                    />
                                    <InputError
                                        id="vehicle-tank-capacity-error"
                                        message={errors.tank_capacity_liters}
                                    />
                                </div>

                                <div className="grid content-start gap-2">
                                    <Label
                                        htmlFor="vehicle-km-per-liter"
                                        required
                                    >
                                        Rendimiento (km/L)
                                    </Label>
                                    <Input
                                        id="vehicle-km-per-liter"
                                        name="km_per_liter"
                                        type="number"
                                        inputMode="decimal"
                                        step="0.01"
                                        min="0.01"
                                        max="9999.99"
                                        defaultValue={vehicle?.km_per_liter}
                                        required
                                        disabled={processing}
                                        aria-invalid={Boolean(
                                            errors.km_per_liter,
                                        )}
                                        aria-describedby={
                                            errors.km_per_liter
                                                ? 'vehicle-km-per-liter-error'
                                                : undefined
                                        }
                                    />
                                    <InputError
                                        id="vehicle-km-per-liter-error"
                                        message={errors.km_per_liter}
                                    />
                                </div>
                            </div>

                            <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                                <div className="grid content-start gap-2">
                                    <Label
                                        htmlFor="vehicle-insurance-expires-on"
                                        required
                                    >
                                        Vence el seguro
                                    </Label>
                                    <Input
                                        id="vehicle-insurance-expires-on"
                                        name="insurance_expires_on"
                                        type="date"
                                        defaultValue={
                                            vehicle?.insurance_expires_on ??
                                            undefined
                                        }
                                        required
                                        disabled={processing}
                                        aria-invalid={Boolean(
                                            errors.insurance_expires_on,
                                        )}
                                        aria-describedby={
                                            errors.insurance_expires_on
                                                ? 'vehicle-insurance-expires-on-error'
                                                : undefined
                                        }
                                    />
                                    <InputError
                                        id="vehicle-insurance-expires-on-error"
                                        message={errors.insurance_expires_on}
                                    />
                                </div>

                                <div className="grid content-start gap-2">
                                    <Label htmlFor="vehicle-verification-expires-on">
                                        Vence la verificación
                                    </Label>
                                    <Input
                                        id="vehicle-verification-expires-on"
                                        name="verification_expires_on"
                                        type="date"
                                        defaultValue={
                                            vehicle?.verification_expires_on ??
                                            undefined
                                        }
                                        disabled={processing}
                                        aria-invalid={Boolean(
                                            errors.verification_expires_on,
                                        )}
                                        aria-describedby={
                                            errors.verification_expires_on
                                                ? 'vehicle-verification-expires-on-error'
                                                : undefined
                                        }
                                    />
                                    <InputError
                                        id="vehicle-verification-expires-on-error"
                                        message={errors.verification_expires_on}
                                    />
                                </div>
                            </div>

                            <div className="flex items-start gap-3">
                                <Checkbox
                                    id="vehicle-is-active"
                                    name="is_active"
                                    value="1"
                                    defaultChecked={vehicle?.is_active ?? true}
                                    disabled={processing}
                                    aria-describedby="vehicle-is-active-hint"
                                />
                                <div className="grid gap-1">
                                    <Label htmlFor="vehicle-is-active">
                                        Activo
                                    </Label>
                                    <p
                                        id="vehicle-is-active-hint"
                                        className="text-sm text-muted-foreground"
                                    >
                                        Solo los vehículos activos se pueden
                                        elegir en una requisición.
                                    </p>
                                </div>
                            </div>

                            <div className="flex flex-wrap justify-end gap-2">
                                {isEditing && (
                                    <Button
                                        type="button"
                                        variant="secondary"
                                        onClick={onCancel}
                                        disabled={processing}
                                    >
                                        Cancelar
                                    </Button>
                                )}
                                <Button type="submit" disabled={processing}>
                                    {isEditing
                                        ? 'Guardar cambios'
                                        : 'Crear vehículo'}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </CardContent>
        </Card>
    );
}

VehiclesIndex.layout = {
    breadcrumbs: [
        {
            title: 'Vehículos',
            href: index(),
        },
    ],
};
