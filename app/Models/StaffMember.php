<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class StaffMember extends Authenticatable
{
    use HasFactory, Notifiable;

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