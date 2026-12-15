import { Form } from '@inertiajs/react';
import { Send, TriangleAlert } from 'lucide-react';
import { useState } from 'react';
import { store } from '@/actions/App/Http/Controllers/RequisitionSubmissionController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatCurrency } from '@/lib/catalogs';

/**
 * The requester's commitments from the company's Excel files (docs/reglas-de-negocio.md#políticas-compromisos-del-solicitante).
 */
const policies: { title: string; rules: string[] }[] = [
    {
        title: 'Alimentos',
        rules: [
            'El monto para alimentos es un máximo; lo que no se use sigue siendo de DIAPSA.',
            'Comida o cena con factura: hasta el monto autorizado por comida; si se excede, se justifica.',
            'Comida o cena sin factura: hasta $80 por persona, con ticket o nota y justificándolo.',
        ],
    },
    {
        title: 'Gastos sin factura',
        rules: [
            'Viajes de 1 a 3 días: ninguno.',
            'Más de 3 días: 1 por evento por persona. 10 días o más: 2 por evento por persona.',
            'Si en el lugar no es posible obtener factura ni ticket, avisa antes a administración.',
        ],
    },
    {
        title: 'Comprobación',
        rules: [
            'Se comprueba por rubro: gasolina con gasolina, alimentos con alimentos.',
            'Si regresas del 1 al 15 del mes, tienes 5 días; del 16 al 22, 3 días; del 23 a fin de mes, la comprobación es diaria.',
            'Si no compruebas en el plazo, se descuenta del siguiente pago de nómina. Lo que excedas y no compruebes se descuenta del siguiente anticipo.',
        ],
    },
    {
        title: 'Otras reglas',
        rules: [
            'Prohibido comprar con viáticos cerveza, cigarros, artículos personales o comida fuera de lo permitido.',
            'La cantidad autorizada no es limitativa: puedes pedir más justificando con facturas lo ya gastado.',
            'La gasolina se calcula con una velocidad máxima de 110 km/h; ni DIAPSA ni el seguro responden por velocidades mayores.',
        ],
    },
];

/**
 * Send a draft to authorization after reading and accepting the policies.
 */
export function SubmitRequisitionDialog({
    requisitionId,
    number,
    total,
    itemsCount,
}: {
    requisitionId: number;
    number: string;
    total: string;
    itemsCount: number;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button type="button">
                    <Send />
                    Enviar a autorización
                </Button>
            </DialogTrigger>

            <DialogContent className="gap-0 overflow-hidden p-0 sm:max-w-2xl">
                <DialogHeader className="flex-row items-center gap-4 border-b px-6 py-5 text-left">
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-orange/15 text-brand-navy dark:text-brand-orange">
                        <Send className="size-5" />
                    </span>
                    <div className="grid gap-1">
                        <DialogTitle>Enviar {number}</DialogTitle>
                        <DialogDescription>
                            {itemsCount === 1
                                ? '1 partida'
                                : `${itemsCount} partidas`}{' '}
                            por {formatCurrency(total)}. Después ya no podrás
                            editarla.
                        </DialogDescription>
                    </div>
                </DialogHeader>

                <Form
                    {...store.form(requisitionId)}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="scrollbar-subtle grid max-h-[calc(100dvh-18rem)] gap-5 overflow-y-auto px-6 py-5 sm:max-h-[calc(100dvh-14rem)]">
                                {errors.requisition && (
                                    <p
                                        role="alert"
                                        className="flex gap-2 rounded-lg border border-destructive/40 bg-destructive/10 px-3 py-2 text-sm text-destructive-foreground"
                                    >
                                        <TriangleAlert className="mt-0.5 size-4 shrink-0" />
                                        <span className="whitespace-pre-line">
                                            {errors.requisition}
                                        </span>
                                    </p>
                                )}

                                <section aria-labelledby="policies-title">
                                    <h3
                                        id="policies-title"
                                        className="mb-3 text-sm font-medium"
                                    >
                                        Tus compromisos como solicitante
                                    </h3>
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        {policies.map((policy) => (
                                            <div
                                                key={policy.title}
                                                className="rounded-lg border p-3"
                                            >
                                                <p className="mb-1.5 text-xs font-medium tracking-wide text-muted-foreground uppercase">
                                                    {policy.title}
                                                </p>
                                                <ul className="grid list-disc gap-1 pl-4 text-sm">
                                                    {policy.rules.map(
                                                        (rule) => (
                                                            <li key={rule}>
                                                                {rule}
                                                            </li>
                                                        ),
                                                    )}
                                                </ul>
                                            </div>
                                        ))}
                                    </div>
                                </section>

                                <div className="grid gap-1">
                                    <div className="flex items-start gap-3">
                                        <Checkbox
                                            id="submit-terms"
                                            name="terms"
                                            disabled={processing}
                                            aria-invalid={Boolean(errors.terms)}
                                        />
                                        <Label
                                            htmlFor="submit-terms"
                                            required
                                            className="leading-snug font-normal"
                                        >
                                            Leí y acepto estas políticas.
                                        </Label>
                                    </div>
                                    <InputError message={errors.terms} />
                                </div>
                            </div>

                            <div className="flex justify-end gap-2 border-t bg-muted/40 px-6 py-4">
                                <Button
                                    type="button"
                                    variant="ghost"
                                    onClick={() => setOpen(false)}
                                    disabled={processing}
                                >
                                    Cancelar
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Enviar a autorización
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
