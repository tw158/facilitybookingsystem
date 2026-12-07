<?php
// Facility Management module owner: Tow Jia Wei (25WMR09870).
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FacilityClosure extends Model {
    protected $fillable = ['facility_id','unit_number','starts_at','ends_at','reason','closed_by','reopened_at','reopened_by'];
    protected function casts(): array { return ['starts_at'=>'datetime','ends_at'=>'datetime','reopened_at'=>'datetime']; }
}
