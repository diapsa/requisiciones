import { Form } from '@inertiajs/react';
import { CircleCheck, CircleX, Gavel, Undo2 } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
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
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatCurrency } from '@/lib/catalogs';
import { cn } from '@/lib/utils';

export type Decision = 'approved' | 'returned' | 'rejected';

const decisions: Record<
    Decision,
    {
        icon: LucideIcon;
        button: string;
        title: string;
        description: string;
        commentLabel: string;
        tone: string;
    }
> = {
    approved: {
        icon: CircleCheck,
        button: 'Autorizar',
        title: 'Autorizar',
        description: 'Puedes dejar un comentario para el solicitante.',
        commentLabel: 'Comentario',
        tone: 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300',
    },
    returned: {
        icon: Undo2,
        button: 'Devolver',
        title: 'Devolver para corregir',
        description:
            'Regresa a borrador; el solicitante la corrige y la vuelve a enviar.',
        commentLabel: 'Qué tiene que corregir',
        tone: 'bg-amber-500/15 text-amber-700 dark:text-amber-300',
    },
    rejected: {
        icon: CircleX,
        button: 'Rechazar',
        title: 'Rechazar',
        description: 'Queda rechazada. Explica el motivo al solicitante.',
        commentLabel: 'Motivo del rechazo',
        tone: 'bg-red-500/15 text-red-700 dark:text-red-300',
    },
};

const textareaClassName =
    'flex min-h-24 w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs transition-[color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/70 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-destructive/20 md:text-sm dark:aria-invalid:ring-destructive/40';

/**
 * Shown to whoever's turn it is: authorize, return to correct or reject, with a reason when it does not go ahead.
 * It stays at the bottom of the screen, so what is being decided and its total can be read with the decision at hand.
 */
export function DecisionBar({
    form,
    subject,
    total,
    stage,
    options,
    descriptions,
    data,
}: {
    form: { action: string; method: 'get' | 'post' };
    subject: string;
    total: string;
    stage: string;
    options: Decision[];
    /** What each decision means for this kind of record, when the general text is not enough. */
    descriptions?: Partial<Record<Decision, string>>;
    /** Extra fields the server needs with the decision. */
    data?: Record<string, string>;
}) {
    const [decision, setDecision] = useState<Decision | null>(null);
    const current = decision ? decisions[decision] : null;
    const CurrentIcon = current?.icon ?? Gavel;

    return (
        <section
            aria-label="Tu decisión"
            className="sticky bottom-0 z-10 -mx-4 mt-auto -mb-4 border-t bg-card/95 px-4 py-3 shadow-[0_-8px_24px_-12px_rgb(15_36_71/0.25)] backdrop-blur-sm md:bottom-4 md:mx-0 md:mb-0 md:rounded-xl md:border md:border-brand-orange/60 md:px-5 md:py-4 md:shadow-lg"
        >
            <div className="flex flex-col gap-3 md:flex-row md:items-center md:gap-4">
                <span className="hidden size-10 shrink-0 items-center justify-center rounded-full bg-brand-orange text-brand-navy md:flex">
                    <Gavel className="size-5" aria-hidden="true" />
                </span>
                <div className="flex min-w-0 flex-1 items-baseline justify-between gap-3 md:block">
                    <p className="font-semibold">
                        Te toca decidir{' '}
                        <span className="text-sm font-normal text-muted-foreground">
                            · {stage}
                        </span>
                    </p>
                    <p className="text-sm font-semibold tabular-nums md:font-normal md:text-muted-foreground">
                        <span className="sr-only md:not-sr-only">
                            Total de{' '}
                        </span>
                        {formatCurrency(total)}
                    </p>
                </div>
                <div className="flex gap-2">
                    {options.map((option) => {
                        const OptionIcon = decisions[option].icon;

                        return (
                            <Button
                                key={option}
                                type="button"
                                variant={
                                    option === 'approved'
                                        ? 'default'
                                        : 'outline'
                                }
                                onClick={() => setDecision(option)}
                                aria-haspopup="dialog"
                                className={cn(
                                    'h-11 flex-1 md:h-10 md:flex-none',
                                    option === 'approved'
                                        ? 'flex-[1.4] md:px-6'
                                        : 'max-md:[&>svg]:hidden',
                                    option === 'rejected' &&
                                        'text-destructive-foreground hover:text-destructive-foreground',
                                )}
                            >
                                <OptionIcon />
                                {decisions[option].button}
                            </Button>
                        );
                    })}
                </div>
            </div>

            <Dialog
                open={decision !== null}
                onOpenChange={(open) => !open && setDecision(null)}
            >
                <DialogContent
                    keepOpenOnOutsideClick
                    className="gap-0 overflow-hidden p-0 sm:max-w-lg"
                >
                    <DialogHeader className="flex-row items-center gap-4 border-b px-6 py-5 text-left">
                        <span
                            className={cn(
                                'flex size-10 shrink-0 items-center justify-center rounded-full',
                                current?.tone,
                            )}
                        >
                            <CurrentIcon className="size-5" />
                        </span>
                        <div className="grid gap-1">
                            <DialogTitle>
                                {current?.title} {subject}
                            </DialogTitle>
                            <DialogDescription>
                                {decision &&
                                    (descriptions?.[decision] ??
                                        current?.description)}
                            </DialogDescription>
                        </div>
                    </DialogHeader>

                    {decision && current && (
                        <Form
                            key={decision}
                            {...form}
                            transform={(values) => ({
                                ...values,
                                ...data,
                                decision,
                            })}
                            options={{ preserveScroll: true }}
                            onSuccess={() => setDecision(null)}
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-2 px-6 py-5">
                                        <Label
                                            htmlFor="decision-comments"
                                            required={decision !== 'approved'}
                                        >
                                            {current.commentLabel}
                                        </Label>
                                        <textarea
                                            id="decision-comments"
                                            name="comments"
                                            maxLength={1000}
                                            required={decision !== 'approved'}
                                            disabled={processing}
                                            aria-invalid={Boolean(
                                                errors.comments,
                                            )}
                                            aria-describedby={
                                                errors.comments
                                                    ? 'decision-comments-error'
                                                    : undefined
                                            }
                                            className={textareaClassName}
                                        />
                                        <InputError
                                            id="decision-comments-error"
                                            message={
                                                errors.comments ??
                                                errors.decision ??
                                                errors.stage
                                            }
                                        />
                                    </div>
                                    <div className="flex justify-end gap-2 border-t bg-muted/40 px-6 py-4">
                                        <DialogClose asChild>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                disabled={processing}
                                            >
                                                Cancelar
                                            </Button>
                                        </DialogClose>
                                        <Button
                                            type="submit"
                                            variant={
                                                decision === 'rejected'
                                                    ? 'destructive'
                                                    : 'default'
                                            }
                                            disabled={processing}
                                        >
                                            {processing && <Spinner />}
                                            {current.button}
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    )}
                </DialogContent>
            </Dialog>
        </section>
    );
}
