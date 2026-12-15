<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $signature_path The image of their signature, in the private disk; printed in the PDF once they send or authorize.
 * @property Carbon|null $email_verified_at
 * @property Carbon|null $deactivated_at When their access was taken away; their history stays.
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'signature_path', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, TwoFactorAuthenticatable;

    /** Where the signatures are kept: private, nobody opens them by a public link. */
    public const string SignatureDisk = 'local';

    /** @return HasMany<BankAccount, $this> */
    public function bankAccounts(): HasMany
    {
        return $this->hasMany(BankAccount::class);
    }

    /** @return HasMany<Requisition, $this> */
    public function requisitions(): HasMany
    {
        return $this->hasMany(Requisition::class, 'requester_id');
    }

    /** @return HasMany<Approval, $this> */
    public function approvals(): HasMany
    {
        return $this->hasMany(Approval::class, 'approver_id');
    }

    /**
     * Whether the user appears in requisitions, approvals, bank accounts or the history of the equipment.
     * Deleting a user with history would break those records, so they have to stay.
     */
    public function hasHistory(): bool
    {
        return $this->requisitions()->withTrashed()->exists()
            || $this->approvals()->exists()
            || $this->bankAccounts()->exists()
            || Requisition::query()->where('closed_by', $this->id)->exists()
            || EquipmentLoan::query()->whereAny(['handed_out_by', 'received_by'], $this->id)->exists()
            || EquipmentEvent::query()->where('user_id', $this->id)->exists()
            || VehicleItemEvent::query()->where('user_id', $this->id)->exists();
    }

    public function isDeactivated(): bool
    {
        return $this->deactivated_at !== null;
    }

    /**
     * Users who were not deactivated, including those who have not accepted their invitation yet.
     *
     * @param  Builder<User>  $query
     */
    public function scopeEnabled(Builder $query): void
    {
        $query->whereNull('deactivated_at');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
