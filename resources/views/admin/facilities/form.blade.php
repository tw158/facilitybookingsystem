@php($replay = old('modal') === $modalId)
<input type="hidden" name="modal" value="{{ $modalId }}">
<div class="row g-3">
@foreach(['name'=>'Facility name','location'=>'Location'] as $field=>$label)
<div class="col-md-6"><label class="form-label" for="{{ $modalId }}-{{ $field }}">{{ $label }} <span aria-hidden="true">*</span></label>
<input id="{{ $modalId }}-{{ $field }}" name="{{ $field }}" class="form-control @if($replay && $errors->has($field)) is-invalid @endif" required minlength="2" maxlength="120" value="{{ $replay ? old($field) : $facility?->$field }}">
@if($replay) @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror @endif</div>
@endforeach
<div class="col-md-6"><label class="form-label" for="{{ $modalId }}-type">Type <span aria-hidden="true">*</span></label>
<select id="{{ $modalId }}-type" name="type" class="form-select @if($replay && $errors->has('type')) is-invalid @endif" required>
<option value="">Select type</option>@foreach(\App\Models\Facility::TYPES as $type)<option value="{{ $type }}" @selected(($replay ? old('type') : $facility?->type)===$type)>{{ $type }}</option>@endforeach</select>
@if($replay) @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif</div>
<div class="col-md-6"><label class="form-label" for="{{ $modalId }}-capacity">Capacity <span aria-hidden="true">*</span></label>
<input id="{{ $modalId }}-capacity" name="capacity" type="number" min="1" max="10000" step="1" required class="form-control @if($replay && $errors->has('capacity')) is-invalid @endif" value="{{ $replay ? old('capacity') : $facility?->capacity }}">
@if($replay) @error('capacity')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif</div>
<div class="col-md-6">
    <label class="form-label" for="{{ $modalId }}-unit-count">Number of courts or rooms</label>
    <input id="{{ $modalId }}-unit-count" name="unit_count" type="number" min="1" max="100" required
        class="form-control @if($replay && $errors->has('unit_count')) is-invalid @endif"
        value="{{ $replay ? old('unit_count', $facility?->unit_count ?? 1) : ($facility?->unit_count ?? 1) }}">
    <div class="form-text">Enter how many interchangeable spaces can be booked at the same time.</div>
    @if($replay) @error('unit_count')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif
</div>
<div class="col-md-6"><label class="form-label" for="{{ $modalId }}-is_active">Status <span aria-hidden="true">*</span></label><select name="is_active" id="{{ $modalId }}-is_active" class="form-select" required>
@php($active = $replay ? old('is_active') : ($facility?->is_active ?? true))
<option value="1" @selected((string)$active==='1')>Active</option><option value="0" @selected((string)$active==='0')>Inactive</option></select></div>
<div class="col-12">
    <label class="form-label" for="{{ $modalId }}-photo">{{ $facility?->photo_path ? 'Replace venue photo' : 'Venue photo' }}</label>
    @if($facility?->photo_path)
        <img class="facility-photo-preview d-block mb-2" src="{{ route('facilities.photo',$facility) }}" alt="{{ $facility->name }}" loading="lazy">
    @endif
    <input id="{{ $modalId }}-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp"
        class="form-control @if($replay && $errors->has('photo')) is-invalid @endif" aria-describedby="{{ $modalId }}-photo-help">
    <div id="{{ $modalId }}-photo-help" class="form-text">Optional. JPG, PNG or WebP, up to 2 MB.</div>
    @if($replay) @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif
</div>
<div class="col-12"><label class="form-label" for="{{ $modalId }}-description">Description</label><textarea id="{{ $modalId }}-description" name="description" maxlength="2000" rows="3" class="form-control @if($replay && $errors->has('description')) is-invalid @endif">{{ $replay ? old('description') : $facility?->description }}</textarea>
@if($replay) @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif</div>
</div>
