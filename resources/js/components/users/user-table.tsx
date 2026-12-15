import { Form } from '@inertiajs/react';
import { MailPlus, Pencil, Power } from 'lucide-react';
import { destroy } from '@/actions/App/Http/Controllers/UserController';
import { destroy as activate } from '@/actions/App/Http/Controllers/UserDeactivationController';
import { store as resendInvitation } from '@/actions/App/Http/Controllers/UserInvitationController';
import { DeleteCatalogItemDialog } from '@/components/delete-catalog-item-dialog';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { DeactivateUserDialog } from '@/components/users/deactivate-user-dialog';
import { useInitials } from '@/hooks/use-initials';
import { formatRequisitionCount } from '@/lib/catalogs';
import { countLabel, formatShortDate, roleAppearance } from '@/lib/users';
import { cn } from '@/lib/utils';
import type { RoleOption, UserListItem } from '@/types';

export function UserTable({
    users,
    roles,
    currentUserId,
    onEdit,
    onClearFilters,
}: {
    users: UserListItem[];
    roles: RoleOption[];
    currentUserId: number;
    onEdit: (userId: number) => void;
    onClearFilters: () => void;
}) {
    return (
        <div className="overflow-x-auto">
            <table
                aria-label="Usuarios"
                className="table-sticky-actions w-full text-sm"
            >
                <thead className="bg-muted/50 text-left text-xs tracking-wide text-muted-foreground uppercase">
                    <tr>
                        <th scope="col" className="px-4 py-3 font-medium">
                            Usuario
                        </th>
                        <th scope="col" className="px-4 py-3 font-medium">
                            Rol
                        </th>
                        <th scope="col" className="px-4 py-3 font-medium">
                            Cuenta
                        </th>
                        <th scope="col" className="px-4 py-3 font-medium">
                            Actividad
                        </th>
                        <th scope="col" className="w-px px-4 py-3">
                            <span className="sr-only">Acciones</span>
                        </th>
                    </tr>
                </thead>
                <tbody className="divide-y">
                    {users.length === 0 ? (
                        <tr>
                            <td
                                colSpan={5}
                                className="px-4 py-10 text-center text-muted-foreground"
                            >
                                Ningún usuario coincide con los filtros.{' '}
                                <Button
                                    type="button"
                                    variant="link"
                                    onClick={onClearFilters}
                                    className="h-auto p-0"
                                >
                                    Limpiar filtros
                                </Button>
                            </td>
                        </tr>
                    ) : (
                        users.map((user) => (
                            <UserRow
                                key={user.id}
                                user={user}
                                roles={roles}
                                isCurrentUser={user.id === currentUserId}
                                onEdit={onEdit}
                            />
                        ))
                    )}
                </tbody>
            </table>
        </div>
    );
}

function UserRow({
    user,
    roles,
    isCurrentUser,
    onEdit,
}: {
    user: UserListItem;
    roles: RoleOption[];
    isCurrentUser: boolean;
    onEdit: (userId: number) => void;
}) {
    const getInitials = useInitials();
    const appearance = roleAppearance(user.role);
    const RoleIcon = appearance.icon;
    const roleLabel =
        roles.find((role) => role.value === user.role)?.label ?? 'Sin rol';

    function deleteBlockedReason(): string | undefined {
        if (isCurrentUser) {
            return 'No puedes eliminar tu propia cuenta.';
        }

        if (user.has_history) {
            return user.is_deactivated
                ? 'No se puede eliminar: tiene historial en el sistema.'
                : 'No se puede eliminar: tiene historial en el sistema. Desactívalo en su lugar.';
        }

        return undefined;
    }

    return (
        <tr>
            <td className="px-4 py-3">
                <div className="flex items-center gap-3">
                    <Avatar className="size-9">
                        <AvatarFallback
                            className={cn(
                                'text-xs font-semibold',
                                appearance.tone,
                            )}
                        >
                            {getInitials(user.name)}
                        </AvatarFallback>
                    </Avatar>
                    <div className="min-w-0">
                        <div className="font-medium wrap-anywhere">
                            {user.name}
                            {isCurrentUser && (
                                <span className="font-normal text-muted-foreground">
                                    {' '}
                                    (tú)
                                </span>
                            )}
                        </div>
                        <div className="text-xs wrap-anywhere text-muted-foreground">
                            {user.email}
                        </div>
                    </div>
                </div>
            </td>
            <td className="px-4 py-3">
                <Badge
                    variant="outline"
                    className={cn('border-transparent', appearance.tone)}
                >
                    <RoleIcon />
                    {roleLabel}
                </Badge>
            </td>
            <td className="px-4 py-3">
                <AccountStatus user={user} />
            </td>
            <td className="px-4 py-3">
                <div className="grid gap-0.5">
                    <span
                        className={cn(
                            user.requisitions_count === 0 &&
                                'text-muted-foreground',
                        )}
                    >
                        {formatRequisitionCount(user.requisitions_count)}
                    </span>
                    {user.approvals_count > 0 && (
                        <span className="text-xs text-muted-foreground">
                            {countLabel(
                                user.approvals_count,
                                'autorización',
                                'autorizaciones',
                            )}
                        </span>
                    )}
                </div>
            </td>
            <td className="px-4 py-2">
                <div className="flex justify-end gap-1">
                    {!user.is_active && !user.is_deactivated && (
                        <ResendInvitationButton user={user} />
                    )}
                    {!isCurrentUser &&
                        (user.is_deactivated ? (
                            <ActivateUserButton user={user} />
                        ) : (
                            <DeactivateUserDialog user={user} />
                        ))}
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        aria-haspopup="dialog"
                        onClick={() => onEdit(user.id)}
                    >
                        <Pencil />
                        <span className="sr-only">Editar a {user.name}</span>
                    </Button>
                    <DeleteCatalogItemDialog
                        itemName={user.name}
                        description="El usuario se borrará y ya no podrá iniciar sesión. Esta acción no se puede deshacer."
                        form={destroy.form(user)}
                        blockedReason={deleteBlockedReason()}
                    />
                </div>
            </td>
        </tr>
    );
}

