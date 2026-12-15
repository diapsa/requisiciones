import { Form } from '@inertiajs/react';
import { CheckCheck, PackageCheck } from 'lucide-react';
import { useState } from 'react';
import type { MouseEvent } from 'react';
import { store } from '@/actions/App/Http/Controllers/EquipmentReturnController';
import {
    ArticleCheck,
    articleLabel,
    EquipmentCheck,
    isUnusable,
} from '@/components/equipment/equipment-check';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { announceFormChange } from '@/lib/forms';
import { countLabel } from '@/lib/users';
import type {
    EquipmentCondition,
    EquipmentConditionOption,
    RequisitionEquipmentLoan,
} from '@/types';

/** The equipment itself, in the same list of answers as its articles. */
const EQUIPMENT = 'equipment';

/**
 * An equipment comes back: how it and each article that left with it are. Nothing is answered beforehand, so whoever
 * receives it has to look; what comes back bad or missing needs a comment.
 */
export function ReceiveEquipmentDialog({
    open,
    onOpenChange,
    loan,
    conditions,
    requester,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    loan: RequisitionEquipmentLoan;
    conditions: EquipmentConditionOption[];
    requester: string | null;
}) {
    const [answers, setAnswers] = useState<Record<string, EquipmentCondition>>(
        {},
    );
    const unanswered = loan.items.filter(({ id }) => !answers[id]).length;

    function answer(key: string | number, condition: EquipmentCondition) {
        setAnswers((current) => ({ ...current, [key]: condition }));
    }

    function answerAsItLeft(event: MouseEvent<HTMLButtonElement>) {
        announceFormChange(event);
        setAnswers((current) => ({
            ...current,
            ...Object.fromEntries(
                loan.items
                    .filter(({ was_received }) => was_received !== false)
                    .map((item) => [item.id, item.condition_out]),
            ),
            ...(loan.departure_condition && {
                [EQUIPMENT]: loan.departure_condition,
            }),
        }));
    }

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
                        <DialogTitle>Recibir {loan.equipment.name}</DialogTitle>
                        <DialogDescription>
                            Lo devuelve {requester ?? 'quien solicitó el viaje'}
                            .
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
                                <EquipmentCheck
                                    legend="¿Cómo regresó el equipo?"
                                    hint={
                                        loan.departure_condition_label
                                            ? `Al salir: ${loan.departure_condition_label}`
                                            : undefined
                                    }
                                    conditions={conditions}
                                    value={answers[EQUIPMENT]}
                                    onChange={(condition) =>
                                        answer(EQUIPMENT, condition)
                                    }
                                    needsComment={isUnusable(
                                        answers[EQUIPMENT],
                                    )}
                                    errors={errors}
                                    disabled={processing}
                                />

                                {loan.items.length > 0 && (
                                    <section className="grid gap-3">
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <h3 className="font-semibold">
                                                Lo que se llevó
                                            </h3>
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                onClick={answerAsItLeft}
                                                disabled={processing}
                                            >
                                                <CheckCheck />
                                                Todo regresó como salió
                                            </Button>
                                        </div>
                                        <ul className="divide-y rounded-lg border">
                                            {loan.items.map((item) => (
                                                <li
                                                    key={item.id}
                                                    className="px-4 py-3"
                                                >
                                                    <ArticleCheck
                                                        id={item.id}
                                                        legend={articleLabel(
                                                            item,
                                                        )}
                                                        hint={
                                                            item.was_received ===
                                                            false
                                                                ? `${requester} dice que no lo recibió`
                                                                : `Al salir: ${item.condition_out_label}`
                                                        }
                                                        conditions={conditions}
                                                        value={answers[item.id]}
                                                        onChange={(condition) =>
                                                            answer(
                                                                item.id,
                                                                condition,
                                                            )
                                                        }
                                                        needsComment={isUnusable(
                                                            answers[item.id],
                                                        )}
                                                        errors={errors}
                                                        disabled={processing}
                                                    />
                                                </li>
                                            ))}
                                        </ul>
                                    </section>
                                )}
                            </div>

                            <div className="flex flex-col-reverse gap-3 border-t bg-muted/40 px-6 py-4 sm:flex-row sm:items-center sm:justify-end">
                                {unanswered > 0 && (
                                    <p className="text-sm text-muted-foreground sm:mr-auto">
                                        Falta revisar{' '}
                                        {countLabel(
                                            unanswered,
                                            'artículo',
                                            'artículos',
                                        )}
                                    </p>
                                )}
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
                                    Registrar devolución
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
