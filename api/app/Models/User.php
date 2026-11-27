<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'avatar_url', 'password', 'role', 'customer_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** Contents this account manager is responsible for. @return HasMany<Content, $this> */
    public function assignedContents(): HasMany
    {
        return $this->hasMany(Content::class, 'assignee_id');
    }

    /** Customers this account manager owns. @return HasMany<Customer, $this> */
    public function managedCustomers(): HasMany
    {
        return $this->hasMany(Customer::class, 'account_manager_id');
    }

    public function isAccountManager(): bool
    {
        return $this->role === UserRole::AccountManager;
    }

    public function isClient(): bool
    {
        return $this->role === UserRole::Client;
    }
}
