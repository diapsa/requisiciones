import { Form } from '@inertiajs/react';
import { PowerOff, TriangleAlert } from 'lucide-react';
import { useState } from 'react';
import { store as deactivate } from '@/actions/App/Http/Controllers/UserDeactivationController';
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
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { countLabel } from '@/lib/users';
import type { UserListItem } from '@/types';

/**
 * Asks before taking away a user's access. It warns about their authorized requisitions that are not closed, because
 * nobody else can report those expenses, but it does not block: sometimes the access has to end right away.
 */
export function DeactivateUserDialog({ user }: { user: UserListItem }) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <Tooltip>
                <TooltipTrigger asChild>
                    <DialogTrigger asChild>
                        <Button type="button" variant="ghost" size="icon">
                            <PowerOff />
                            <span className="sr-only">
                                Desactivar a {user.name}
                            </span>
                        </Button>
                    </DialogTrigger>
                </TooltipTrigger>
                <TooltipContent>Desactivar</TooltipContent>
            </Tooltip>

            <DialogContent>
                <DialogTitle>¿Desactivar a «{user.name}»?</DialogTitle>
                <DialogDescription>
                    Ya no podrá entrar al sistema y, si tiene una sesión
                    abierta, se cerrará. Su historial se conserva y puedes
                    activarlo de nuevo cuando quieras.
                </DialogDescription>

                {user.unsettled_requisitions_count > 0 && (
                    <p className="flex gap-2 rounded-xl border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-sm text-amber-900 dark:text-amber-100">
                        <TriangleAlert className="mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-400" />
                        <span>
                            Tiene{' '}
                            {countLabel(
                                user.unsettled_requisitions_count,
                                'requisición autorizada',
                                'requisiciones autorizadas',
                            )}{' '}
                            sin cerrar. Nadie más puede capturar sus
                            comprobaciones: lo que le falte comprobar quedará
                            detenido hasta que lo actives de nuevo.
                        </span>
                    </p>
                )}

                <Form
                    {...deactivate.form(user)}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                >
                    {({ processing }) => (
                        <DialogFooter className="gap-2">
                            <DialogClose asChild>
                                <Button type="button" variant="secondary">
                                    Cancelar
                                </Button>
                            </DialogClose>
                            <Button
                                type="submit"
                                variant="destructive"
                                disabled={processing}
                            >
                                {processing && <Spinner />}
                                Desactivar
                            </Button>
                        </DialogFooter>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
