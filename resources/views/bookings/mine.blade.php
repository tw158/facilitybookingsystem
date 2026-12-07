@extends('layouts.user')
@section('title', 'My bookings')
@section('content')
<div class="app-page-heading"><div><div class="section-label"><i class="bx bx-calendar-plus"></i> Booking centre</div><h1 class="h3">My bookings</h1><p class="text-body-secondary mb-0">Plan your campus activities and keep every reservation organised.</p></div><span class="soft-icon"><i class="bx bx-calendar-check"></i></span></div>
<div class="card card-body p-3 p-sm-4 mb-4 booking-form-card">
    <div class="section-label"><i class="bx bx-plus-circle"></i> New request</div><h2 class="h5 mb-3">Reserve a facility</h2>
    <p>Times are shown in Malaysia time.
        @if($slot)
            <a href="{{ route('facilities.show', ['facility' => $slot['facility'], 'date' => $slot['start']->toDateString(), 'unit' => $slot['unit']]) }}">Choose another time slot</a>.
        @else
            <a href="{{ route('facilities.index') }}">Browse facilities and check availability</a>.
        @endif
    </p>
    <form method="POST" action="{{ route('bookings.store') }}" class="row g-3" id="new-request">@csrf
        <input type="hidden" name="malaysia_time" value="1">
        @if($slot)
            <input type="hidden" name="facility_id" value="{{ $slot['facility']->id }}">
            @if($slot['unit'])
                <input type="hidden" name="unit_number" value="{{ $slot['unit'] }}">
            @endif
            <input type="hidden" name="starts_at" value="{{ $slot['start']->format('Y-m-d\TH:i') }}">
            <input type="hidden" name="ends_at" value="{{ $slot['end']->format('Y-m-d\TH:i') }}">
            <dl class="col-12 row g-2 mb-0">
                <div class="col-md-4"><dt>Facility</dt><dd class="mb-0">{{ $slot['facility']->name }}{{ $slot['unit'] ? ' · '.$slot['facility']->unitLabel().' '.$slot['unit'] : '' }} ({{ $slot['facility']->location }})</dd></div>
                <div class="col-md-4"><dt>Start</dt><dd class="mb-0">{{ $slot['start']->format('d M Y, g:i A') }}</dd></div>
                <div class="col-md-4"><dt>End</dt><dd class="mb-0">{{ $slot['end']->format('d M Y, g:i A') }}</dd></div>
            </dl>
        @else
        <div class="col-md-3"><label class="form-label" for="facility_id">Facility</label><select class="form-select" id="facility_id" name="facility_id" required><option value="">Choose a facility</option>@foreach($facilities as $facility)<option value="{{$facility->id}}" @selected(old('facility_id', request('facility_id'))==$facility->id)>{{$facility->name}} ({{$facility->location}})</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label" for="starts_at">Start</label><input class="form-control" id="starts_at" name="starts_at" type="datetime-local" required value="{{ old('starts_at', request('from')) }}"></div>
        <div class="col-md-3"><label class="form-label" for="ends_at">End</label><input class="form-control" id="ends_at" name="ends_at" type="datetime-local" required value="{{ old('ends_at', request('to')) }}"></div>
        @endif
        <div class="{{ $slot ? 'col-12 col-md-auto' : 'col-md-3' }} d-flex align-items-end">
            <button class="btn btn-primary w-100">Submit request</button>
        </div>
    </form>
</div>
@if($notifications->isNotEmpty())<div class="card card-body p-3 p-sm-4 mb-4 notification-panel"><div class="section-label"><i class="bx bx-bell"></i> Updates</div><h2 class="h5 mb-3">Recent notifications</h2><ul class="mb-0 ps-3">@foreach($notifications as $notification)<li class="mb-1">{{$notification->message}} <small class="text-body-secondary">{{$notification->created_at->diffForHumans()}}</small></li>@endforeach</ul></div>@endif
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
    @if(count($records) === 0)
        <div class="text-center py-4"><span class="soft-icon mx-auto mb-3"><i class="bx bx-calendar-x"></i></span><h2 class="h5 mb-2">{{ $status ? 'No bookings match this status' : 'No bookings yet' }}</h2><p class="text-body-secondary mb-0">{{ $status ? 'Select another status to see more bookings.' : 'Your upcoming reservations will appear here.' }}</p></div>
    @else
        <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th scope="col">Booking ID</th><th scope="col">Facility</th><th scope="col">Start</th><th scope="col">End</th><th scope="col">Status</th><th scope="col"></th></tr></thead>
        <tbody>@foreach($records as $record)<tr><td>#{{ $record->id }}</td><td class="fw-semibold">{{ $record->facility->name ?? 'Facility #'.$record->facility_id }}<small class="d-block text-body-secondary">{{ $record->assignedUnitLabel() }}</small></td><td>{{ $record->starts_at->copy()->setTimezone(\App\Support\FacilityInput::VENUE_TIMEZONE)->format('d M Y H:i') }}</td><td>{{ $record->ends_at->copy()->setTimezone(\App\Support\FacilityInput::VENUE_TIMEZONE)->format('d M Y H:i') }}</td><td><span class="booking-status status-{{ $record->status }}">{{ ucfirst($record->status) }}</span></td><td>@if(in_array($record->status, ['pending', 'approved']) && $record->starts_at->isFuture())<form method="POST" action="{{ route('bookings.cancel', $record) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-danger">Cancel</button></form>@endif</td></tr>@endforeach</tbody></table></div>
    @endif
</div>
@endsection
