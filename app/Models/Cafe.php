<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cafe extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'tagline',
        'description',
        'logo_path',
        'banner_path',
        'primary_color',
        'secondary_color',
        'accent_color',
        'font_family',
        'contact_phone',
        'contact_email',
        'upi_id',
        'opening_time',
        'closing_time',
        'slot_duration',
        'address',
        'city',
        'state',
        'zip_code',
        'country',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active'     => 'boolean',
            'slot_duration' => 'integer',
        ];
    }
        public function generateTimeSlots(): array
        {
            try {
                $openStr = substr((string) ($this->opening_time ?: '09:00'), 0, 5);
                $closeStr = substr((string) ($this->closing_time ?: '22:00'), 0, 5);

                $start = Carbon::createFromFormat('H:i',$openStr);
                $end = Carbon::createFromFormat('H:i',$closeStr);
                $step = max(30, min(240, (int) ($this->slot_duration ?: 120)));

                if ($end->lte($start)) {
                    $end =$start->copy()->addHours(12);
                }

                $slots = [];
                while ($start->lt($end)) {
                    $slots[] =$start->format('H:i');
                    $start->addMinutes($step);
                }

                return $slots ?: ['09:00', '11:00', '13:00', '15:00', '17:00', '19:00', '21:00'];
            } catch (\Throwable) {
                return ['09:00', '11:00', '13:00', '15:00', '17:00', '19:00', '21:00'];
            }
        }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class)->orderBy('sort_order');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function menuItems(): HasMany
    {
        return $this->hasMany(MenuItem::class)->orderBy('category')->orderBy('name');
    }

    public function staffMembers(): HasMany
    {
        return $this->hasMany(StaffMember::class)->orderBy('role')->orderBy('name');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}