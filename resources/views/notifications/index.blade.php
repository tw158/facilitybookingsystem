@extends('layouts.user')
@section('title', 'Notifications')
@section('content')
<div class="app-page-heading">
    <div>
        <div class="section-label"><i class="bx bx-bell"></i> Updates</div>
        <h1 class="h3">Notifications</h1>
        <p class="text-body-secondary mb-0">Booking updates for your account.</p>
    </div>
    <span class="soft-icon"><i class="bx bx-bell"></i></span>
</div>

<div class="d-grid gap-3">
    @forelse($notifications as $notification)
        <article class="card card-body {{ $notification->read_at ? 'border-light' : 'border-primary' }}">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                <div>
                    <span class="badge {{ $notification->read_at ? 'bg-label-secondary' : 'bg-label-primary' }}">
                        {{ $notification->read_at ? 'Read' : 'Unread' }}
                    </span>
                    <p class="mb-1 mt-2">{{ $notification->message }}</p>
                    <time class="small text-body-secondary" datetime="{{ $notification->created_at->toIso8601String() }}">
                        {{ $notification->created_at->format('d M Y H:i') }}
                    </time>
                </div>
                @if($notification->read_at === null)
                    <form method="POST" action="{{ route('notifications.read', $notification) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-sm btn-outline-primary">Mark as Read</button>
                    </form>
                @endif
            </div>
        </article>
    @empty
        <div class="card card-body text-center text-body-secondary">No notifications yet.</div>
    @endforelse
</div>

<div class="mt-3">{{ $notifications->links() }}</div>
@endsection
