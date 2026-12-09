@extends('layouts.user')
@section('title','Booking approvals')
@section('content')
<div class="card card-body mb-3">
    <form method="GET" action="{{ route('admin.bookings.index') }}" class="row g-2 align-items-end">
        <div class="col-12 col-sm-6 col-md-4">
            <label class="form-label" for="booking-status-filter">Filter by status</label>
            <select class="form-select" id="booking-status-filter" name="status">
                <option value="all" @selected($status === 'all')>All</option>
                <option value="pending" @selected($status === 'pending')>Pending</option>
                <option value="approved" @selected($status === 'approved')>Approved</option>
                <option value="rejected" @selected($status === 'rejected')>Rejected</option>
                <option value="cancelled" @selected($status === 'cancelled')>Cancelled</option>
            </select>
        </div>
        <div class="col-12 col-sm-auto">
            <button type="submit" class="btn btn-outline-primary">Apply filter</button>
        </div>
    </form>
</div>
<div class="app-page-heading"><div><div class="section-label"><i class="bx bx-check-shield"></i> Approval desk</div><h1 class="h3">Booking approvals</h1><p class="text-body-secondary mb-0">Review requests and keep users informed of every decision.</p></div><span class="soft-icon"><i class="bx bx-task"></i></span></div>
<div class="card record-card"><div class="admin-toolbar"><div><h2>Reservation queue</h2><p>Approve or reject pending requests with confidence.</p></div><span class="badge bg-label-primary">{{ $bookings->total() }} records</span></div><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>ID</th><th>Requester</th><th>Facility</th><th>Schedule</th><th>Purpose</th><th>Status</th><th>Decision</th></tr></thead><tbody>@forelse($bookings as $booking)<tr><td>#{{$booking->id}}</td><td class="fw-semibold">{{$booking->user->name}}<small class="d-block text-body-secondary">{{$booking->user->university_id}}</small></td><td>{{$booking->facility->name ?? 'Facility #'.$booking->facility_id}}<small class="d-block text-body-secondary">{{ $booking->assignedUnitLabel() }}</small></td><td>{{$booking->starts_at->format('d M Y H:i')}}<small class="d-block text-body-secondary">to {{$booking->ends_at->format('d M Y H:i')}}</small></td><td>{{ $booking->purpose ? \Illuminate\Support\Str::limit($booking->purpose, 60) : '—' }}</td><td><span class="booking-status status-{{$booking->status}}">{{ucfirst($booking->status)}}</span></td><td>@if($booking->status==='pending')<form method="POST" action="{{route('admin.bookings.update',$booking)}}" class="d-flex gap-1">@csrf @method('PATCH')<button class="btn btn-sm btn-success" name="status" value="approved">Approve</button><button class="btn btn-sm btn-outline-danger" name="status" value="rejected">Reject</button></form>@else<small class="text-body-secondary">Completed</small>@endif</td></tr>@empty<tr><td colspan="7" class="text-center py-4 text-body-secondary">No bookings found.</td></tr>@endforelse</tbody></table></div><div class="p-3">{{$bookings->links()}}</div></div>
@endsection
