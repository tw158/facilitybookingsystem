@extends('layouts.user')
@section('title','Browse facilities')
@section('content')
<div class="app-page-heading"><div><span class="section-label">Facility catalogue</span><h1 class="h3">Browse facilities</h1><p class="text-muted mb-0">Find a room or court and choose an available time.</p></div></div>
<div class="card card-body mb-4">@include('facilities.filters')</div>
<div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h6 mb-0">{{ $facilities->total() }} available {{ \Illuminate\Support\Str::plural('facility',$facilities->total()) }}</h2></div>
<div class="row g-4 mb-4">@forelse($facilities as $facility)
<div class="col-md-6 col-xl-4"><article class="card h-100 facility-card overflow-hidden">
@if($facility->photo_path)
    <img class="facility-card-photo" src="{{ route('facilities.photo',$facility) }}" alt="{{ $facility->name }}" loading="lazy">
@else
    <div class="facility-card-placeholder" aria-hidden="true"><i class="bx bx-building"></i></div>
@endif
<div class="card-body d-flex flex-column"><h2 class="h5">{{ $facility->name }}</h2>
<div class="facility-meta mb-3"><span><i class="bx bx-category" aria-hidden="true"></i>{{ $facility->type }}@if($facility->sport_type) · {{ $facility->sport_type }}@endif</span><span><i class="bx bx-map" aria-hidden="true"></i>{{ $facility->location }}</span><span><i class="bx bx-group" aria-hidden="true"></i>{{ $facility->capacity }} people</span></div>
@if($facility->description)<p class="text-muted">{{ \Illuminate\Support\Str::limit($facility->description,120) }}</p>@endif<a class="btn btn-outline-primary mt-auto" href="{{ route('facilities.show',$facility) }}">Details and availability <i class="bx bx-right-arrow-alt ms-1" aria-hidden="true"></i></a></div></article></div>
@empty<div class="col-12"><div class="card card-body text-center py-5"><i class="bx bx-search-alt fs-1 text-muted" aria-hidden="true"></i><h2 class="h5 mt-2">No facilities found</h2><p class="text-muted">Try another name, type, location, or capacity.</p><a class="btn btn-outline-primary align-self-center" href="{{ route('facilities.index') }}">Clear filters</a></div></div>@endforelse</div>
{{ $facilities->links() }}
@endsection
