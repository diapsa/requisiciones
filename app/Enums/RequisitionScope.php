<?php

namespace App\Enums;

use App\Models\User;

/**
 * Which requisitions the list shows. Each person only gets the scopes RequisitionPolicy lets them see.
 */
enum RequisitionScope: string
{
    case Own = 'own';
    case Team = 'team';
    case All = 'all';

    /**
     * Name of the tab in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Own => 'Mías',
            self::Team => 'De mi equipo',
            self::All => 'Todas',
        };
    }

    /**
     * The scopes the user can choose, the default one first: whoever sees every requisition starts with all of them,
     * a coordinator adds their team and everyone else only sees their own.
     *
     * @return non-empty-list<self>
     */
    public static function availableFor(User $user): array
    {
        if ($user->can('view all requisitions')) {
            return [self::All, self::Own];
        }

        if ($user->can('approve team requisitions')) {
            return [self::Own, self::Team];
        }

        return [self::Own];
    }
}
