<?php
// Facility Management module owner: Tow Jia Wei (25WMR09870).
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FacilityMaintenancePeriod extends Model {
    protected $fillable = ['facility_id','starts_at','ends_at','reason'];
    protected function casts(): array { return ['starts_at'=>'datetime','ends_at'=>'datetime']; }
    public function facility() { return $this->belongsTo(Facility::class)->withTrashed(); }
}
