<?php

namespace App\Models;

use Database\Factories\BankAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['user_id', 'bank_name', 'account_holder', 'account_type', 'account_number', 'bank_city', 'branch_number', 'is_active'])]
class BankAccount extends Model
{
    /** @use HasFactory<BankAccountFactory> */
    use HasFactory;

    /** @var list<string> */
    public const ACCOUNT_TYPES = ['debit_card', 'account', 'clabe'];

    /** @var list<string> */
    protected $hidden = ['account_number'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'account_number' => 'encrypted',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Bank and last four digits, for example "BBVA ••••4321". The full number never leaves the server.
     */
    public function label(): string
    {
        return $this->bank_name.' ••••'.Str::substr($this->account_number, -4);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Requisition, $this> */
    public function requisitions(): HasMany
    {
        return $this->hasMany(Requisition::class);
    }
}
