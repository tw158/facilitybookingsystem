<?php
// Author: Tow Jia Wei (25WMR09870) — Facility Management Module
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Facility extends Model { protected $fillable=['name','type','capacity','location','description','is_active']; protected function casts():array{return ['is_active'=>'boolean'];} public function bookings():HasMany{return $this->hasMany(Booking::class);} }
