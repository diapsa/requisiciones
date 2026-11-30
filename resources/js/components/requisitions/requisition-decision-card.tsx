import { Form } from '@inertiajs/react';
import { CircleCheck, CircleX, Gavel, Undo2 } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import { store } from '@/actions/App/Http/Controllers/RequisitionDecisionController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { formatCurrency } from '@/lib/catalogs';
import { cn } from '@/lib/utils';

type Decision = 'approved' | 'returned' | 'rejected';

const decisions: Record<
    Decision,
    {
        icon: LucideIcon;
        button: string;
        title: string;
        description: string;
        commentLabel: string;
        tone: string;
        variant: 'default' | 'outline' | 'destructive';
    }
> = {
    approved: {
        icon: CircleCheck,
        button: 'Autorizar',
        title: 'Autorizar',
        description: 'Puedes dejar un comentario para el solicitante.',
        commentLabel: 'Comentario (opcional)',
        tone: 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300',
        variant: 'default',
    },
    returned: {
        icon: Undo2,
        button: 'Devolver',
        title: 'Devolver para corregir',
        description:
            'Regresa a borrador; el solicitante la corrige y la vuelve a enviar.',
        commentLabel: 'Qué tiene que corregir',
        tone: 'bg-amber-500/15 text-amber-700 dark:text-amber-300',
        variant: 'outline',
    },
    rejected: {
        icon: CircleX,
        button: 'Rechazar',
        title: 'Rechazar',
        description: 'La requisición queda rechazada y ya no sigue adelante.',
        commentLabel: 'Motivo del rechazo',
        tone: 'bg-red-500/15 text-red-700 dark:text-red-300',
        variant: 'destructive',
    },
};

const textareaClassName =
    'flex min-h-24 w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs transition-[color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-destructive/20 md:text-sm dark:aria-invalid:ring-destructive/40';

/**
 * Shown to whoever's turn it is: authorize, return to correct or reject, with a reason when it does not go ahead.
 */
export function RequisitionDecisionCard({
    requisitionId,
    number,
    total,
    stage,
}: {
    requisitionId: number;
    number: string;
    total: string;
    stage: string;
}) {
    const [decision, setDecision] = useState<Decision | null>(null);
    const current = decision ? decisions[decision] : null;
    const CurrentIcon = current?.icon ?? Gavel;

    return (
        <Card className="border-brand-orange/50 bg-brand-orange/5">
            <CardContent className="flex flex-wrap items-center gap-4">
                <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-orange/15 text-brand-navy dark:text-brand-orange">
                    <Gavel className="size-5" />
                </span>
                <div className="min-w-0 flex-1">
                    <p className="font-semibold">Te toca decidir</p>
                    <p className="text-sm text-muted-foreground">
                        Etapa: {stage}. Revisa las partidas y el total de{' '}
                        {formatCurrency(total)}.
                    </p>
                </div>
                <div className="flex flex-wrap gap-2">
                    {(['rejected', 'returned', 'approved'] as const).map(
                        (option) => {
                            const OptionIcon = decisions[option].icon;

                            return (
                                <Button
                                    key={option}
                                    type="button"
                                    variant={decisions[option].variant}
                                    onClick={() => setDecision(option)}
                                    aria-haspopup="dialog"
                                >
                                    <OptionIcon />
                                    {decisions[option].button}
                                </Button>
                            );
                        },
                    )}
                </div>
            </CardContent>

            <Dialog
                open={decision !== null}
                onOpenChange={(open) => !open && setDecision(null)}
            >
                <DialogContent className="gap-0 overflow-hidden p-0 sm:max-w-lg">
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
                                {current?.title} {number}
                            </DialogTitle>
                            <DialogDescription>
                                {current?.description}
                            </DialogDescription>
                        </div>
                    </DialogHeader>

                    {decision && current && (
                        <Form
                            key={decision}
                            {...store.form(requisitionId)}
                            transform={(data) => ({ ...data, decision })}
                            onSuccess={() => setDecision(null)}
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-2 px-6 py-5">
                                        <Label htmlFor="decision-comments">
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
                                            className={textareaClassName}
                                        />
                                        <InputError
                                            message={
                                                errors.comments ??
                                                errors.decision
                                            }
                                        />
                                    </div>
                                    <div className="flex justify-end gap-2 border-t bg-muted/40 px-6 py-4">
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            onClick={() => setDecision(null)}
                                            disabled={processing}
                                        >
                                            Cancelar
                                        </Button>
                                        <Button
                                            type="submit"
                                            variant={
                                                decision === 'rejected'
                                                    ? 'destructive'
                                                    : 'default'
                                            }
                                            disabled={processing}
                                        >
                                            {current.button}
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    )}
                </DialogContent>
            </Dialog>
        </Card>
    );
}
