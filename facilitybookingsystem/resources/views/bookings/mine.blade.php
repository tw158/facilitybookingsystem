@extends('layouts.user')
@section('title', 'My bookings')
@section('content')
<div class="app-page-heading"><div><div class="section-label"><i class="bx bx-calendar-plus"></i> Booking centre</div><h1 class="h3">My bookings</h1><p class="text-body-secondary mb-0">Plan your campus activities and keep every reservation organised.</p></div><span class="soft-icon"><i class="bx bx-calendar-check"></i></span></div>
<div class="card card-body p-3 p-sm-4 mb-4 booking-form-card">
    <div class="section-label"><i class="bx bx-plus-circle"></i> New request</div><h2 class="h5 mb-3">Reserve a facility</h2>
    <p>Times use {{ config('app.timezone') }}. <a href="{{ route('facilities.index') }}">Browse facilities and check availability</a>.</p>
    <form method="POST" action="{{ route('bookings.store') }}" class="row g-3">@csrf
        <div class="col-lg-4"><label class="form-label" for="facility_id">Facility</label><select class="form-select" id="facility_id" name="facility_id" required><option value="">Choose a facility</option>@foreach($facilities as $facility)<option value="{{$facility->id}}" @selected(old('facility_id', request('facility_id'))==$facility->id)>{{$facility->name}} ({{$facility->location}})</option>@endforeach</select></div>
        <div class="col-lg-4"><label class="form-label" for="starts_at">Start</label><input class="form-control" id="starts_at" name="starts_at" type="datetime-local" required value="{{ old('starts_at', request('from')) }}"></div>
        <div class="col-lg-4"><label class="form-label" for="ends_at">End</label><input class="form-control" id="ends_at" name="ends_at" type="datetime-local" required value="{{ old('ends_at', request('to')) }}"></div>
        <div class="col-md-9"><label class="form-label" for="purpose">Purpose</label><input class="form-control" id="purpose" name="purpose" maxlength="500" required value="{{ old('purpose') }}"></div>
        <div class="col-md-3 d-flex align-items-end"><button class="btn btn-primary w-100">Submit request</button></div>
    </form>
</div>
<section class="card card-body mb-4" aria-labelledby="booking-notifications">
    <h2 class="h6 mb-2" id="booking-notifications">Recent notifications</h2>
    <ul class="notification-list">
        @forelse($notifications as $notification)
            <li>
                <i class="bx bx-bell" aria-hidden="true"></i>
                <div>
                    <div>{{ $notification->message }}</div>
                    <time class="small text-body-secondary" datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->diffForHumans() }}</time>
                </div>
            </li>
        @empty
            <li class="small text-body-secondary">No notifications yet.</li>
        @endforelse
    </ul>
</section>
<div class="card card-body record-card"><h2 class="h6 mb-3">Booking history</h2>
    @if(count($records) === 0)
        <div class="text-center py-4"><span class="soft-icon mx-auto mb-3"><i class="bx bx-calendar-x"></i></span><h2 class="h5 mb-2">No bookings yet</h2><p class="text-body-secondary mb-0">Your upcoming reservations will appear here.</p></div>
    @else
        <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th scope="col">Booking ID</th><th scope="col">Facility</th><th scope="col">Start</th><th scope="col">End</th><th scope="col">Status</th><th scope="col"></th></tr></thead>
        <tbody>@foreach($records as $record)<tr><td>#{{ $record->id }}</td><td class="fw-semibold">{{ $record->facility->name ?? 'Facility #'.$record->facility_id }}</td><td>{{ $record->starts_at->format('d M Y H:i') }}</td><td>{{ $record->ends_at->format('d M Y H:i') }}</td><td><span class="booking-status status-{{ $record->status }}">{{ ucfirst($record->status) }}</span></td><td>@if(in_array($record->status, ['pending', 'approved']) && $record->starts_at->isFuture())<form method="POST" action="{{ route('bookings.cancel', $record) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-danger">Cancel</button></form>@endif</td></tr>@endforeach</tbody></table></div>
    @endif
</div>
@endsection
