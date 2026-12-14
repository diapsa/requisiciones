import { Form } from '@inertiajs/react';
import {
    FilePen,
    FilePlus2,
    Hash,
    ReceiptText,
    StickyNote,
} from 'lucide-react';
import { useState } from 'react';
import {
    store,
    update,
} from '@/actions/App/Http/Controllers/RequisitionController';
import { BookingNotes } from '@/components/booking-notes';
import InputError from '@/components/input-error';
import { MissingBankAccountNotice } from '@/components/requisitions/missing-bank-account-notice';
import { VehicleSelectItems } from '@/components/requisitions/vehicle-select-items';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label, RequiredMark } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import type {
    CodeOption,
    RequisitionFormOptions,
    RequisitionFormValues,
    TripDates,
    VehicleOption,
} from '@/types';

/**
 * Same look as the Input component, for the multi-line service description.
 */
const textareaClassName =
    'flex min-h-20 w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs transition-[color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/70 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-destructive/20 md:text-sm dark:aria-invalid:ring-destructive/40';

/**
 * The answer of a trip that does not take a company vehicle.
 */
const NO_VEHICLE = 'none';

/**
 * Whether the expenses will have an invoice. An NC requisition has its deposit from another account and takes neither
 * vehicle nor equipment (docs/reglas-de-negocio.md#requisiciones-nc).
 */
const deductibleAnswers = [
    {
        value: '1',
        label: 'Sí, con factura',
        hint: 'Los gastos se comprueban con factura.',
        icon: ReceiptText,
        tone: 'border-emerald-600 bg-emerald-600/10 text-emerald-700 dark:border-emerald-400 dark:text-emerald-300',
    },
    {
        value: '0',
        label: 'No, es NC',
        hint: 'Lo que no tiene factura, como Airbnb o fondas. Su depósito sale de otra cuenta y no lleva vehículo ni equipos.',
        icon: StickyNote,
        tone: 'border-amber-600 bg-amber-500/15 text-amber-800 dark:border-amber-400 dark:text-amber-300',
    },
];

/**
 * Create a draft, or change the trip data of one, without leaving the page.
 */
export function RequisitionFormDialog({
    open,
    onOpenChange,
    options,
    requisition,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    options: RequisitionFormOptions;
    requisition?: RequisitionFormValues;
}) {
    const HeaderIcon = requisition ? FilePen : FilePlus2;

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                keepOpenOnOutsideClick
                className="gap-0 overflow-hidden p-0 sm:max-w-2xl"
            >
                <DialogHeader className="flex-row items-center gap-4 border-b px-6 py-5 text-left">
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-orange/15 text-brand-navy dark:text-brand-orange">
                        <HeaderIcon className="size-5" />
                    </span>
                    <div className="grid gap-1">
                        <DialogTitle>
                            {requisition
                                ? 'Editar datos del viaje'
                                : 'Nueva requisición'}
                        </DialogTitle>
                        <DialogDescription>
                            {requisition
                                ? `Borrador ${requisition.number}. Puedes cambiarlo mientras no se envíe.`
                                : 'Se guarda como borrador y después agregas las partidas.'}
                        </DialogDescription>
                    </div>
                </DialogHeader>

                <RequisitionForm
                    key={requisition?.id ?? 'new'}
                    options={options}
                    requisition={requisition}
                    onCancel={() => onOpenChange(false)}
                    onSaved={() => onOpenChange(false)}
                />
            </DialogContent>
        </Dialog>
    );
}

