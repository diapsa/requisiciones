import { Form } from '@inertiajs/react';
import { FileCode2, FileUp, ReceiptText, Sparkles } from 'lucide-react';
import { useState } from 'react';
import {
    store,
    update,
} from '@/actions/App/Http/Controllers/ExpenseReports/ExpenseController';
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
import { formatCurrency, today } from '@/lib/catalogs';
import { readCfdi } from '@/lib/cfdi';
import { cn } from '@/lib/utils';
import type { Expense, ExpenseFormOptions, ReceiptType } from '@/types';

const acceptedReceiptTypes = 'application/pdf,image/jpeg,image/png,image/webp';

const textareaClassName =
    'flex min-h-20 w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs transition-[color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/70 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-destructive/20 md:text-sm dark:aria-invalid:ring-destructive/40';

/**
 * What to ask for each kind of receipt (docs/reglas-de-negocio.md#políticas-compromisos-del-solicitante).
 */
const receiptHints: Record<ReceiptType, string> = {
    cfdi_invoice:
        'Sube el XML y llenamos los datos por ti. Después adjunta el PDF.',
    non_fiscal_receipt:
        'Solo se aceptan dentro de los límites de la política; explica por qué no hay factura.',
    no_receipt:
        'Solo si en el lugar no es posible obtener factura ni ticket; avisa antes a administración.',
};

/**
 * Add an invoice or ticket to a draft report, or change one, without leaving the page.
 */
export function ExpenseDialog({
    open,
    onOpenChange,
    expenseReportId,
    options,
    expense,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    expenseReportId: number;
    options: ExpenseFormOptions;
    expense?: Expense;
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
                            {expense ? 'Editar gasto' : 'Agregar gasto'}
                        </DialogTitle>
                        <DialogDescription>
                            Una factura o ticket por gasto, con su tipo de
                            gasto.
                        </DialogDescription>
                    </div>
                </DialogHeader>

                <ExpenseForm
                    key={expense?.id ?? 'new'}
                    expenseReportId={expenseReportId}
                    options={options}
                    expense={expense}
                    onCancel={() => onOpenChange(false)}
                    onSaved={() => onOpenChange(false)}
                />
            </DialogContent>
        </Dialog>
    );
}

