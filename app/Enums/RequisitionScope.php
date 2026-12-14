<?php

namespace App\Enums;

use App\Models\User;

/**
 * Which requisitions the list shows. Each person only gets the scopes RequisitionPolicy lets them see.
 */
enum RequisitionScope: string
{
    case Own = 'own';
    case All = 'all';

    /**
     * Name of the tab in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Own => 'Mías',
            self::All => 'Todas',
        };
    }

    /**
     * The scopes the user can choose, the default one first: whoever sees every requisition (coordinators, managers and
     * administrators) starts with all of them, and only gets their own apart once they have one; everyone else only sees
     * their own.
     *
     * @return non-empty-list<self>
     */
    public static function availableFor(User $user): array
    {
        if (! $user->can('view all requisitions')) {
            return [self::Own];
        }

        return $user->requisitions()->exists() ? [self::All, self::Own] : [self::All];
    }
}
