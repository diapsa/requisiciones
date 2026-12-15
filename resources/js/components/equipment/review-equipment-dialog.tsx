import { Form } from '@inertiajs/react';
import { ClipboardCheck } from 'lucide-react';
import { useState } from 'react';
import { store } from '@/actions/App/Http/Controllers/EquipmentReviewController';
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
import { countLabel } from '@/lib/users';
import type {
    EquipmentArticle,
    EquipmentCondition,
    EquipmentConditionOption,
    EquipmentDetail,
} from '@/types';

/** The equipment itself, in the same list of answers as its articles. */
const EQUIPMENT = 'equipment';

/**
 * Someone looks for an equipment and each of its articles where they are kept. Nothing is answered beforehand, so they
 * have to look.
 */
export function ReviewEquipmentDialog({
    open,
    onOpenChange,
    equipment,
    items,
    conditions,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    equipment: EquipmentDetail;
    items: EquipmentArticle[];
    conditions: EquipmentConditionOption[];
}) {
    const [answers, setAnswers] = useState<Record<string, EquipmentCondition>>(
        {},
    );
    const unanswered = items.filter(({ id }) => !answers[id]).length;

    function answer(key: string | number, condition: EquipmentCondition) {
        setAnswers((current) => ({ ...current, [key]: condition }));
    }

    function needsComment(
        key: string | number,
        saved: EquipmentCondition,
    ): boolean {
        return isUnusable(answers[key]) && answers[key] !== saved;
    }

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                keepOpenOnOutsideClick
                className="gap-0 overflow-hidden p-0 sm:max-w-2xl"
            >
                <DialogHeader className="flex-row items-center gap-4 border-b px-6 py-5 text-left">
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-orange/15 text-brand-navy dark:text-brand-orange">
                        <ClipboardCheck className="size-5" />
                    </span>
                    <div className="grid gap-1">
                        <DialogTitle>Revisar {equipment.name}</DialogTitle>
                        <DialogDescription>
                            Busca cada cosa donde se guarda y anota cómo la
                            encontraste.
                        </DialogDescription>
                    </div>
                </DialogHeader>

                <Form
                    {...store.form(equipment.id)}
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
                                    legend="¿Cómo está el equipo?"
                                    hint={`${equipment.city} · ${equipment.place_label}`}
                                    conditions={conditions}
                                    value={answers[EQUIPMENT]}
                                    onChange={(condition) =>
                                        answer(EQUIPMENT, condition)
                                    }
                                    needsComment={needsComment(
                                        EQUIPMENT,
                                        equipment.condition,
                                    )}
                                    errors={errors}
                                    disabled={processing}
                                />
                                {items.length > 0 && (
                                    <section className="grid gap-3">
                                        <h3 className="font-semibold">
                                            Lo que incluye
                                        </h3>
                                        <ul className="divide-y rounded-lg border">
                                            {items.map((item) => (
                                                <li
                                                    key={item.id}
                                                    className="px-4 py-3"
                                                >
                                                    <ArticleCheck
                                                        id={item.id}
                                                        legend={articleLabel(
                                                            item,
                                                        )}
                                                        hint={`${item.city} · ${item.place_label} · Antes: ${item.condition_label.toLowerCase()}`}
                                                        conditions={conditions}
                                                        value={answers[item.id]}
                                                        onChange={(condition) =>
                                                            answer(
                                                                item.id,
                                                                condition,
                                                            )
                                                        }
                                                        needsComment={needsComment(
                                                            item.id,
                                                            item.condition,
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
                                    Guardar revisión
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