/**
 * Active once the user chose a password from the invitation; until then, when it was sent and whether it expired.
 * Deactivated wins over both.
 */
function AccountStatus({ user }: { user: UserListItem }) {
    if (user.is_deactivated) {
        return (
            <span className="inline-flex items-center gap-2 whitespace-nowrap text-muted-foreground">
                <span
                    aria-hidden="true"
                    className="size-2 rounded-full bg-muted-foreground/60"
                />
                Desactivada
            </span>
        );
    }

    if (user.is_active || user.invitation === null) {
        return (
            <span className="inline-flex items-center gap-2 whitespace-nowrap">
                <span
                    aria-hidden="true"
                    className="size-2 rounded-full bg-emerald-500"
                />
                Activa
            </span>
        );
    }

    const { sent_at: sentAt, is_expired: isExpired } = user.invitation;

    return (
        <div className="grid gap-0.5">
            <span className="inline-flex items-center gap-2 whitespace-nowrap">
                <span
                    aria-hidden="true"
                    className={cn(
                        'size-2 rounded-full',
                        isExpired ? 'bg-red-500' : 'bg-amber-500',
                    )}
                />
                {sentAt === null
                    ? 'Sin invitación'
                    : isExpired
                      ? 'Invitación vencida'
                      : 'Pendiente'}
            </span>
            <span className="text-xs whitespace-nowrap text-muted-foreground">
                {sentAt === null
                    ? 'Reenvíala para que pueda entrar'
                    : isExpired
                      ? `Se envió el ${formatShortDate(sentAt)}`
                      : `Invitación enviada el ${formatShortDate(sentAt)}`}
            </span>
        </div>
    );
}

function ActivateUserButton({ user }: { user: UserListItem }) {
    return (
        <Form {...activate.form(user)} options={{ preserveScroll: true }}>
            {({ processing }) => (
                <Tooltip>
                    <TooltipTrigger asChild>
                        <Button
                            type="submit"
                            variant="ghost"
                            size="icon"
                            disabled={processing}
                        >
                            <Power />
                            <span className="sr-only">
                                Activar a {user.name}
                            </span>
                        </Button>
                    </TooltipTrigger>
                    <TooltipContent>Activar</TooltipContent>
                </Tooltip>
            )}
        </Form>
    );
}

function ResendInvitationButton({ user }: { user: UserListItem }) {
    return (
        <Form
            {...resendInvitation.form(user)}
            options={{ preserveScroll: true }}
        >
            {({ processing }) => (
                <Tooltip>
                    <TooltipTrigger asChild>
                        <Button
                            type="submit"
                            variant="ghost"
                            size="icon"
                            disabled={processing}
                        >
                            <MailPlus />
                            <span className="sr-only">
                                Reenviar invitación a {user.name}
                            </span>
                        </Button>
                    </TooltipTrigger>
                    <TooltipContent>Reenviar invitación</TooltipContent>
                </Tooltip>
            )}
        </Form>
    );
}
