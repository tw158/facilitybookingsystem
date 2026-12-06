<form method="GET" class="row g-3 mb-4">
    <div class="col-md-3"><label class="form-label" for="search">Facility name</label><input id="search" name="search" class="form-control" value="{{ request('search') }}"></div>
    <div class="col-md-2"><label class="form-label" for="type">Type</label><select id="type" name="type" class="form-select"><option value="">All types</option>@foreach(\App\Models\Facility::TYPES as $type)<option @selected(request('type')===$type)>{{ $type }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label" for="location">Location</label><input id="location" name="location" class="form-control" value="{{ request('location') }}"></div>
    <div class="col-md-2"><label class="form-label" for="min_capacity">Minimum capacity</label><input id="min_capacity" name="min_capacity" type="number" min="1" max="10000" class="form-control" value="{{ request('min_capacity') }}"></div>
    @if($admin ?? false)<div class="col-md-2"><label class="form-label" for="status">Status</label><select id="status" name="status" class="form-select">@foreach([''=>'All current','active'=>'Active','inactive'=>'Inactive','archived'=>'Archived'] as $value=>$label)<option value="{{ $value }}" @selected(request('status')===$value)>{{ $label }}</option>@endforeach</select></div>@endif
    <div class="col-md-3 d-flex align-items-end gap-2"><button class="btn btn-primary">Search</button><a href="{{ url()->current() }}" class="btn btn-outline-secondary">Clear</a></div>
</form>
