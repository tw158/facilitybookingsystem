@extends('layouts.user')
@section('title','Facility maintenance')
@section('content')
<div class="app-page-heading"><div><a href="{{ route('admin.facilities.index') }}" class="small">← Facilities</a><h1 class="h3 mt-2">Maintenance for {{ $facility->name }}</h1><p class="text-muted mb-0">Times use {{ config('app.timezone') }}. Existing bookings remain protected.</p></div>
<button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#maintenance-add"><i class="bx bx-plus me-1" aria-hidden="true"></i>Schedule maintenance</button></div>
<div class="card"><div class="admin-toolbar"><div><h2>Scheduled periods</h2><p>Review, edit, or remove maintenance windows.</p></div><span class="badge bg-label-primary">{{ $periods->total() }} periods</span></div>
<div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Start</th><th>End</th><th>Reason</th><th>Actions</th></tr></thead><tbody>
@forelse($periods as $period)
<tr><td>{{ $period->starts_at->format('d M Y, H:i') }}</td><td>{{ $period->ends_at->format('d M Y, H:i') }}</td><td>{{ $period->reason }}</td><td><div class="d-flex gap-1">
<button type="button" class="btn btn-sm btn-icon btn-outline-primary" title="Edit maintenance" aria-label="Edit maintenance" data-bs-toggle="modal" data-bs-target="#maintenance-edit-{{ $period->id }}"><i class="bx bx-edit" aria-hidden="true"></i></button>
<button type="button" class="btn btn-sm btn-icon btn-outline-danger" title="Remove maintenance" aria-label="Remove maintenance" data-bs-toggle="modal" data-bs-target="#maintenance-remove-{{ $period->id }}"><i class="bx bx-trash" aria-hidden="true"></i></button></div></td></tr>
@empty<tr><td colspan="4"><div class="text-center py-5"><i class="bx bx-calendar-x fs-1 text-muted" aria-hidden="true"></i><h2 class="h6 mt-2">No maintenance scheduled</h2><p class="text-muted mb-0">Schedule a period when this facility needs work.</p></div></td></tr>@endforelse
</tbody></table></div><div class="card-body">{{ $periods->links() }}</div></div>
<div class="modal fade" id="maintenance-add" tabindex="-1" aria-labelledby="maintenance-add-title" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form method="POST" action="{{ route('admin.facilities.maintenance.store',$facility) }}" data-submit-once>@csrf
<div class="modal-header"><div><h2 class="modal-title h5" id="maintenance-add-title">Schedule maintenance</h2><p class="text-muted small mb-0">Bookings cannot overlap this period.</p></div><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div>
<div class="modal-body">@include('admin.facilities.maintenance-form',['period'=>null,'modalId'=>'maintenance-add'])</div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Schedule</button></div></form></div></div></div>
@foreach($periods as $period)
<div class="modal fade" id="maintenance-edit-{{ $period->id }}" tabindex="-1" aria-labelledby="maintenance-edit-title-{{ $period->id }}" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form method="POST" action="{{ route('admin.facilities.maintenance.update',[$facility,$period]) }}" data-submit-once>@csrf @method('PATCH')
<div class="modal-header"><div><h2 class="modal-title h5" id="maintenance-edit-title-{{ $period->id }}">Edit maintenance period</h2><p class="text-muted small mb-0">Update the time and reason.</p></div><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div>
<div class="modal-body">@include('admin.facilities.maintenance-form',['modalId'=>'maintenance-edit-'.$period->id])</div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Save changes</button></div></form></div></div></div>
<div class="modal fade" id="maintenance-remove-{{ $period->id }}" tabindex="-1" aria-labelledby="maintenance-remove-title-{{ $period->id }}" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form method="POST" action="{{ route('admin.facilities.maintenance.destroy',[$facility,$period]) }}" data-submit-once>@csrf @method('DELETE')
<div class="modal-header"><h2 class="modal-title h5" id="maintenance-remove-title-{{ $period->id }}">Remove maintenance?</h2><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body">Removing this period may make its time available for new bookings.</div>
<div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-danger">Remove period</button></div></form></div></div></div>
@endforeach
@endsection
