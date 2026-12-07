@extends('layouts.user')
@section('title','Facilities')
@section('content')
<div class="app-page-heading"><div><span class="section-label">Facility management</span><h1 class="h3">Campus facilities</h1><p class="text-muted mb-0">Manage spaces, availability, and maintenance.</p></div>
<button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#facility-add"><i class="bx bx-plus me-1" aria-hidden="true"></i>Add facility</button></div>
<div class="row g-3 mb-4">
@foreach(['total'=>['All facilities','building'],'active'=>['Active','check-circle'],'inactive'=>['Inactive','pause-circle'],'archived'=>['Archived','archive']] as $key=>$meta)
<div class="col-6 col-xl-3"><div class="card card-body h-100 facility-stat"><div class="d-flex justify-content-between align-items-start"><div><div class="text-muted small">{{ $meta[0] }}</div><div class="h3 mb-0 mt-2">{{ $counts[$key] }}</div></div><span class="soft-icon"><i class="bx bx-{{ $meta[1] }}" aria-hidden="true"></i></span></div></div></div>
@endforeach</div>
<div class="card"><div class="admin-toolbar"><div><h2>Facility directory</h2><p>Search and manage current or archived spaces.</p></div><span class="badge bg-label-primary">{{ $facilities->total() }} results</span></div>
<div class="card-body pb-0">@include('facilities.filters',['admin'=>true])</div>
<div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Facility</th><th>Type</th><th>Capacity</th><th>Location</th><th>Status</th><th>Actions</th></tr></thead><tbody>
@forelse($facilities as $facility)
<tr><td><strong>{{ $facility->name }}</strong><div class="small text-muted">#{{ $facility->id }}</div></td><td>{{ $facility->type }}</td><td>{{ $facility->capacity }}</td><td>{{ $facility->location }}</td>
<td><span class="badge {{ $facility->trashed() ? 'bg-label-secondary' : ($facility->is_active ? 'bg-label-success' : 'bg-label-warning') }}">{{ $facility->trashed() ? 'Archived' : ($facility->is_active ? 'Active' : 'Inactive') }}</span></td>
<td><div class="d-flex gap-1">
@if(!$facility->trashed())
<button class="btn btn-sm btn-icon btn-outline-primary" type="button" title="Edit {{ $facility->name }}" aria-label="Edit {{ $facility->name }}" data-bs-toggle="modal" data-bs-target="#facility-edit-{{ $facility->id }}"><i class="bx bx-edit" aria-hidden="true"></i></button>
<a class="btn btn-sm btn-icon btn-outline-primary" href="{{ route('admin.facilities.maintenance.index',$facility) }}" title="Maintenance for {{ $facility->name }}" aria-label="Maintenance for {{ $facility->name }}"><i class="bx bx-wrench" aria-hidden="true"></i></a>
<a class="btn btn-sm btn-icon btn-outline-secondary" href="{{ route('facilities.show',$facility) }}" title="View {{ $facility->name }}" aria-label="View {{ $facility->name }}"><i class="bx bx-show" aria-hidden="true"></i></a>
<button class="btn btn-sm btn-icon btn-outline-danger" type="button" title="Archive {{ $facility->name }}" aria-label="Archive {{ $facility->name }}" data-bs-toggle="modal" data-bs-target="#facility-archive-{{ $facility->id }}"><i class="bx bx-archive" aria-hidden="true"></i></button>
@else<button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#facility-audit-{{ $facility->id }}" aria-label="View archive record for {{ $facility->name }}"><i class="bx bx-history me-1" aria-hidden="true"></i>Archive record</button>@endif
</div></td></tr>
@empty<tr><td colspan="6"><div class="text-center py-5"><i class="bx bx-search-alt fs-1 text-muted" aria-hidden="true"></i><h2 class="h6 mt-2">No facilities found</h2><p class="text-muted mb-0">Try clearing the filters or add a facility.</p></div></td></tr>@endforelse
</tbody></table></div><div class="card-body">{{ $facilities->links() }}</div></div>
<div class="modal fade" id="facility-add" tabindex="-1" aria-labelledby="facility-add-title" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content"><form method="POST" enctype="multipart/form-data" action="{{ route('admin.facilities.store') }}" data-submit-once>@csrf
<div class="modal-header"><div><h2 class="modal-title h5" id="facility-add-title">Add facility</h2><p class="text-muted small mb-0">Add a campus space for booking.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
<div class="modal-body">@include('admin.facilities.form',['facility'=>null,'modalId'=>'facility-add'])</div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Add facility</button></div></form></div></div></div>
@foreach($facilities as $facility)
@if(!$facility->trashed())
<div class="modal fade" id="facility-edit-{{ $facility->id }}" tabindex="-1" aria-labelledby="facility-edit-title-{{ $facility->id }}" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content"><form method="POST" enctype="multipart/form-data" action="{{ route('admin.facilities.update',$facility) }}" data-submit-once>@csrf @method('PATCH')
<div class="modal-header"><div><h2 class="modal-title h5" id="facility-edit-title-{{ $facility->id }}">Edit {{ $facility->name }}</h2><p class="text-muted small mb-0">Update the facility information and booking status.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
<div class="modal-body">@include('admin.facilities.form',['modalId'=>'facility-edit-'.$facility->id])</div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save changes</button></div></form></div></div></div>
<div class="modal fade" id="facility-archive-{{ $facility->id }}" tabindex="-1" aria-labelledby="facility-archive-title-{{ $facility->id }}" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form method="POST" action="{{ route('admin.facilities.destroy',$facility) }}" data-submit-once>@csrf @method('DELETE')<input type="hidden" name="modal" value="facility-archive-{{ $facility->id }}">
<div class="modal-header"><h2 class="modal-title h5" id="facility-archive-title-{{ $facility->id }}">Archive {{ $facility->name }}?</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
<div class="modal-body"><p>Archiving stops new bookings and keeps historical records. Current or future pending and approved bookings must be resolved first.</p>
<label class="form-label" for="facility-archive-reason-{{ $facility->id }}">Reason <span aria-hidden="true">*</span></label><textarea id="facility-archive-reason-{{ $facility->id }}" name="archive_reason" class="form-control @if(old('modal')==='facility-archive-'.$facility->id && $errors->has('archive_reason')) is-invalid @endif" required minlength="10" maxlength="500" rows="3">{{ old('modal')==='facility-archive-'.$facility->id ? old('archive_reason') : '' }}</textarea>
@if(old('modal')==='facility-archive-'.$facility->id) @error('archive_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror @error('facility')<div class="alert alert-danger mt-3" role="alert">{{ $message }}</div>@enderror @endif
<div class="form-check mt-3"><input class="form-check-input @if(old('modal')==='facility-archive-'.$facility->id && $errors->has('confirm_archive')) is-invalid @endif" type="checkbox" name="confirm_archive" value="1" required id="facility-archive-confirm-{{ $facility->id }}"><label class="form-check-label" for="facility-archive-confirm-{{ $facility->id }}">I confirm that I want to archive this facility.</label>
@if(old('modal')==='facility-archive-'.$facility->id) @error('confirm_archive')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif</div></div>
<div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-danger">Archive facility</button></div></form></div></div></div>
@endif
@if($facility->trashed())
<div class="modal fade" id="facility-audit-{{ $facility->id }}" tabindex="-1" aria-labelledby="facility-audit-title-{{ $facility->id }}" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
<div class="modal-header"><div><h2 class="modal-title h5" id="facility-audit-title-{{ $facility->id }}">Archive record</h2><p class="text-muted small mb-0">{{ $facility->name }} · #{{ $facility->id }}</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
<div class="modal-body"><dl class="row mb-0"><dt class="col-sm-4">Reason</dt><dd class="col-sm-8" style="white-space:pre-wrap">{{ $facility->archive_reason ?: 'No reason recorded for this older archive.' }}</dd>
<dt class="col-sm-4">Archived by</dt><dd class="col-sm-8">{{ $facility->archivedBy?->name ?? 'Unknown administrator' }} @if($facility->archived_by)(ID {{ $facility->archived_by }})@endif</dd>
<dt class="col-sm-4">Archived at</dt><dd class="col-sm-8">{{ $facility->deleted_at?->format('d M Y, H:i:s') ?? 'Unknown' }} {{ config('app.timezone') }}</dd></dl></div>
<div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button></div></div></div></div>
@endif
@endforeach
@endsection
