<?php

namespace App\Http\Controllers;

use App\Models\BookingNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingNotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()->bookingNotifications()->latest()->paginate(15);

        return view('notifications.index', compact('notifications'));
    }

    public function markAsRead(Request $request, BookingNotification $notification): RedirectResponse
    {
        $ownedNotification = $request->user()
            ->bookingNotifications()
            ->whereKey($notification->getKey())
            ->firstOrFail();

        if ($ownedNotification->read_at === null) {
            $ownedNotification->update(['read_at' => now()]);
        }

        return redirect()->route('notifications.index')->with('success', 'Notification marked as read.');
    }
}
