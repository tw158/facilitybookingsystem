<?php
// Author: Au Zhen Lun (25WMR09808)
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller; 
use App\Models\Booking; use App\Models\BookingNotification; 
use Illuminate\Http\Request; 
use Illuminate\Validation\Rule;
class BookingApprovalController extends Controller {
 public function index(Request $request)
 {
     $filters = $request->validate([
         'status' => ['sometimes', 'nullable', Rule::in(['all', 'pending', 'approved', 'rejected'])],
     ]);
     $status = $filters['status'] ?? 'all';
     $query = Booking::with('user', 'facility');

     if ($status !== 'all') {
         $query->where('status', $status);
     }

     $bookings = $query->latest()->paginate(15)->withQueryString();

     return view('admin.bookings.index', ['bookings' => $bookings, 'status' => $status]);
 }
 public function update(Request $r,Booking $booking){$data=$r->validate(['status'=>['required',Rule::in(['approved','rejected'])]]);
    if($booking->status!=='pending')return back()->withErrors(['booking'=>'Only pending bookings can be decided.']);
        $booking->update($data);BookingNotification::create(['user_id'=>$booking->user_id,'booking_id'=>$booking->id,'message'=>"Your booking #{$booking->id} has been {$data['status']}."]);
    return back()->with('success','Booking decision saved and notification created.');}
}
