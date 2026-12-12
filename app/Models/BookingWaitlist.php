<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingWaitlist extends Model
{
    protected $fillable = [
        'user_id', 'facility_id', 'unit_number', 'starts_at', 'ends_at', 'status', 'notified_at', 'promoted_booking_id',
    ];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'notified_at' => 'datetime'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function facility(): BelongsTo { return $this->belongsTo(Facility::class); }
    public function promotedBooking(): BelongsTo { return $this->belongsTo(Booking::class, 'promoted_booking_id'); }
}
