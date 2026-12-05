<?php
// Author: Au Zhen Lun (25WMR09808) — Approval & Notification Module
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class BookingNotification extends Model { protected $fillable=['user_id','booking_id','message','read_at']; 
protected function casts():array{return ['read_at'=>'datetime'];} public function booking():BelongsTo{return $this->belongsTo(Booking::class);} }
