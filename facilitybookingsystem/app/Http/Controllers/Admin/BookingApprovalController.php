<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Booking,BookingNotification,Facility};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
class BookingApprovalController extends Controller {
    public function index() { return view('admin.bookings.index',['bookings'=>Booking::with('user','facility')->latest()->paginate(15)]); }
    public function update(Request $r, Booking $booking) {
        $data = $r->validate(['status'=>['required',Rule::in(['approved','rejected'])]]);
        DB::transaction(function () use ($booking,$data) {
            Facility::withTrashed()->whereKey($booking->facility_id)->lockForUpdate()->firstOrFail();
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') throw ValidationException::withMessages(['booking'=>'Only pending bookings can be decided.']);
            $locked->update($data);
            BookingNotification::create(['user_id'=>$locked->user_id,'booking_id'=>$locked->id,
                'message'=>"Your booking #{$locked->id} has been {$data['status']}."]);
        },3);
        return back()->with('success','Booking decision saved and notification created.');
    }
}
