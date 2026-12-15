import { Form } from '@inertiajs/react';
import { CheckCheck, PackageCheck } from 'lucide-react';
import { useState } from 'react';
import { store } from '@/actions/App/Http/Controllers/EquipmentConfirmationController';
import { ConditionPicker } from '@/components/equipment/condition-picker';
import { articleLabel } from '@/components/equipment/equipment-check';
import InputError from '@/components/input-error';
import { textareaClassName } from '@/components/requisitions/vehicle-inspection-dialog';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { announceFormChange } from '@/lib/forms';
import type { RequisitionEquipmentLoan } from '@/types';

type Answer = '0' | '1';

const answersToChoose: { value: Answer; label: string }[] = [
    { value: '1', label: 'Lo recibí' },
    { value: '0', label: 'No lo recibí' },
];

/**
 * Whoever took an equipment says which of its articles they were given. Nothing is answered beforehand.
 */
export function ConfirmEquipmentDialog({
    open,
    onOpenChange,
    loan,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    loan: RequisitionEquipmentLoan;
}) {
    const [answers, setAnswers] = useState<Record<number, Answer>>({});
    const needsNotes = Object.values(answers).includes('0');

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                keepOpenOnOutsideClick
                className="gap-0 overflow-hidden p-0 sm:max-w-2xl"
            >
                <DialogHeader className="flex-row items-center gap-4 border-b px-6 py-5 text-left">
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-orange/15 text-brand-navy dark:text-brand-orange">
                        <PackageCheck className="size-5" />
                    </span>
                    <div className="grid gap-1">
                        <DialogTitle>
                            ¿Qué recibiste con {loan.equipment.name}?
                        </DialogTitle>
                        <DialogDescription>
                            Lo que confirmes queda a tu cargo hasta que lo
                            devuelvas. Después no se puede cambiar.
                        </DialogDescription>
                    </div>
                </DialogHeader>

                <Form
                    {...store.form(loan.id)}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="relative scrollbar-subtle grid max-h-[calc(100dvh-17rem)] gap-6 overflow-y-auto px-6 py-5 sm:max-h-[calc(100dvh-13rem)]">
                                <InputError
                                    role="alert"
                                    message={errors.equipment}
                                />
                                {loan.items.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        El equipo salió sin artículos.
                                    </p>
                                ) : (
                                    <section className="grid gap-3">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            className="justify-self-end"
                                            onClick={(event) => {
                                                announceFormChange(event);
                                                setAnswers(
                                                    Object.fromEntries(
                                                        loan.items.map(
                                                            ({ id }) => [
                                                                id,
                                                                '1',
                                                            ],
                                                        ),
                                                    ),
                                                );
                                            }}
                                            disabled={processing}
                                        >
                                            <CheckCheck />
                                            Recibí todo
                                        </Button>
                                        <ul className="divide-y rounded-lg border">
                                            {loan.items.map((item) => (
                                                <li
                                                    key={item.id}
                                                    className="px-4 py-3"
                                                >
                                                    <ConditionPicker
                                                        name={`items[${item.id}][received]`}
                                                        legend={articleLabel(
                                                            item,
                                                        )}
                                                        hint={`Al salir: ${item.condition_out_label}`}
                                                        conditions={
                                                            answersToChoose
                                                        }
                                                        value={answers[item.id]}
                                                        onChange={(answer) =>
                                                            setAnswers(
                                                                (current) => ({
                                                                    ...current,
                                                                    [item.id]:
                                                                        answer,
                                                                }),
                                                            )
                                                        }
                                                        disabled={processing}
                                                        error={
                                                            errors[
                                                                `items.${item.id}.received`
                                                            ]
                                                        }
                                                    />
                                                </li>
                                            ))}
                                        </ul>
                                    </section>
                                )}
                                <div className="grid gap-2">
                                    <Label
                                        htmlFor="confirm-notes"
                                        required={needsNotes}
                                    >
                                        {needsNotes
                                            ? '¿Qué no recibiste?'
                                            : 'Observaciones'}
                                    </Label>
                                    <textarea
                                        id="confirm-notes"
                                        name="notes"
                                        maxLength={1000}
                                        required={needsNotes}
                                        disabled={processing}
                                        aria-invalid={Boolean(errors.notes)}
                                        className={textareaClassName}
                                    />
                                    <InputError message={errors.notes} />
                                </div>
                            </div>

                            <div className="flex flex-col-reverse gap-3 border-t bg-muted/40 px-6 py-4 sm:flex-row sm:justify-end">
                                <DialogClose asChild>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        disabled={processing}
                                    >
                                        Cancelar
                                    </Button>
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Confirmar
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
