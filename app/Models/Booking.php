<?php
// Author: Soo Bing Cheng (25WMR09861)

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Facility;

class Booking extends Model
{
    protected $fillable = ['user_id', 'facility_id', 'unit_number', 'starts_at', 'ends_at', 'purpose', 'status'];
    protected $attributes = ['unit_number' => 1];
    protected function casts(): array { return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'unit_number' => 'integer']; }
    public function assignedUnitLabel(): string
    {
        if ($this->facility?->isSharedCapacity()) return 'Personal reservation · 1 person';
        return ($this->facility?->unitLabel() ?? 'Unit').' '.$this->unit_number;
    }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function facility(): BelongsTo { return $this->belongsTo(Facility::class)->withTrashed(); }
}
