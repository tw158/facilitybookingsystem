<?php
// Author: Au Zhen Lun (25WMR09808)
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller; use App\Models\Booking; use App\Models\BookingNotification; use Illuminate\Http\Request; use Illuminate\Validation\Rule;
class BookingApprovalController extends Controller {
 public function index(){return view('admin.bookings.index',['bookings'=>Booking::with('user','facility')->latest()->paginate(15)]);}
 public function update(Request $r,Booking $booking){$data=$r->validate(['status'=>['required',Rule::in(['approved','rejected'])]]);if($booking->status!=='pending')return back()->withErrors(['booking'=>'Only pending bookings can be decided.']);$booking->update($data);BookingNotification::create(['user_id'=>$booking->user_id,'booking_id'=>$booking->id,'message'=>"Your booking #{$booking->id} has been {$data['status']}."]);return back()->with('success','Booking decision saved and notification created.');}
}
