import { Form } from '@inertiajs/react';
import { RefreshCw, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { destroy } from '@/actions/App/Http/Controllers/EquipmentItemController';
import { store as replace } from '@/actions/App/Http/Controllers/EquipmentReplacementController';
import { ChangeReasonField } from '@/components/equipment/change-reason-field';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { LabelledInput } from '@/components/vehicles/labelled-input';
import type { RouteFormDefinition } from '@/wayfinder';

type ArticleActionProps = {
    equipmentId: number;
    item: { id: number; name: string };
};

/**
 * A new piece takes the place of an article that broke or got lost.
 */
export function ReplaceArticleButton({
    equipmentId,
    item,
}: ArticleActionProps) {
    return (
        <ArticleActionDialog
            trigger={
                <Button type="button" variant="outline" size="sm">
                    <RefreshCw />
                    Reponer
                    <span className="sr-only"> {item.name}</span>
                </Button>
            }
            title={`Reponer «${item.name}»`}
            description="El artículo queda en buena condición. Su historial conserva lo que pasó con el anterior."
            form={replace.form({ equipment: equipmentId, item: item.id })}
            reasonId={`replace-reason-${item.id}`}
            reasonLabel="¿Cómo se repuso?"
            reasonPlaceholder="Se compró una nueva"
            submitLabel="Reponer"
            submitVariant="default"
        >
            {(processing, errors) => (
                <LabelledInput
                    form={`replace-${item.id}`}
                    name="serial_number"
                    label="Número de serie del nuevo"
                    optional
                    maxLength={60}
                    disabled={processing}
                    error={errors.serial_number}
                />
            )}
        </ArticleActionDialog>
    );
}

/**
 * An article is no longer part of its equipment.
 */
export function RetireArticleButton({ equipmentId, item }: ArticleActionProps) {
    return (
        <ArticleActionDialog
            trigger={
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    className="text-destructive-foreground hover:text-destructive-foreground"
                >
                    <Trash2 />
                    <span className="sr-only">Dar de baja {item.name}</span>
                </Button>
            }
            title={`¿Dar de baja «${item.name}»?`}
            description="El equipo ya no lo incluirá. Su historial se conserva, con tu nombre y el motivo."
            form={destroy.form({ equipment: equipmentId, item: item.id })}
            reasonId={`retire-reason-${item.id}`}
            reasonLabel="¿Por qué se da de baja?"
            submitLabel="Dar de baja"
            submitVariant="destructive"
        />
    );
}

function ArticleActionDialog({
    trigger,
    title,
    description,
    form,
    reasonId,
    reasonLabel,
    reasonPlaceholder,
    submitLabel,
    submitVariant,
    children,
}: {
    trigger: ReactNode;
    title: string;
    description: string;
    form: RouteFormDefinition<'post'>;
    reasonId: string;
    reasonLabel: string;
    reasonPlaceholder?: string;
    submitLabel: string;
    submitVariant: 'default' | 'destructive';
    children?: (
        processing: boolean,
        errors: Record<string, string>,
    ) => ReactNode;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>

            <DialogContent keepOpenOnOutsideClick>
                <DialogTitle>{title}</DialogTitle>
                <DialogDescription>{description}</DialogDescription>

                <Form
                    {...form}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="grid gap-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <ChangeReasonField
                                id={reasonId}
                                label={reasonLabel}
                                placeholder={reasonPlaceholder}
                                disabled={processing}
                                error={errors.reason}
                            />
                            {children?.(processing, errors)}
                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button type="button" variant="secondary">
                                        Cancelar
                                    </Button>
                                </DialogClose>
                                <Button
                                    type="submit"
                                    variant={submitVariant}
                                    disabled={processing}
                                >
                                    {processing && <Spinner />}
                                    {submitLabel}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
