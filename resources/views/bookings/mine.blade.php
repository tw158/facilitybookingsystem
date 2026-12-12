@extends('layouts.user')
@section('title', 'My bookings')
@section('content')
<div class="app-page-heading">
    <div>
        <h1 class="h3">My bookings</h1>
        <p class="text-body-secondary mb-0">View your requests and manage upcoming bookings.</p>
    </div>
    <a class="btn btn-primary" href="{{ route('facilities.index') }}">Book a facility</a>
</div>
@if($slot)
@php($availabilityUrl = route('facilities.show', ['facility' => $slot['facility'], 'date' => $slot['start']->toDateString(), 'unit' => $slot['unit']]))
<div class="card card-body p-3 p-sm-4 mb-4 booking-form-card">
    <div class="d-flex justify-content-between align-items-start gap-2 mb-3"><h2 class="h5 mb-0">Confirm your booking</h2><a class="btn btn-sm btn-icon btn-outline-secondary" href="{{ $availabilityUrl }}" aria-label="Close booking time slot" title="Close booking time slot"><i class="bx bx-x" aria-hidden="true"></i></a></div>
    <p>Times are shown in Malaysia time.
        <a href="{{ $availabilityUrl }}">Choose another time slot</a>.
    </p>
    <form method="POST" action="{{ route('bookings.store') }}" class="row g-3" id="new-request">
        @csrf
        <input type="hidden" name="malaysia_time" value="1">
        <input type="hidden" name="facility_id" value="{{ $slot['facility']->id }}">
        @if($slot['unit'])
            <input type="hidden" name="unit_number" value="{{ $slot['unit'] }}">
        @endif
        <input type="hidden" name="starts_at" value="{{ $slot['start']->format('Y-m-d\TH:i') }}">
        <input type="hidden" name="ends_at" value="{{ $slot['end']->format('Y-m-d\TH:i') }}">
        <dl class="col-12 row g-2 mb-0">
            <div class="col-md-4"><dt>Facility</dt><dd class="mb-0">{{ $slot['facility']->name }}{{ $slot['unit'] ? ' · '.$slot['facility']->unitLabel().' '.$slot['unit'] : '' }} ({{ $slot['facility']->location }})@if($slot['facility']->isSharedCapacity())<small class="d-block">{{ $slot['facility']->sport_type }} · Personal reservation · 1 person</small>@endif</dd></div>
            <div class="col-md-4"><dt>Start</dt><dd class="mb-0">{{ $slot['start']->format('d M Y, g:i A') }}</dd></div>
            <div class="col-md-4"><dt>End</dt><dd class="mb-0">{{ $slot['end']->format('d M Y, g:i A') }}</dd></div>
        </dl>
        <div class="col-12 col-md-auto d-flex align-items-end">
            <button class="btn btn-primary w-100">Submit request</button>
        </div>
        <div class="col-12 col-md-auto d-flex align-items-end"><a class="btn btn-outline-secondary w-100" href="{{ $availabilityUrl }}">Cancel</a></div>
    </form>
</div>
@endif
@if($notifications->isNotEmpty())<div class="card card-body p-3 p-sm-4 mb-4 notification-panel"><div class="section-label"><i class="bx bx-bell"></i> Updates</div><h2 class="h5 mb-3">Recent notifications</h2><ul class="mb-0 ps-3">@foreach($notifications as $notification)<li class="mb-1">{{$notification->message}} <small class="text-body-secondary">{{$notification->created_at->diffForHumans()}}</small></li>@endforeach</ul></div>@endif
@if($waitlists->isNotEmpty())<div class="card card-body p-3 p-sm-4 mb-4"><div class="section-label"><i class="bx bx-time-five"></i> Waitlist</div><h2 class="h5 mb-3">My waitlist entries</h2><div class="table-responsive"><table class="table align-middle mb-0"><thead class="table-light"><tr><th>Facility</th><th>Time</th><th>Status</th><th></th></tr></thead><tbody>@foreach($waitlists as $waitlist)<tr><td class="fw-semibold">{{ $waitlist->facility->name }}<small class="d-block text-body-secondary">{{ $waitlist->facility->unitLabel() }} {{ $waitlist->unit_number }}</small></td><td>{{ $waitlist->starts_at->format('d M Y H:i') }} – {{ $waitlist->ends_at->format('H:i') }}</td><td><span class="badge {{ $waitlist->status === 'notified' ? 'bg-label-success' : 'bg-label-warning' }}">{{ $waitlist->status === 'notified' ? 'Slot released – book now' : 'Waiting' }}</span></td><td><form method="POST" action="{{ route('waitlists.cancel', $waitlist) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-danger">Leave waitlist</button></form></td></tr>@endforeach</tbody></table></div></div>@endif
<div class="card card-body p-3 p-sm-4 record-card" id="booking-list">
    <form method="GET" action="{{ route('bookings.mine') }}#booking-list" class="row g-2 align-items-end mb-3">
        @if($slot)
            <input type="hidden" name="facility_id" value="{{ $slot['facility']->id }}">
            @if($slot['unit'])
                <input type="hidden" name="unit_number" value="{{ $slot['unit'] }}">
            @endif
            <input type="hidden" name="from" value="{{ $slot['start']->format('Y-m-d\TH:i') }}">
            <input type="hidden" name="to" value="{{ $slot['end']->format('Y-m-d\TH:i') }}">
        @endif
        <div class="col-sm-auto">
            <label class="form-label" for="booking-status-filter">Booking status</label>
            <select class="form-select" id="booking-status-filter" name="status">
                <option value="">All statuses</option>
                @foreach($statuses as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-auto"><button type="submit" class="btn btn-outline-primary">Filter</button></div>
    </form>
    @if($bookingState !== 'success')
        <div class="alert alert-warning mb-0" role="alert">Booking history is temporarily unavailable. Please try again later.</div>
    @elseif(count($records) === 0)
        <div class="text-center py-4"><span class="soft-icon mx-auto mb-3"><i class="bx bx-calendar-x"></i></span><h2 class="h5 mb-2">{{ $status ? 'No bookings match this status' : 'No bookings yet' }}</h2><p class="text-body-secondary mb-0">{{ $status ? 'Select another status to see more bookings.' : 'Your upcoming reservations will appear here.' }}</p></div>
    @else
        <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th scope="col">Booking ID</th><th scope="col">Facility</th><th scope="col">Start</th><th scope="col">End</th><th scope="col">Status</th><th scope="col"></th></tr></thead>
        <tbody>@foreach($records as $record)<tr><td>#{{ $record['id'] }}</td><td class="fw-semibold">{{ $record['facilityName'] }}<small class="d-block text-body-secondary">@if(($record['bookingMode'] ?? 'exclusive') === 'shared_capacity'){{ $record['sportType'] ? $record['sportType'].' · ' : '' }}Personal reservation · 1 person @else {{ $record['assignedUnitLabel'] }} @endif</small></td><td>{{ $record['startsAt']->format('d M Y H:i') }}</td><td>{{ $record['endsAt']->format('d M Y H:i') }}</td><td><span class="booking-status status-{{ $record['status'] }}">{{ ucfirst($record['status']) }}</span></td><td>@if(in_array($record['status'], ['pending', 'approved']) && $record['startsAt']->isFuture())<form method="POST" action="{{ route('bookings.cancel', $record['id']) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-danger">Cancel</button></form>@endif</td></tr>@endforeach</tbody></table></div>
    @endif
</div>
@endsection
