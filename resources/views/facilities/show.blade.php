@extends('layouts.user')
@section('title',$facility->name)
@section('content')
<a href="{{ route($returnRoute) }}" class="small">← {{ $adminView ? 'Return to Facility Management' : 'Browse facilities' }}</a>
<div class="card mt-3 mb-4 @if($facility->photo_path) facility-detail-with-photo @endif">
@if($facility->photo_path)
    <div class="facility-detail-media">
        <img class="facility-detail-photo" src="{{ route($photoRoute,$facility) }}" alt="{{ $facility->name }}">
    </div>
@endif
<div class="card-body"><div class="d-flex flex-wrap justify-content-between gap-3"><div><span class="section-label">Facility details</span><h1 class="h3 mb-2">{{ $facility->name }}</h1><div class="facility-meta"><span><i class="bx bx-category" aria-hidden="true"></i>{{ $facility->type }}@if($facility->sport_type) · {{ $facility->sport_type }}@endif</span><span><i class="bx bx-map" aria-hidden="true"></i>{{ $facility->location }}</span><span><i class="bx bx-group" aria-hidden="true"></i>{{ $facility->capacity }} {{ \Illuminate\Support\Str::plural('person',$facility->capacity) }} per {{ strtolower($facility->unitLabel()) }}</span><span>{{ $facility->unit_count }} {{ \Illuminate\Support\Str::plural(strtolower($facility->unitLabel()),$facility->unit_count) }}</span></div></div><span class="badge align-self-start {{ $facility->is_active ? 'bg-label-success' : 'bg-label-warning' }}">{{ $facility->is_active ? 'Active' : 'Inactive' }}</span></div>
<hr><p class="mb-0" style="white-space:pre-wrap">{{ $facility->description ?: 'No description available.' }}</p></div></div>
<div class="card card-body mb-4"><div class="row g-3">
<div class="col-md-6"><strong>Opening hours</strong><div>{{ substr($facility->opening_time ?? '09:00',0,5) }}–{{ substr($facility->closing_time ?? '18:00',0,5) }} · {{ $facility->slot_minutes ?: 60 }}-minute slots</div><div class="small text-muted">{{ implode(', ', array_map(fn($n) => [1=>'Mon',2=>'Tue',3=>'Wed',4=>'Thu',5=>'Fri',6=>'Sat',7=>'Sun'][$n], $facility->operating_days ?? range(1,7))) }}</div></div>
<div class="col-md-6"><strong>Reservable spaces</strong><div>{{ $facility->unit_count }} {{ \Illuminate\Support\Str::plural(strtolower($facility->unitLabel()), $facility->unit_count) }}, {{ $facility->capacity }} {{ \Illuminate\Support\Str::plural('person', $facility->capacity) }} each</div></div>
@if($facility->amenities)<div class="col-md-6"><strong>Equipment and amenities</strong><p class="mb-0" style="white-space:pre-wrap">{{ $facility->amenities }}</p></div>@endif
@if($facility->booking_rules)<div class="col-md-6"><strong>Booking rules</strong><p class="mb-0" style="white-space:pre-wrap">{{ $facility->booking_rules }}</p></div>@endif
</div></div>
@foreach($activeClosures as $closure)<div class="alert alert-warning" role="status"><strong>{{ $closure->unit_number ? $facility->unitLabel().' '.$closure->unit_number : 'Facility' }} closed:</strong> {{ $closure->reason }} @if($closure->ends_at) Reopens {{ $closure->ends_at->format('d M Y H:i') }}.@else Until further notice.@endif</div>@endforeach
<section class="card card-body mb-4" aria-labelledby="slot-heading" data-slot-section="availability">
    <div class="d-flex justify-content-between align-items-center gap-3">
        <h2 class="h5 mb-0" id="slot-heading">Available time slots</h2>
        <button type="button" class="btn btn-primary" data-slot-toggle="availability" aria-expanded="false" aria-controls="availability-panel">View Available Time Slot</button>
    </div>
    <div id="availability-panel" data-slot-panel="availability" hidden>
    <div class="d-flex justify-content-end mt-3"><button type="button" class="btn btn-sm btn-icon btn-outline-secondary" data-slot-close="availability" aria-label="Close availability" title="Close availability"><i class="bx bx-x" aria-hidden="true"></i></button></div>
    <div class="d-flex gap-3 align-items-start mb-3">
        <span class="soft-icon"><i class="bx bx-calendar-check" aria-hidden="true"></i></span>
        <div>
            <h3 class="h5 mb-1">{{ $requiresUnit ? 'Choose a '.strtolower($facility->unitLabel()) : 'Choose a time slot' }}</h3>
            <p class="text-muted mb-0">{{ $requiresUnit ? 'Select a date and a '.strtolower($facility->unitLabel()).' to see its time slots.' : 'Select one slot or two consecutive slots · Malaysia time' }}</p>
        </div>
    </div>
    @if(!$facility->is_active)
        <p class="mb-0 text-muted">This venue is currently inactive.</p>
    @else
        <form method="GET" action="{{ route($detailRoute, $facility) }}" class="row g-2 align-items-end mb-4" data-slot-filter>
            @if($requiresUnit && $unit)
                <input type="hidden" name="unit" value="{{ $unit }}">
            @endif
            <div class="col-sm-auto">
                <label for="slot-date" class="form-label">Date</label>
                <input id="slot-date" type="date" name="date" class="form-control" required data-slot-date
                    value="{{ $date }}" min="{{ $today->toDateString() }}" max="{{ $latest->toDateString() }}">
            </div>
            <div class="col-sm-auto"><button type="submit" class="btn btn-outline-primary">{{ $requiresUnit && !$unit ? 'Show availability' : 'Show times' }}</button></div>
        </form>

        @if($requiresUnit)
            <div class="row row-cols-2 row-cols-sm-3 row-cols-xl-5 g-2 mb-4" aria-label="{{ $facility->unitLabel() }} availability">
                @foreach($availableTimesByUnit as $number => $freeTimes)
                    <div class="col">
                        @if($freeTimes)
                            <a class="btn {{ $unit === $number ? 'btn-primary' : 'btn-outline-primary' }} d-block text-start h-100" data-slot-unit
                                href="{{ route($detailRoute, ['facility' => $facility, 'date' => $date, 'unit' => $number]) }}#court-times"
                                @if($unit === $number) aria-current="true" @endif>
                                <span class="d-block">{{ $facility->unitLabel() }} {{ $number }}</span>
                                <small>{{ $freeTimes }} {{ \Illuminate\Support\Str::plural('time', $freeTimes) }} left</small>
                            </a>
                        @else
                            <button type="button" class="btn btn-outline-secondary w-100 text-start h-100" disabled>
                                <span class="d-block">{{ $facility->unitLabel() }} {{ $number }}</span>
                                <small>No times available</small>
                            </button>
                        @endif
                    </div>
                @endforeach
            </div>
            @if(!array_sum($availableTimesByUnit))
                <p class="mb-0 text-muted">Choose another date to see more times.</p>
            @endif
        @endif

        @if(count($slots))<div class="table-responsive mb-4" aria-label="Availability by reservable space"><table class="table table-bordered align-middle text-center"><thead><tr><th scope="col">Time</th>@for($n=1;$n<=$facility->unit_count;$n++)<th scope="col">{{ $facility->unitLabel() }} {{ $n }}</th>@endfor</tr></thead><tbody>
        @foreach($slots as $slot)<tr><th scope="row">{{ $slot['start']->format('g:i A') }} – {{ $slot['end']->format('g:i A') }}</th>
        @foreach($slot['unit_states'] as $number=>$state)<td><span class="badge {{ match($state) {'Available'=>'bg-label-success','Pending Approval'=>'bg-label-warning','Booked'=>'bg-label-danger','Closed','Maintenance','Past'=>'bg-label-secondary',default=>'bg-label-info'} }}">{{ $state }}</span></td>@endforeach</tr>@endforeach
        </tbody></table></div>@endif

        @if($showTimes && count($slots))
            <h3 class="h6 mb-3" id="court-times">
                @if($requiresUnit){{ $facility->unitLabel() }} {{ $unit }} · @endif
                {{ $slots[0]['start']->format('l, j F Y') }}
            </h3>
        @endif
    @endif
    <div class="d-flex justify-content-end mt-3"><button type="button" class="btn btn-outline-secondary" data-slot-close="availability">Close availability</button></div>
    </div>
