<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Facility extends Model {
    use SoftDeletes;
    public const TYPES = ['Discussion room','Seminar room','Meeting room','Sports facility'];
    protected $fillable = ['name','type','capacity','unit_count','location','description','photo_path','is_active','archive_reason','archived_by'];
    protected $attributes = ['unit_count' => 1];
    protected function casts(): array { return ['is_active'=>'boolean', 'unit_count'=>'integer']; }
    public function unitLabel(): string { return $this->type === 'Sports facility' ? 'Court' : 'Room'; }
    public function requiresUnitSelection(): bool
    {
        return $this->unit_count > 1
            || ($this->type === 'Sports facility' && str_contains(strtolower($this->name), 'badminton'));
    }
    public function bookings(): HasMany { return $this->hasMany(Booking::class); }
    public function maintenancePeriods(): HasMany { return $this->hasMany(FacilityMaintenancePeriod::class); }
    public function archivedBy(): BelongsTo { return $this->belongsTo(User::class,'archived_by'); }
    public function scopeFiltered($query, array $filters) {
        return $query->when($filters['search'] ?? null, fn($q,$v)=>$q->where('name','like','%'.$v.'%'))
            ->when($filters['type'] ?? null, fn($q,$v)=>$q->where('type',$v))
            ->when($filters['location'] ?? null, fn($q,$v)=>$q->where('location','like','%'.$v.'%'))
            ->when($filters['min_capacity'] ?? null, fn($q,$v)=>$q->where('capacity','>=',$v));
    }
}
