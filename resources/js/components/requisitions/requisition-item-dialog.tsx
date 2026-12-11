import { Form } from '@inertiajs/react';
import { ReceiptText } from 'lucide-react';
import { useState } from 'react';
import {
    store,
    update,
} from '@/actions/App/Http/Controllers/RequisitionItemController';
import { BookingNotes } from '@/components/booking-notes';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { VehicleSelectItems } from '@/components/requisitions/vehicle-select-items';
import { ServiceWarnings } from '@/components/vehicles/service-warnings';
import { formatCurrency, formatNumber, formatUnit } from '@/lib/catalogs';
import { cn } from '@/lib/utils';
import type {
    CalculationMethod,
    ExpenseRateOption,
    RequestableExpenseType,
    RequisitionItem,
    RequisitionItemFormOptions,
} from '@/types';

type Errors = Partial<Record<string, string>>;

/**
 * How each calculation method gets its amount, shown under the fields.
 */
const formulaHints: Record<CalculationMethod, string> = {
    fuel_by_distance:
        'Importe = km ÷ rendimiento del vehículo × precio del litro × viajes.',
    per_person_meals: 'Importe = personas × precio × días × comidas al día.',
    per_person_daily: 'Importe = personas × precio por día × días.',
    per_night: 'Importe = precio por noche × noches.',
    fixed: 'Importe = precio unitario × cantidad.',
};

/**
 * Add an item to a draft, or change one. The amount is calculated on the server when saving.
 */
export function RequisitionItemDialog({
    open,
    onOpenChange,
    requisitionId,
    options,
    item,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    requisitionId: number;
    options: RequisitionItemFormOptions;
    item?: RequisitionItem;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                keepOpenOnOutsideClick
                className="gap-0 overflow-hidden p-0 sm:max-w-2xl"
            >
                <DialogHeader className="flex-row items-center gap-4 border-b px-6 py-5 text-left">
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-orange/15 text-brand-navy dark:text-brand-orange">
                        <ReceiptText className="size-5" />
                    </span>
                    <div className="grid gap-1">
                        <DialogTitle>
                            {item ? 'Editar partida' : 'Nueva partida'}
                        </DialogTitle>
                        <DialogDescription>
                            Elige el tipo de gasto; el importe se calcula al
                            guardar.
                        </DialogDescription>
                    </div>
                </DialogHeader>

                <ItemForm
                    key={item?.id ?? 'new'}
                    requisitionId={requisitionId}
                    options={options}
                    item={item}
                    onCancel={() => onOpenChange(false)}
                    onSaved={() => onOpenChange(false)}
                />
            </DialogContent>
        </Dialog>
    );
}

