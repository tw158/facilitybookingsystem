<?php

namespace App\Models;
// User profile module owner: WONG TONG WEI (25WMR09875).
use App\Notifications\PlainTextPasswordReset;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    public const ROLES = ['student', 'admin'];
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
    'university_id',
    'name',
    'email',
    'phone',
    'password',
];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'booking_cooldown_until' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
    public function bookingNotifications(): HasMany { return $this->hasMany(BookingNotification::class); }
    public function bookingWaitlists(): HasMany { return $this->hasMany(BookingWaitlist::class); }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new PlainTextPasswordReset($token));
    }
}
