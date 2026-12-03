<?php
namespace App\Http\Controllers;

use App\Services\BookingApiClient;
use Illuminate\Http\Request;

class MyBookingsController extends Controller
{
    public function index(Request $request, BookingApiClient $client)
    {
        $result = $client->forUser($request->user());
        return view('bookings.mine', $result);
    }
}

