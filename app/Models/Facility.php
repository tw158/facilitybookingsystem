<?php
// Facility Management module owner: Tow Jia Wei (25WMR09870).
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Facility extends Model {
    use SoftDeletes;
    public const TYPES = ['Discussion room','Seminar room','Meeting room','Sports facility','Individual study room'];
    public const SPORT_TYPES = ['Badminton','Basketball','Futsal','Volleyball','Tennis','Table tennis','Squash','Swimming','Gym'];
    public const BOOKING_MODES = ['exclusive', 'shared_capacity'];
    public const SHARED_SPORT_TYPES = ['Swimming', 'Gym'];
    protected $fillable = ['name','type','sport_type','booking_mode','capacity','unit_count','location','description',
    'photo_path','is_active','archive_reason','archived_by','operating_days','opening_time','closing_time','slot_minutes','amenities','booking_rules'];
    protected $attributes = ['unit_count' => 1, 'booking_mode' => 'exclusive'];
    protected function casts(): array { return ['is_active'=>'boolean', 'unit_count'=>'integer',
    'operating_days'=>'array', 'slot_minutes'=>'integer']; }
    public function isSharedCapacity(): bool { return $this->booking_mode === 'shared_capacity'; }
    public function unitLabel(): string { return $this->isSharedCapacity() ? 'Personal space' :
    ($this->sport_type === 'Table tennis' ? 'Table' : ($this->type === 'Sports facility' ? 'Court' : 'Room')); }
    public function requiresUnitSelection(): bool
    {
        return !$this->isSharedCapacity() && ($this->unit_count > 1
            || ($this->type === 'Sports facility'
                && ($this->sport_type === 'Badminton' || str_contains(strtolower($this->name), 'badminton'))));
    }
    public function bookings(): HasMany { return $this->hasMany(Booking::class); }
    public function waitlists(): HasMany { return $this->hasMany(BookingWaitlist::class); }
    public function maintenancePeriods(): HasMany { return $this->hasMany(FacilityMaintenancePeriod::class); }
    public function closures(): HasMany { return $this->hasMany(FacilityClosure::class); }
    public function archivedBy(): BelongsTo { return $this->belongsTo(User::class,'archived_by'); }
    public function scopeFiltered($query, array $filters) {
        return $query->when($filters['search'] ?? null, fn($q,$v)=>$q->where('name','like','%'.$v.'%'))
            ->when($filters['type'] ?? null, fn($q,$v)=>$q->where('type',$v))
            ->when($filters['sport_type'] ?? null, fn($q,$v)=>$q->where('sport_type',$v))
            ->when($filters['location'] ?? null, fn($q,$v)=>$q->where('location','like','%'.$v.'%'))
            ->when($filters['min_capacity'] ?? null, fn($q,$v)=>$q->where('capacity','>=',$v));
    }
}