function ItemForm({
    requisitionId,
    options,
    item,
    onCancel,
    onSaved,
}: {
    requisitionId: number;
    options: RequisitionItemFormOptions;
    item?: RequisitionItem;
    onCancel: () => void;
    onSaved: () => void;
}) {
    const [expenseTypeId, setExpenseTypeId] = useState(
        item ? String(item.expense_type_id) : '',
    );
    const expenseType = options.expenseTypes.find(
        (type) => String(type.id) === expenseTypeId,
    );
    const sameType = item?.expense_type_id === expenseType?.id;

    return (
        <Form
            {...(item
                ? update.form({ requisition: requisitionId, item: item.id })
                : store.form(requisitionId))}
            options={{ preserveScroll: true }}
            onSuccess={onSaved}
        >
            {({ processing, errors }) => (
                <>
                    <div className="scrollbar-subtle grid max-h-[calc(100dvh-17rem)] grid-cols-1 gap-5 overflow-y-auto px-6 py-5 sm:max-h-[calc(100dvh-13rem)]">
                        <div className="grid gap-2">
                            <Label htmlFor="item-expense-type">
                                Tipo de gasto
                            </Label>
                            <Select
                                name="expense_type_id"
                                value={expenseTypeId || undefined}
                                onValueChange={setExpenseTypeId}
                                required
                                disabled={processing}
                            >
                                <SelectTrigger
                                    id="item-expense-type"
                                    className="w-full"
                                    aria-invalid={Boolean(
                                        errors.expense_type_id,
                                    )}
                                    aria-describedby={
                                        errors.expense_type_id
                                            ? 'item-expense-type-error'
                                            : undefined
                                    }
                                >
                                    <SelectValue placeholder="Elige el tipo de gasto" />
                                </SelectTrigger>
                                <SelectContent>
                                    {options.expenseTypes.map((type) => (
                                        <SelectItem
                                            key={type.id}
                                            value={String(type.id)}
                                        >
                                            {type.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError
                                id="item-expense-type-error"
                                message={errors.expense_type_id}
                            />
                        </div>

                        {expenseType && (
                            <MethodFields
                                key={expenseType.id}
                                expenseType={expenseType}
                                options={options}
                                item={sameType ? item : undefined}
                                errors={errors}
                                disabled={processing}
                            />
                        )}
                    </div>

                    <div className="flex flex-col-reverse gap-3 border-t bg-muted/40 px-6 py-4 sm:flex-row sm:items-center">
                        {expenseType && (
                            <p className="text-xs text-muted-foreground">
                                {formulaHints[expenseType.calculation_method]}
                            </p>
                        )}
                        <div className="flex shrink-0 justify-end gap-2 sm:ml-auto">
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
                                disabled={processing || !expenseType}
                            >
                                {processing && <Spinner />}
                                {item ? 'Guardar cambios' : 'Agregar partida'}
                            </Button>
                        </div>
                    </div>
                </>
            )}
        </Form>
    );
}

/**
 * The fields the expense type's calculation method needs, with sensible defaults for a new item.
 */
function MethodFields({
    expenseType,
    options,
    item,
    errors,
    disabled,
}: {
    expenseType: RequestableExpenseType;
    options: RequisitionItemFormOptions;
    item?: RequisitionItem;
    errors: Errors;
    disabled: boolean;
}) {
    const rates = expenseType.rates;

    switch (expenseType.calculation_method) {
        case 'fuel_by_distance':
            return (
                <FuelFields
                    options={options}
                    item={item}
                    rates={rates}
                    errors={errors}
                    disabled={disabled}
                />
            );
        case 'per_person_meals':
            return (
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <NumberField
                        name="people_count"
                        label="Personas"
                        defaultValue={String(item?.people_count ?? 1)}
                        step="1"
                        error={errors.people_count}
                        disabled={disabled}
                    />
                    <NumberField
                        name="days"
                        label="Días"
                        defaultValue={String(item?.days ?? options.tripDays)}
                        step="1"
                        error={errors.days}
                        disabled={disabled}
                    />
                    <NumberField
                        name="meals_per_day"
                        label="Comidas al día"
                        hint="Comida y cena. El desayuno va en su propia partida."
                        defaultValue={String(item?.meals_per_day ?? 2)}
                        step="1"
                        max="2"
                        error={errors.meals_per_day}
                        disabled={disabled}
                    />
                    <PriceField
                        name="unit_price"
                        label="Precio por comida"
                        defaultValue={item?.unit_price ?? rates[0]?.amount}
                        rates={rates}
                        error={errors.unit_price}
                        disabled={disabled}
                    />
                </div>
            );
        case 'per_person_daily':
            return (
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <NumberField
                        name="people_count"
                        label="Personas"
                        defaultValue={String(item?.people_count ?? 1)}
                        step="1"
                        error={errors.people_count}
                        disabled={disabled}
                    />
                    <NumberField
                        name="days"
                        label="Días"
                        defaultValue={String(item?.days ?? options.tripDays)}
                        step="1"
                        error={errors.days}
                        disabled={disabled}
                    />
                    <PriceField
                        name="unit_price"
                        label="Precio por persona al día"
                        defaultValue={item?.unit_price ?? rates[0]?.amount}
                        rates={rates}
                        error={errors.unit_price}
                        disabled={disabled}
                    />
                </div>
            );
        case 'per_night':
            return (
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <TextField
                        name="description"
                        label="Hospedaje"
                        optional
                        defaultValue={item?.description ?? ''}
                        placeholder="Por ejemplo, hotel en Monterrey"
                        error={errors.description}
                        disabled={disabled}
                        wide
                    />
                    <PriceField
                        name="unit_price"
                        label="Precio por noche"
                        defaultValue={item?.unit_price ?? rates[0]?.amount}
                        rates={rates}
                        error={errors.unit_price}
                        disabled={disabled}
                    />
                    <NumberField
                        name="quantity"
                        label="Noches"
                        defaultValue={wholeNumber(
                            item?.quantity,
                            Math.max(options.tripDays - 1, 1),
                        )}
                        step="1"
                        error={errors.quantity}
                        disabled={disabled}
                    />
                </div>
            );
        default:
            return (
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <TextField
                        name="description"
                        label="Descripción"
                        defaultValue={item?.description ?? ''}
                        placeholder="Por ejemplo, casetas Saltillo – Monterrey"
                        error={errors.description}
                        disabled={disabled}
                        wide
                    />
                    <PriceField
                        name="unit_price"
                        label="Precio unitario"
                        defaultValue={item?.unit_price ?? rates[0]?.amount}
                        rates={rates}
                        error={errors.unit_price}
                        disabled={disabled}
                    />
                    <NumberField
                        name="quantity"
                        label={quantityLabel(expenseType.default_unit)}
                        hint={quantityHints[expenseType.code]}
                        defaultValue={
                            item ? String(Number(item.quantity)) : '1'
                        }
                        step="0.01"
                        error={errors.quantity}
                        disabled={disabled}
                    />
                </div>
            );
    }
}

/**
 * "Cantidad de tickets", or just "Cantidad" for a lump-sum unit.
 */
function quantityLabel(unit: string): string {
    const units = formatUnit(unit, 2);

    return units === '' ? 'Cantidad' : `Cantidad de ${units}`;
}

/**
 * How to count the quantity of the expense types where it is not obvious.
 */
const quantityHints: Record<string, string> = {
    tolls: 'Cada vez que pagas una caseta es un ticket: ida y vuelta por una caseta son 2.',
};

function FuelFields({
    options,
    item,
    rates,
    errors,
    disabled,
}: {
    options: RequisitionItemFormOptions;
    item?: RequisitionItem;
    rates: ExpenseRateOption[];
    errors: Errors;
    disabled: boolean;
}) {
    const [vehicleId, setVehicleId] = useState(
        item?.vehicle_id
            ? String(item.vehicle_id)
            : options.vehicleId
              ? String(options.vehicleId)
              : options.vehicles.length === 1
                ? String(options.vehicles[0].id)
                : '',
    );
    const vehicle = options.vehicles.find(
        (option) => String(option.id) === vehicleId,
    );

    return (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div className="grid grid-cols-1 content-start gap-2 sm:col-span-2">
                <Label htmlFor="item-vehicle">Vehículo</Label>
                <Select
                    name="vehicle_id"
                    value={vehicleId || undefined}
                    onValueChange={setVehicleId}
                    required
                    disabled={disabled}
                >
                    <SelectTrigger
                        id="item-vehicle"
                        className="w-full"
                        aria-invalid={Boolean(errors.vehicle_id)}
                        aria-describedby={
                            errors.vehicle_id ? 'item-vehicle-error' : undefined
                        }
                    >
                        <SelectValue placeholder="Elige el vehículo" />
                    </SelectTrigger>
                    <SelectContent className="max-w-(--radix-select-content-available-width)">
                        <VehicleSelectItems
                            vehicles={options.vehicles}
                            trip={options.trip}
                            value={vehicleId}
                        />
                    </SelectContent>
                </Select>
                {vehicle && (
                    <BookingNotes
                        bookings={vehicle.bookings}
                        trip={options.trip}
                    />
                )}
                {vehicle && (
                    <ServiceWarnings services={vehicle.service_warnings} />
                )}
                {vehicle && (
                    <p className="text-xs text-muted-foreground">
                        Tanque de {formatNumber(vehicle.tank_capacity_liters)} L
                        · rinde {formatNumber(vehicle.km_per_liter)} km por
                        litro
                    </p>
                )}
                <InputError
                    id="item-vehicle-error"
                    message={errors.vehicle_id}
                />
            </div>
            <TextField
                name="origin"
                label="Origen"
                defaultValue={item?.origin ?? 'Saltillo, Coah.'}
                error={errors.origin}
                disabled={disabled}
            />
            <TextField
                name="destination"
                label="Destino"
                defaultValue={item?.destination ?? ''}
                placeholder="Por ejemplo, Monterrey, N.L."
                error={errors.destination}
                disabled={disabled}
            />
            <NumberField
                name="distance_km"
                label="Distancia por viaje (km)"
                defaultValue={item?.distance_km ?? ''}
                step="0.01"
                error={errors.distance_km}
                disabled={disabled}
            />
            <NumberField
                name="quantity"
                label="Viajes"
                hint="Ida y vuelta son 2 viajes."
                defaultValue={wholeNumber(item?.quantity, 2)}
                step="1"
                error={errors.quantity}
                disabled={disabled}
            />
            <PriceField
                name="fuel_price_per_liter"
                label="Precio del litro"
                defaultValue={item?.fuel_price_per_liter ?? rates[0]?.amount}
                rates={rates}
                error={errors.fuel_price_per_liter}
                disabled={disabled}
            />
        </div>
    );
}

/**
 * "2.00" from the server as "2" for the fields that only take whole numbers.
 */
function wholeNumber(value: string | undefined, fallback: number): string {
    return String(value === undefined ? fallback : Math.round(Number(value)));
}

function TextField({
    name,
    label,
    defaultValue,
    placeholder,
    optional = false,
    wide = false,
    error,
    disabled,
}: {
    name: string;
    label: string;
    defaultValue: string;
    placeholder?: string;
    optional?: boolean;
    wide?: boolean;
    error?: string;
    disabled: boolean;
}) {
    const id = `item-${name}`;

    return (
        <div
            className={cn('grid content-start gap-2', wide && 'sm:col-span-2')}
        >
            <Label htmlFor={id}>
                {label}
                {optional && (
                    <span className="font-normal text-muted-foreground">
                        {' '}
                        (opcional)
                    </span>
                )}
            </Label>
            <Input
                id={id}
                name={name}
                defaultValue={defaultValue}
                placeholder={placeholder}
                required={!optional}
                maxLength={255}
                disabled={disabled}
                aria-invalid={Boolean(error)}
                aria-describedby={error ? `${id}-error` : undefined}
            />
            <InputError id={`${id}-error`} message={error} />
        </div>
    );
}

function NumberField({
    name,
    label,
    hint,
    defaultValue,
    step,
    max,
    error,
    disabled,
}: {
    name: string;
    label: string;
    hint?: string;
    defaultValue: string;
    step: string;
    max?: string;
    error?: string;
    disabled: boolean;
}) {
    const id = `item-${name}`;

    return (
        <div className="grid content-start gap-2">
            <Label htmlFor={id}>{label}</Label>
            <Input
                id={id}
                name={name}
                type="number"
                inputMode="decimal"
                min="0"
                max={max}
                step={step}
                defaultValue={defaultValue}
                required
                disabled={disabled}
                aria-invalid={Boolean(error)}
                aria-describedby={
                    [hint && `${id}-hint`, error && `${id}-error`]
                        .filter(Boolean)
                        .join(' ') || undefined
                }
            />
            {hint && (
                <p id={`${id}-hint`} className="text-xs text-muted-foreground">
                    {hint}
                </p>
            )}
            <InputError id={`${id}-error`} message={error} />
        </div>
    );
}

/**
 * A price input with the rates in force as shortcuts. Picking a rate fills in its amount.
 */
function PriceField({
    name,
    label,
    defaultValue,
    rates,
    error,
    disabled,
}: {
    name: string;
    label: string;
    defaultValue?: string;
    rates: ExpenseRateOption[];
    error?: string;
    disabled: boolean;
}) {
    const [price, setPrice] = useState(defaultValue ?? '');
    const id = `item-${name}`;

    return (
        <div className="grid content-start gap-2">
            <Label htmlFor={id}>{label}</Label>
            <div className="relative">
                <span className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-sm text-muted-foreground">
                    $
                </span>
                <Input
                    id={id}
                    name={name}
                    type="number"
                    inputMode="decimal"
                    min="0"
                    step="0.01"
                    value={price}
                    onChange={(event) => setPrice(event.target.value)}
                    required
                    disabled={disabled}
                    aria-invalid={Boolean(error)}
                    aria-describedby={error ? `${id}-error` : undefined}
                    className="pl-6"
                />
            </div>
            {rates.length > 0 && (
                <div className="flex flex-wrap gap-1.5">
                    {rates.map((rate) => (
                        <button
                            key={rate.id}
                            type="button"
                            onClick={() => setPrice(rate.amount)}
                            disabled={disabled}
                            aria-pressed={price === rate.amount}
                            className="rounded-full border px-2.5 py-0.5 text-xs text-muted-foreground transition-colors hover:bg-muted aria-pressed:border-foreground/40 aria-pressed:bg-muted aria-pressed:text-foreground"
                        >
                            {rate.name} · {formatCurrency(rate.amount)}
                        </button>
                    ))}
                </div>
            )}
            <InputError id={`${id}-error`} message={error} />
        </div>
    );
}
