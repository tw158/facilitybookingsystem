<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Facility;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $stats = [];

        if ($user->can('view-own-bookings')) {
            $stats[] = [
                'label' => 'Pending requests',
                'count' => $user->bookings()->where('status', 'pending')->count(),
                'url' => route('bookings.mine', ['status' => 'pending']),
                'icon' => 'time-five',
            ];
            $stats[] = [
                'label' => 'Upcoming approved bookings',
                'count' => $user->bookings()->where('status', 'approved')->where('starts_at', '>', now())->count(),
                'url' => route('bookings.mine', ['status' => 'approved']),
                'icon' => 'calendar-check',
            ];
        }

        if ($user->can('manage-bookings')) {
            $stats[] = [
                'label' => 'Requests awaiting review',
                'count' => Booking::where('status', 'pending')->count(),
                'url' => route('admin.bookings.index', ['status' => 'pending']),
                'icon' => 'time-five',
            ];
        }

        if ($user->can('manage-facilities')) {
            $stats[] = [
                'label' => 'Active facilities',
                'count' => Facility::where('is_active', true)->count(),
                'url' => route('admin.facilities.index', ['status' => 'active']),
                'icon' => 'building',
            ];
        }

        return view('dashboard', compact('stats'));
    }
}
