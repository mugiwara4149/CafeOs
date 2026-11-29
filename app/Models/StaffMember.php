<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class StaffMember extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_PERMISSIONS = [
        'Manager' => [
            'manage_tables',
            'manage_bookings',
            'take_orders',
            'prepare_orders',
            'settle_bills',
            'resolve_calls',
            'toggle_menu',
            'manage_team',
        ],
        'Floor Host' => [
            'manage_tables',
            'manage_bookings',
            'take_orders',
            'resolve_calls',
        ],
        'Barista' => [
            'prepare_orders',
            'toggle_menu',
        ],
        'Chef' => [
            'prepare_orders',
            'toggle_menu',
        ],
        'Cashier' => [
            'manage_tables',
            'take_orders',
            'settle_bills',
            'resolve_calls',
        ],
    ];

    protected $fillable = [
        'cafe_id',
        'name',
        'phone',
        'password',
        'plain_password',
        'email',
        'role',
        'shift',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'plain_password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'plain_password' => 'encrypted',
            'is_active' => 'boolean',
        ];
    }

    public function isManager(): bool
    {
        return $this->role === 'Manager';
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isManager()) {
            return true;
        }

        return in_array($permission, self::ROLE_PERMISSIONS[$this->role] ?? [], true);
    }

    public function getViewablePasswordAttribute(): ?string
    {
        try {
            return $this->plain_password;
        } catch (\Throwable) {
            return null;
        }
    }

    public function cafe(): BelongsTo
    {
        return $this->belongsTo(Cafe::class);
    }
}