</section>
@can('view-own-bookings')
<section class="card card-body" aria-labelledby="booking-slot-heading" data-slot-section="booking">
    <div class="d-flex justify-content-between align-items-center gap-3">
        <h2 class="h5 mb-0" id="booking-slot-heading">Booking time slots</h2>
        <button type="button" class="btn btn-primary" data-slot-toggle="booking" aria-expanded="false" aria-controls="booking-panel">View Booking Time Slot</button>
    </div>
    <div id="booking-panel" data-slot-panel="booking" hidden>
    <div class="d-flex justify-content-end mt-3"><button type="button" class="btn btn-sm btn-icon btn-outline-secondary" data-slot-close="booking" aria-label="Close booking time slots" title="Close booking time slots"><i class="bx bx-x" aria-hidden="true"></i></button></div>
    @if(!$facility->is_active)
        <p class="mb-0 text-muted">This venue is currently inactive.</p>
    @elseif($requiresUnit && !$unit)
        <p class="mb-0 text-muted">Choose a {{ strtolower($facility->unitLabel()) }} in Available Time Slots first.</p>
    @elseif($showTimes && count($slots))
            <h3 class="h6 mb-3">@if($requiresUnit){{ $facility->unitLabel() }} {{ $unit }} · @endif{{ $slots[0]['start']->format('l, j F Y') }}</h3>
            <p class="small text-muted">Select one slot or two consecutive slots · Malaysia time</p>
            <div data-slot-picker>
                <div class="row row-cols-2 row-cols-sm-3 row-cols-xl-4 g-2">
                    @foreach($slots as $slot)
                        @php($label = $slot['start']->format('g:i A').' – '.$slot['end']->format('g:i A'))
                        <div class="col">
                            @if(auth()->user()->can('view-own-bookings') && $slot['status'] === 'Available')
                                <a class="btn btn-outline-primary d-block text-start h-100" data-booking-slot
                                    data-start="{{ $slot['start']->format('Y-m-d\TH:i') }}"
                                    data-end="{{ $slot['end']->format('Y-m-d\TH:i') }}"
                                    href="{{ route('bookings.mine', [
                                        'facility_id' => $facility->id,
                                        'unit_number' => $requiresUnit ? $unit : null,
                                        'from' => $slot['start']->format('Y-m-d\\TH:i'),
                                        'to' => $slot['end']->format('Y-m-d\\TH:i'),
                                    ]) }}#new-request">
                                    <span class="d-block fw-semibold">{{ $label }}</span>
                                    <small data-slot-state>Available</small>
                                </a>
                            @else
                                <div class="bg-light rounded border p-2 h-100 text-body-secondary">
                                    <span class="d-block fw-semibold">{{ $label }}</span>
                                    <small>{{ $slot['status'] }}</small>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
                @can('view-own-bookings')
                    <div class="mt-3" data-slot-actions hidden>
                        <p class="small text-muted mb-2" data-slot-message role="status">Select up to two consecutive slots.</p>
                        <button class="btn btn-primary" type="button" data-slot-continue disabled>Continue to booking</button>
                    </div>
                @endcan
            </div>
    @else
        <p class="mb-0 text-muted">No booking times are available for this date. Choose another date in Available Time Slots.</p>
    @endif
    <div class="d-flex justify-content-end mt-3"><button type="button" class="btn btn-outline-secondary" data-slot-close="booking">Cancel</button></div>
    </div>
</section>
@endcan
@endsection
