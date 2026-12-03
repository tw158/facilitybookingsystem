@extends('layouts.user')
@section('title', 'My bookings')
@section('content')
<div class="mb-4"><h1 class="h3">My bookings</h1><p class="text-body-secondary">Facility reservations linked to your university account.</p></div>
<div class="card card-body p-3 p-sm-4">
    @if($state === 'pending')
        <h2 class="h5 mb-3">Booking service pending</h2><p class="text-body-secondary mb-0">The Booking Management Module has not yet been connected. Your booking history will appear after the service is configured.</p>
    @elseif($state === 'unavailable')
        <h2 class="h5 mb-3">Booking service unavailable</h2><p class="text-body-secondary">We could not retrieve your booking records. Please try again later.</p><a class="btn btn-outline-secondary" href="{{ route('bookings.mine') }}">Try again</a>
    @elseif(count($records) === 0)
        <h2 class="h5 mb-3">No bookings yet</h2><p class="text-body-secondary mb-0">There are no booking records associated with your account.</p>
    @else
        <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th scope="col">Booking ID</th><th scope="col">Facility</th><th scope="col">Start</th><th scope="col">End</th><th scope="col">Status</th></tr></thead>
        <tbody>@foreach($records as $record)<tr><td>{{ $record['bookingId'] }}</td><td>{{ $record['facilityName'] }}</td><td>{{ $record['startTime'] }}</td><td>{{ $record['endTime'] }}</td><td>{{ $record['bookingStatus'] }}</td></tr>@endforeach</tbody></table></div>
    @endif
</div>
@endsection
