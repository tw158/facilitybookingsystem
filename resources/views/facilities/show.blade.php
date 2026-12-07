@extends('layouts.user')
@section('title',$facility->name)
@section('content')
<a href="{{ route('facilities.index') }}" class="small">← Browse facilities</a>
<div class="card mt-3 mb-4 @if($facility->photo_path) facility-detail-with-photo @endif">
@if($facility->photo_path)
    <div class="facility-detail-media">
        <img class="facility-detail-photo" src="{{ route('facilities.photo',$facility) }}" alt="{{ $facility->name }}">
    </div>
@endif
<div class="card-body"><div class="d-flex flex-wrap justify-content-between gap-3"><div><span class="section-label">Facility details</span><h1 class="h3 mb-2">{{ $facility->name }}</h1><div class="facility-meta"><span><i class="bx bx-category" aria-hidden="true"></i>{{ $facility->type }}</span><span><i class="bx bx-map" aria-hidden="true"></i>{{ $facility->location }}</span><span><i class="bx bx-group" aria-hidden="true"></i>{{ $facility->capacity }} people</span></div></div><span class="badge align-self-start {{ $facility->is_active ? 'bg-label-success' : 'bg-label-warning' }}">{{ $facility->is_active ? 'Active' : 'Inactive' }}</span></div>
<hr><p class="mb-0" style="white-space:pre-wrap">{{ $facility->description ?: 'No description available.' }}</p></div></div>
<section class="card card-body" aria-labelledby="slot-heading">
    <div class="d-flex gap-3 align-items-start mb-3">
        <span class="soft-icon"><i class="bx bx-calendar-check" aria-hidden="true"></i></span>
        <div>
            <h2 class="h5 mb-1" id="slot-heading">{{ $requiresUnit ? 'Choose a '.strtolower($facility->unitLabel()) : 'Choose a time slot' }}</h2>
            <p class="text-muted mb-0">{{ $requiresUnit ? 'Select a date and a '.strtolower($facility->unitLabel()).' to see its time slots.' : 'Select one slot or two consecutive slots · Malaysia time' }}</p>
        </div>
    </div>
    @if(!$facility->is_active)
        <p class="mb-0 text-muted">This venue is currently inactive.</p>
    @else
        <form method="GET" action="{{ route('facilities.show', $facility) }}" class="row g-2 align-items-end mb-4">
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
                            <a class="btn {{ $unit === $number ? 'btn-primary' : 'btn-outline-primary' }} d-block text-start h-100"
                                href="{{ route('facilities.show', ['facility' => $facility, 'date' => $date, 'unit' => $number]) }}#court-times"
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

        @if($showTimes)
            <h3 class="h6 mb-3" id="court-times">
                @if($requiresUnit){{ $facility->unitLabel() }} {{ $unit }} · @endif
                {{ $slots[0]['start']->format('l, j F Y') }}
            </h3>
            @if($requiresUnit)<p class="small text-muted">Select one slot or two consecutive slots · Malaysia time</p>@endif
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
        @endif
    @endif
</section>
@endsection