function ExpenseForm({
    expenseReportId,
    options,
    expense,
    onCancel,
    onSaved,
}: {
    expenseReportId: number;
    options: ExpenseFormOptions;
    expense?: Expense;
    onCancel: () => void;
    onSaved: () => void;
}) {
    const [expenseTypeId, setExpenseTypeId] = useState(
        expense ? String(expense.expense_type_id) : '',
    );
    const [peopleCount, setPeopleCount] = useState(
        String(expense?.people_count ?? 1),
    );
    const [receiptType, setReceiptType] = useState<ReceiptType>(
        expense?.receipt_type ?? 'cfdi_invoice',
    );
    const [incurredOn, setIncurredOn] = useState(
        expense?.incurred_on ?? today(),
    );
    const [vendorName, setVendorName] = useState(expense?.vendor_name ?? '');
    const [totalAmount, setTotalAmount] = useState(expense?.total_amount ?? '');
    const [taxAmount, setTaxAmount] = useState(
        expense && expense.tax_amount !== '0.00' ? expense.tax_amount : '',
    );
    const [invoiceNumber, setInvoiceNumber] = useState(
        expense?.invoice_number ?? '',
    );
    const [cfdiUuid, setCfdiUuid] = useState(expense?.cfdi_uuid ?? '');
    const [issuerRfc, setIssuerRfc] = useState(expense?.issuer_rfc ?? '');
    const [xmlStatus, setXmlStatus] = useState<string | null>(null);

    const isInvoice = receiptType === 'cfdi_invoice';
    const capPerPerson =
        options.expenseTypes.find((type) => String(type.id) === expenseTypeId)
            ?.cap_per_person ?? null;
    const exceedsCap =
        isInvoice &&
        capPerPerson !== null &&
        Number(peopleCount) >= 1 &&
        Number(totalAmount) > Number(capPerPerson) * Number(peopleCount);
    const needsJustification = !isInvoice || exceedsCap;
    const hasReceiptFile = receiptType !== 'no_receipt';

    async function fillFromXml(file: File | undefined) {
        if (!file) {
            setXmlStatus(null);

            return;
        }

        const cfdi = await readCfdi(file);

        if (!cfdi) {
            setXmlStatus('No pudimos leer el XML; captura los datos a mano.');

            return;
        }

        if (cfdi.uuid) setCfdiUuid(cfdi.uuid);
        if (cfdi.issuerRfc) setIssuerRfc(cfdi.issuerRfc);
        if (cfdi.issuerName) setVendorName(cfdi.issuerName);
        if (cfdi.date) setIncurredOn(cfdi.date);
        if (cfdi.total) setTotalAmount(cfdi.total);
        if (cfdi.tax) setTaxAmount(cfdi.tax);
        if (cfdi.invoiceNumber) setInvoiceNumber(cfdi.invoiceNumber);
        setXmlStatus('Llenamos los datos con el XML. Revisa que estén bien.');
    }

    return (
        <Form
            {...(expense
                ? update.form({
                      expenseReport: expenseReportId,
                      expense: expense.id,
                  })
                : store.form(expenseReportId))}
            options={{ preserveScroll: true }}
            onSuccess={onSaved}
        >
            {({ processing, errors, progress }) => (
                <>
                    <div className="scrollbar-subtle grid max-h-[calc(100dvh-17rem)] gap-5 overflow-y-auto px-6 py-5 sm:max-h-[calc(100dvh-13rem)]">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid content-start gap-2 sm:col-span-2">
                                <Label htmlFor="expense-type">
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
                                        id="expense-type"
                                        className="w-full"
                                        aria-invalid={Boolean(
                                            errors.expense_type_id,
                                        )}
                                    >
                                        <SelectValue placeholder="Elige el rubro" />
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
                                <InputError message={errors.expense_type_id} />
                            </div>

                            <fieldset className="grid gap-2 sm:col-span-2">
                                <legend className="mb-2 text-sm font-medium">
                                    Comprobante
                                </legend>
                                <div className="grid gap-2 sm:grid-cols-3">
                                    {options.receiptTypes.map((option) => (
                                        <label
                                            key={option.value}
                                            className="flex cursor-pointer items-center justify-center rounded-lg border px-3 py-2 text-sm font-medium transition-colors hover:bg-muted/50 has-checked:border-brand-orange has-checked:bg-brand-orange/10 has-checked:text-brand-navy has-focus-visible:ring-[3px] has-focus-visible:ring-ring/70 dark:has-checked:text-brand-orange"
                                        >
                                            <input
                                                type="radio"
                                                name="receipt_type"
                                                value={option.value}
                                                checked={
                                                    receiptType === option.value
                                                }
                                                onChange={() =>
                                                    setReceiptType(option.value)
                                                }
                                                disabled={processing}
                                                className="sr-only"
                                            />
                                            {option.label}
                                        </label>
                                    ))}
                                </div>
                                <p className="text-xs text-muted-foreground">
                                    {receiptHints[receiptType]}
                                </p>
                                <InputError message={errors.receipt_type} />
                            </fieldset>

                            {isInvoice && (
                                <FileField
                                    id="expense-xml"
                                    name="xml"
                                    label="XML de la factura"
                                    optional
                                    icon={FileCode2}
                                    accept=".xml,application/xml,text/xml"
                                    placeholder="Elige el archivo .xml"
                                    hint={
                                        expense?.has_xml
                                            ? 'Ya tiene su XML; sube otro solo para reemplazarlo.'
                                            : 'Opcional, pero llena los datos por ti.'
                                    }
                                    status={xmlStatus}
                                    error={errors.xml}
                                    disabled={processing}
                                    onFile={fillFromXml}
                                />
                            )}

                            <TextInput
                                id="expense-vendor"
                                name="vendor_name"
                                label="Establecimiento"
                                value={vendorName}
                                onChange={setVendorName}
                                maxLength={200}
                                placeholder="Por ejemplo, Restaurante La Mesa"
                                error={errors.vendor_name}
                                disabled={processing}
                                wide
                            />

                            <TextInput
                                id="expense-incurred-on"
                                name="incurred_on"
                                label="Fecha del gasto"
                                type="date"
                                max={today()}
                                value={incurredOn}
                                onChange={setIncurredOn}
                                error={errors.incurred_on}
                                disabled={processing}
                            />

                            <MoneyInput
                                id="expense-total"
                                name="total_amount"
                                label="Total"
                                value={totalAmount}
                                onChange={setTotalAmount}
                                required
                                error={errors.total_amount}
                                disabled={processing}
                            />

                            <MoneyInput
                                id="expense-tax"
                                name="tax_amount"
                                label="IVA"
                                optional
                                value={taxAmount}
                                onChange={setTaxAmount}
                                error={errors.tax_amount}
                                disabled={processing}
                            />

                            {capPerPerson !== null && (
                                <div className="grid content-start gap-2 sm:col-span-2">
                                    <Label htmlFor="expense-people-count">
                                        Personas
                                    </Label>
                                    <Input
                                        id="expense-people-count"
                                        name="people_count"
                                        type="number"
                                        inputMode="numeric"
                                        min="1"
                                        max="50"
                                        step="1"
                                        value={peopleCount}
                                        onChange={(event) =>
                                            setPeopleCount(event.target.value)
                                        }
                                        required
                                        disabled={processing}
                                        className="sm:max-w-40"
                                        aria-invalid={Boolean(
                                            errors.people_count,
                                        )}
                                        aria-describedby="expense-people-count-hint"
                                    />
                                    <p
                                        id="expense-people-count-hint"
                                        className="text-xs text-muted-foreground"
                                    >
                                        Con factura, el tope es de{' '}
                                        {formatCurrency(capPerPerson)} por
                                        persona; si se pasa, explica por qué.
                                    </p>
                                    <InputError message={errors.people_count} />
                                </div>
                            )}

                            {isInvoice && (
                                <>
                                    <TextInput
                                        id="expense-invoice-number"
                                        name="invoice_number"
                                        label="Serie y folio"
                                        optional
                                        value={invoiceNumber}
                                        onChange={setInvoiceNumber}
                                        maxLength={100}
                                        error={errors.invoice_number}
                                        disabled={processing}
                                    />
                                    <TextInput
                                        id="expense-uuid"
                                        name="cfdi_uuid"
                                        label="Folio fiscal (UUID)"
                                        value={cfdiUuid}
                                        onChange={setCfdiUuid}
                                        maxLength={36}
                                        placeholder="6F9619FF-8B86-D011-B42D-00C04FC964FF"
                                        error={errors.cfdi_uuid}
                                        disabled={processing}
                                        mono
                                        wide
                                    />
                                    <TextInput
                                        id="expense-rfc"
                                        name="issuer_rfc"
                                        label="RFC del emisor"
                                        value={issuerRfc}
                                        onChange={setIssuerRfc}
                                        maxLength={13}
                                        error={errors.issuer_rfc}
                                        disabled={processing}
                                        mono
                                    />
                                </>
                            )}

                            {needsJustification && (
                                <div className="grid gap-2 sm:col-span-2">
                                    <Label htmlFor="expense-justification">
                                        Justificación
                                    </Label>
                                    <textarea
                                        id="expense-justification"
                                        name="justification"
                                        defaultValue={
                                            expense?.justification ?? ''
                                        }
                                        maxLength={1000}
                                        required
                                        placeholder={
                                            isInvoice
                                                ? 'Por qué pasó del tope por persona'
                                                : 'Por qué no hay factura'
                                        }
                                        disabled={processing}
                                        aria-invalid={Boolean(
                                            errors.justification,
                                        )}
                                        className={textareaClassName}
                                    />
                                    <InputError
                                        message={errors.justification}
                                    />
                                </div>
                            )}

                            {hasReceiptFile && (
                                <FileField
                                    key={receiptType}
                                    id="expense-receipt"
                                    name="receipt"
                                    label={
                                        isInvoice
                                            ? 'PDF o foto de la factura'
                                            : 'Foto del ticket o nota'
                                    }
                                    optional={expense?.has_receipt}
                                    required={!expense?.has_receipt}
                                    icon={FileUp}
                                    accept={acceptedReceiptTypes}
                                    placeholder="Elige el archivo o toma una foto"
                                    hint={
                                        expense?.has_receipt
                                            ? 'Ya tiene su archivo; sube otro solo para reemplazarlo.'
                                            : 'PDF, JPG, PNG o WEBP de hasta 10 MB.'
                                    }
                                    error={errors.receipt}
                                    disabled={processing}
                                />
                            )}
                        </div>

                        {progress && (
                            <div
                                role="progressbar"
                                aria-label="Subiendo los archivos"
                                aria-valuemin={0}
                                aria-valuemax={100}
                                aria-valuenow={progress.percentage ?? 0}
                                className="h-1.5 overflow-hidden rounded-full bg-muted"
                            >
                                <div
                                    className="h-full bg-brand-orange transition-[width]"
                                    style={{
                                        width: `${progress.percentage ?? 0}%`,
                                    }}
                                />
                            </div>
                        )}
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
                        <Button type="submit" disabled={processing}>
                            {processing && <Spinner />}
                            {expense ? 'Guardar cambios' : 'Agregar gasto'}
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}

function TextInput({
    id,
    name,
    label,
    value,
    onChange,
    type = 'text',
    max,
    maxLength,
    placeholder,
    optional = false,
    mono = false,
    wide = false,
    error,
    disabled,
}: {
    id: string;
    name: string;
    label: string;
    value: string;
    onChange: (value: string) => void;
    type?: 'text' | 'date';
    max?: string;
    maxLength?: number;
    placeholder?: string;
    optional?: boolean;
    mono?: boolean;
    wide?: boolean;
    error?: string;
    disabled: boolean;
}) {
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
                type={type}
                value={value}
                onChange={(event) => onChange(event.target.value)}
                max={max}
                maxLength={maxLength}
                placeholder={placeholder}
                required={!optional}
                disabled={disabled}
                aria-invalid={Boolean(error)}
                className={cn(mono && 'font-mono uppercase')}
            />
            <InputError message={error} />
        </div>
    );
}

function MoneyInput({
    id,
    name,
    label,
    value,
    onChange,
    required = false,
    optional = false,
    error,
    disabled,
}: {
    id: string;
    name: string;
    label: string;
    value: string;
    onChange: (value: string) => void;
    required?: boolean;
    optional?: boolean;
    error?: string;
    disabled: boolean;
}) {
    return (
        <div className="grid content-start gap-2">
            <Label htmlFor={id}>
                {label}
                {optional && (
                    <span className="font-normal text-muted-foreground">
                        {' '}
                        (opcional)
                    </span>
                )}
            </Label>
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
                    value={value}
                    onChange={(event) => onChange(event.target.value)}
                    required={required}
                    disabled={disabled}
                    aria-invalid={Boolean(error)}
                    className="pl-6"
                />
            </div>
            <InputError message={error} />
        </div>
    );
}

/**
 * A drop area that opens the file picker (or the camera on a phone) and shows the chosen file.
 */
function FileField({
    id,
    name,
    label,
    icon: Icon,
    accept,
    placeholder,
    hint,
    status,
    optional = false,
    required = false,
    error,
    disabled,
    onFile,
}: {
    id: string;
    name: string;
    label: string;
    icon: typeof FileUp;
    accept: string;
    placeholder: string;
    hint: string;
    status?: string | null;
    optional?: boolean;
    required?: boolean;
    error?: string;
    disabled: boolean;
    onFile?: (file: File | undefined) => void;
}) {
    const [fileName, setFileName] = useState<string | null>(null);

    return (
        <div className="grid content-start gap-2 sm:col-span-2">
            <Label htmlFor={id}>
                {label}
                {optional && (
                    <span className="font-normal text-muted-foreground">
                        {' '}
                        (opcional)
                    </span>
                )}
            </Label>
            <label
                className={cn(
                    'flex cursor-pointer items-center gap-3 rounded-lg border border-dashed px-4 py-3 text-sm transition-colors focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/70 hover:bg-muted/50',
                    error && 'border-destructive',
                    disabled && 'pointer-events-none opacity-50',
                )}
            >
                <Icon className="size-5 shrink-0 text-muted-foreground" />
                <span className="grid min-w-0 flex-1">
                    <span className="font-medium wrap-anywhere">
                        {fileName ?? placeholder}
                    </span>
                    <span className="text-xs text-muted-foreground">
                        {fileName ? 'Toca para cambiarlo' : hint}
                    </span>
                </span>
                <input
                    id={id}
                    name={name}
                    type="file"
                    accept={accept}
                    required={required}
                    disabled={disabled}
                    onChange={(event) => {
                        const file = event.target.files?.[0];
                        setFileName(file?.name ?? null);
                        onFile?.(file);
                    }}
                    aria-invalid={Boolean(error)}
                    className="sr-only"
                />
            </label>
            {status && (
                <p className="flex items-center gap-1.5 text-xs text-muted-foreground">
                    <Sparkles className="size-3.5 shrink-0" />
                    {status}
                </p>
            )}
            <InputError message={error} />
        </div>
    );
}
