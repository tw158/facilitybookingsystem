<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingNotification;
use App\Models\Facility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BookingApprovalController extends Controller
{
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

        return view('admin.bookings.index', compact('bookings', 'status'));
    }

    public function update(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
        ]);

        DB::transaction(function () use ($booking, $data) {
            // Keep decisions serialized with facility archive and booking writes.
            Facility::withTrashed()->whereKey($booking->facility_id)->lockForUpdate()->firstOrFail();
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['booking' => 'Only pending bookings can be decided.']);
            }

            $locked->update($data);
            BookingNotification::create([
                'user_id' => $locked->user_id,
                'booking_id' => $locked->id,
                'message' => "Your booking #{$locked->id} has been {$data['status']}.",
            ]);
        }, 3);

        return back()->with('success', 'Booking decision saved and notification created.');
    }
}