function RequisitionForm({
    options,
    requisition,
    onCancel,
    onSaved,
}: {
    options: RequisitionFormOptions;
    requisition?: RequisitionFormValues;
    onCancel: () => void;
    onSaved: () => void;
}) {
    const isEditing = requisition !== undefined;
    const [businessUnitId, setBusinessUnitId] = useState(
        initialValue(requisition?.business_unit_id, options.businessUnits),
    );
    const [projectId, setProjectId] = useState(
        initialValue(requisition?.project_id, options.projects),
    );
    const [isDeductible, setIsDeductible] = useState(
        requisition?.is_deductible ?? true,
    );
    const [trip, setTrip] = useState({
        starts_on: requisition?.starts_on ?? '',
        ends_on: requisition?.ends_on ?? '',
    });
    const hasBankAccount = options.bankAccounts.length > 0;
    const folioPreview = [
        requisition ? String(requisition.sequence).padStart(3, '0') : '###',
        findCode(options.businessUnits, businessUnitId) ?? 'UNIDAD',
        findCode(options.projects, projectId) ?? 'PROYECTO',
    ].join('_');

    return (
        <Form
            {...(isEditing ? update.form(requisition) : store.form())}
            options={{ preserveScroll: true }}
            transform={(data) => ({
                ...data,
                vehicle_id:
                    data.vehicle_id === NO_VEHICLE ? null : data.vehicle_id,
            })}
            onSuccess={onSaved}
        >
            {({ processing, errors }) => (
                <>
                    <div className="scrollbar-subtle grid max-h-[calc(100dvh-17rem)] grid-cols-1 gap-5 overflow-y-auto px-6 py-5 sm:max-h-[calc(100dvh-13rem)]">
                        <div className="flex flex-wrap items-center gap-x-3 gap-y-1 rounded-lg border bg-muted/40 px-3 py-2">
                            <Hash className="size-4 shrink-0 text-muted-foreground" />
                            <span className="text-sm text-muted-foreground">
                                Folio
                            </span>
                            <span className="font-mono font-semibold wrap-anywhere">
                                {folioPreview}
                            </span>
                            <span className="text-xs text-muted-foreground sm:ml-auto">
                                {isEditing ? 'Conserva su consecutivo' : ''}
                            </span>
                        </div>

                        {!hasBankAccount && <MissingBankAccountNotice />}

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <DeductibleField
                                isDeductible={isDeductible}
                                onChange={setIsDeductible}
                                error={errors.is_deductible}
                                disabled={processing}
                            />
                            <CatalogSelect
                                id="requisition-business-unit"
                                name="business_unit_id"
                                label="Unidad de negocio"
                                options={options.businessUnits.map((unit) => ({
                                    value: String(unit.id),
                                    label: `${unit.code} · ${unit.name}`,
                                }))}
                                defaultValue={businessUnitId || undefined}
                                onValueChange={setBusinessUnitId}
                                error={errors.business_unit_id}
                                disabled={processing}
                            />
                            <CatalogSelect
                                id="requisition-project"
                                name="project_id"
                                label="Proyecto"
                                options={options.projects.map((project) => ({
                                    value: String(project.id),
                                    label: `${project.code} · ${project.name}`,
                                }))}
                                defaultValue={projectId || undefined}
                                onValueChange={setProjectId}
                                error={errors.project_id}
                                disabled={processing}
                            />
                            <CatalogSelect
                                id="requisition-department"
                                name="department_id"
                                label="Área"
                                options={options.departments.map(
                                    (department) => ({
                                        value: String(department.id),
                                        label: department.name,
                                    }),
                                )}
                                defaultValue={initialValue(
                                    requisition?.department_id,
                                    options.departments,
                                )}
                                error={errors.department_id}
                                disabled={processing}
                            />
                            <CatalogSelect
                                id="requisition-bank-account"
                                name="bank_account_id"
                                label="Cuenta para el depósito"
                                options={options.bankAccounts.map(
                                    (bankAccount) => ({
                                        value: String(bankAccount.id),
                                        label: bankAccount.label,
                                    }),
                                )}
                                defaultValue={initialValue(
                                    requisition?.bank_account_id,
                                    options.bankAccounts,
                                )}
                                placeholder={
                                    hasBankAccount
                                        ? 'Elige una cuenta'
                                        : 'Sin cuentas activas'
                                }
                                error={errors.bank_account_id}
                                disabled={processing || !hasBankAccount}
                            />

                            <div className="grid gap-2 sm:col-span-2">
                                <Label
                                    htmlFor="requisition-service-description"
                                    required
                                >
                                    Descripción del servicio
                                </Label>
                                <textarea
                                    id="requisition-service-description"
                                    name="service_description"
                                    defaultValue={
                                        requisition?.service_description
                                    }
                                    maxLength={2000}
                                    required
                                    placeholder="Qué se va a hacer en el viaje"
                                    disabled={processing}
                                    aria-invalid={Boolean(
                                        errors.service_description,
                                    )}
                                    aria-describedby={
                                        errors.service_description
                                            ? 'requisition-service-description-error'
                                            : undefined
                                    }
                                    className={textareaClassName}
                                />
                                <InputError
                                    id="requisition-service-description-error"
                                    message={errors.service_description}
                                />
                            </div>

                            <DateField
                                id="requisition-starts-on"
                                name="starts_on"
                                label="Inicio del servicio"
                                defaultValue={trip.starts_on}
                                onChange={(starts_on) =>
                                    setTrip({ ...trip, starts_on })
                                }
                                error={errors.starts_on}
                                disabled={processing}
                            />
                            <DateField
                                id="requisition-ends-on"
                                name="ends_on"
                                label="Fin del servicio"
                                defaultValue={trip.ends_on}
                                onChange={(ends_on) =>
                                    setTrip({ ...trip, ends_on })
                                }
                                error={errors.ends_on}
                                disabled={processing}
                            />
                            {isDeductible && (
                                <VehicleField
                                    vehicles={options.vehicles}
                                    trip={trip}
                                    savedId={
                                        requisition?.is_deductible
                                            ? requisition.vehicle_id
                                            : undefined
                                    }
                                    error={errors.vehicle_id}
                                    disabled={processing}
                                />
                            )}
                        </div>
                    </div>

                    <div className="flex flex-col-reverse gap-3 border-t bg-muted/40 px-6 py-4 sm:flex-row sm:items-center sm:justify-end">
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={onCancel}
                            disabled={processing}
                        >
                            Cancelar
                        </Button>
                        <Button
                            type="submit"
                            disabled={processing || !hasBankAccount}
                        >
                            {processing && <Spinner />}
                            {isEditing ? 'Guardar cambios' : 'Guardar borrador'}
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}

/**
 * The saved value when editing; when creating, the only option if there is just one, so nobody picks it by hand.
 */
function initialValue(
    savedId: number | undefined,
    options: { id: number }[],
): string | undefined {
    if (savedId !== undefined) {
        return String(savedId);
    }

    return options.length === 1 ? String(options[0].id) : undefined;
}

function findCode(
    options: CodeOption[],
    id: string | undefined,
): string | undefined {
    return options.find((option) => String(option.id) === id)?.code;
}

/**
 * A labelled Radix select that submits its value with the form, with its error below.
 */
function CatalogSelect({
    id,
    name,
    label,
    options,
    defaultValue,
    onValueChange,
    placeholder = 'Elige una opción',
    error,
    disabled,
}: {
    id: string;
    name: string;
    label: string;
    options: { value: string; label: string }[];
    defaultValue?: string;
    onValueChange?: (value: string) => void;
    placeholder?: string;
    error?: string;
    disabled: boolean;
}) {
    return (
        <div className="grid content-start gap-2">
            <Label htmlFor={id} required>
                {label}
            </Label>
            <Select
                name={name}
                defaultValue={defaultValue}
                onValueChange={onValueChange}
                required
                disabled={disabled}
            >
                <SelectTrigger
                    id={id}
                    className="w-full"
                    aria-invalid={Boolean(error)}
                    aria-describedby={error ? `${id}-error` : undefined}
                >
                    <SelectValue placeholder={placeholder} />
                </SelectTrigger>
                <SelectContent>
                    {options.map((option) => (
                        <SelectItem key={option.value} value={option.value}>
                            {option.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
            <InputError id={`${id}-error`} message={error} />
        </div>
    );
}

function DateField({
    id,
    name,
    label,
    defaultValue,
    onChange,
    error,
    disabled,
}: {
    id: string;
    name: string;
    label: string;
    defaultValue?: string;
    onChange: (value: string) => void;
    error?: string;
    disabled: boolean;
}) {
    return (
        <div className="grid content-start gap-2">
            <Label htmlFor={id} required>
                {label}
            </Label>
            <Input
                id={id}
                name={name}
                type="date"
                defaultValue={defaultValue}
                onChange={(event) => onChange(event.target.value)}
                required
                disabled={disabled}
                aria-invalid={Boolean(error)}
                aria-describedby={error ? `${id}-error` : undefined}
            />
            <InputError id={`${id}-error`} message={error} />
        </div>
    );
}

/**
 * Comprobable or NC, as two large buttons; the hint under them says what the chosen one means.
 */
function DeductibleField({
    isDeductible,
    onChange,
    error,
    disabled,
}: {
    isDeductible: boolean;
    onChange: (isDeductible: boolean) => void;
    error?: string;
    disabled: boolean;
}) {
    const answer = isDeductible ? '1' : '0';
    const chosen = deductibleAnswers.find((option) => option.value === answer);

    return (
        <fieldset className="grid gap-1.5 sm:col-span-2">
            <legend className="mb-1.5 text-sm font-medium">
                ¿Es comprobable?
                <RequiredMark />
            </legend>
            <div className="grid grid-cols-2 gap-2">
                {deductibleAnswers.map((option) => (
                    <label
                        key={option.value}
                        className={cn(
                            'relative flex h-12 cursor-pointer items-center justify-center gap-1.5 rounded-xl border bg-card text-sm font-medium text-muted-foreground transition-colors select-none focus-within:ring-[3px] focus-within:ring-ring/70 hover:bg-muted/60',
                            answer === option.value &&
                                cn('border-2 font-semibold', option.tone),
                            disabled && 'pointer-events-none opacity-50',
                        )}
                    >
                        <input
                            type="radio"
                            name="is_deductible"
                            value={option.value}
                            checked={answer === option.value}
                            onChange={() => onChange(option.value === '1')}
                            disabled={disabled}
                            className="sr-only"
                        />
                        <option.icon className="size-4 shrink-0" />
                        {option.label}
                    </label>
                ))}
            </div>
            <p className="text-xs text-muted-foreground">{chosen?.hint}</p>
            <InputError message={error} />
        </fieldset>
    );
}

/**
 * Which company vehicle the trip takes, asked even when it needs no fuel. It starts unanswered, so nobody forgets it.
 */
function VehicleField({
    vehicles,
    trip,
    savedId,
    error,
    disabled,
}: {
    vehicles: VehicleOption[];
    trip: TripDates;
    /** Null when the saved draft takes none; undefined when creating one. */
    savedId: number | null | undefined;
    error?: string;
    disabled: boolean;
}) {
    const id = 'requisition-vehicle';
    const [value, setValue] = useState(
        savedId === undefined
            ? ''
            : savedId !== null &&
                vehicles.some((option) => option.id === savedId)
              ? String(savedId)
              : NO_VEHICLE,
    );
    const vehicle = vehicles.find((option) => String(option.id) === value);

    return (
        <div className="grid grid-cols-1 content-start gap-2 sm:col-span-2">
            <Label htmlFor={id} required>
                ¿Qué vehículo de la empresa te llevas?
            </Label>
            <Select
                name="vehicle_id"
                value={value || undefined}
                onValueChange={setValue}
                required
                disabled={disabled}
            >
                <SelectTrigger
                    id={id}
                    className="w-full"
                    aria-invalid={Boolean(error)}
                    aria-describedby={error ? `${id}-error` : `${id}-hint`}
                >
                    <SelectValue placeholder="Elige una opción" />
                </SelectTrigger>
                <SelectContent className="max-w-(--radix-select-content-available-width)">
                    <SelectItem value={NO_VEHICLE}>Ninguno</SelectItem>
                    <VehicleSelectItems
                        vehicles={vehicles}
                        trip={trip}
                        value={value}
                    />
                </SelectContent>
            </Select>
            {vehicle && (
                <BookingNotes bookings={vehicle.bookings} trip={trip} />
            )}
            <p id={`${id}-hint`} className="text-xs text-muted-foreground">
                Elígelo aunque no pidas gasolina. Quedará ocupado en esas fechas
                cuando envíes la requisición.
            </p>
            <InputError id={`${id}-error`} message={error} />
        </div>
    );
}
