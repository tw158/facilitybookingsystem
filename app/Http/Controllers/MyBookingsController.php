<?php
namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Facility;
use Illuminate\Http\Request;

class MyBookingsController extends Controller
{
    public function index(Request $request)
    {
        return view('bookings.mine', ['records' => Booking::query()->with('facility')->where('user_id', $request->user()->id)->latest('starts_at')->get(), 'facilities'=>Facility::where('is_active',true)->orderBy('name')->get(), 'notifications'=>$request->user()->bookingNotifications()->latest()->take(5)->get()]);
    }
}

