@php($replay = old('modal') === $modalId)
@php($selectedSport = $replay ? old('sport_type') : $facility?->sport_type)
@php($shared = in_array($selectedSport, \App\Models\Facility::SHARED_SPORT_TYPES, true))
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
<div class="col-md-6" data-sport-field @if(($replay ? old('type') : $facility?->type) !== 'Sports facility') hidden @endif>
    <label class="form-label" for="{{ $modalId }}-sport-type">Sport Type <span aria-hidden="true">*</span></label>
    <select id="{{ $modalId }}-sport-type" name="sport_type" class="form-select @if($replay && $errors->has('sport_type')) is-invalid @endif"
        @if(($replay ? old('type') : $facility?->type) === 'Sports facility') required @else disabled @endif>
        <option value="">Select sport</option>
        @foreach(\App\Models\Facility::SPORT_TYPES as $sport)<option value="{{ $sport }}" @selected(($replay ? old('sport_type') : $facility?->sport_type)===$sport)>{{ $sport }}</option>@endforeach
    </select>
    @if($replay) @error('sport_type')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif
</div>
<div class="col-md-6"><label class="form-label" for="{{ $modalId }}-booking-mode">Booking Mode</label>
<select id="{{ $modalId }}-booking-mode" name="booking_mode" class="form-select @if($replay && $errors->has('booking_mode')) is-invalid @endif">
<option value="exclusive" @selected(!$shared)>Exclusive Booking</option><option value="shared_capacity" @selected($shared)>Shared Capacity Booking</option></select>
<div class="form-text">Swimming and Gym use Shared Capacity Booking; other facilities use Exclusive Booking.</div>
@if($replay) @error('booking_mode')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif</div>
<div class="col-md-6"><label class="form-label" data-capacity-label for="{{ $modalId }}-capacity">{{ $shared ? 'Maximum People per Time Slot' : 'Capacity per court or room' }} <span aria-hidden="true">*</span></label>
<input id="{{ $modalId }}-capacity" name="capacity" type="number" min="1" max="10000" step="1" required class="form-control @if($replay && $errors->has('capacity')) is-invalid @endif" value="{{ $replay ? old('capacity') : $facility?->capacity }}">
@if($replay) @error('capacity')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif</div>
<div class="col-md-6" data-exclusive-only @if($shared) hidden @endif>
    <label class="form-label" for="{{ $modalId }}-unit-count">Number of courts or rooms</label>
    <input id="{{ $modalId }}-unit-count" name="unit_count" type="number" min="1" max="100" @if($shared) disabled @else required @endif
        class="form-control @if($replay && $errors->has('unit_count')) is-invalid @endif"
        value="{{ $replay ? old('unit_count', $facility?->unit_count ?? 1) : ($facility?->unit_count ?? 1) }}">
    <div class="form-text">Enter how many interchangeable spaces can be booked at the same time.</div>
    @if($replay) @error('unit_count')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif
</div>
<div class="col-12" data-shared-only @unless($shared) hidden @endunless>
    <div class="alert alert-info mb-0">One person per booking. Student only. Guests are not permitted. Set the maximum people allowed in each time slot above.</div>
</div>
<div class="col-md-6"><label class="form-label" for="{{ $modalId }}-is_active">Status <span aria-hidden="true">*</span></label><select name="is_active" id="{{ $modalId }}-is_active" class="form-select" required>
@php($active = $replay ? old('is_active') : ($facility?->is_active ?? true))
<option value="1" @selected((string)$active==='1')>Active</option><option value="0" @selected((string)$active==='0')>Inactive</option></select></div>
<div class="col-12">
    <label class="form-label" for="{{ $modalId }}-photo">{{ $facility?->photo_path ? 'Replace venue photo' : 'Venue photo' }}</label>
    @if($facility?->photo_path)
        <img class="facility-photo-preview d-block mb-2" src="{{ route('admin.facilities.photo',$facility) }}" alt="{{ $facility->name }}" loading="lazy">
    @endif
    <input id="{{ $modalId }}-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp"
        class="form-control @if($replay && $errors->has('photo')) is-invalid @endif" aria-describedby="{{ $modalId }}-photo-help">
    <div id="{{ $modalId }}-photo-help" class="form-text">Optional. JPG, PNG or WebP, up to 2 MB.</div>
    @if($replay) @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif
</div>
<div class="col-12"><label class="form-label" for="{{ $modalId }}-description">Description</label><textarea id="{{ $modalId }}-description" name="description" maxlength="2000" rows="3" class="form-control @if($replay && $errors->has('description')) is-invalid @endif">{{ $replay ? old('description') : $facility?->description }}</textarea>
@if($replay) @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif</div>
<div class="col-12"><input type="hidden" name="operating_days_present" value="1"><label class="form-label">Operating days</label><div class="d-flex flex-wrap gap-3">
@foreach([1=>'Mon',2=>'Tue',3=>'Wed',4=>'Thu',5=>'Fri',6=>'Sat',7=>'Sun'] as $number=>$day)
<label class="form-check-label"><input class="form-check-input me-1" type="checkbox" name="operating_days[]" value="{{ $number }}" @checked(in_array($number, $replay ? old('operating_days', range(1,7)) : ($facility?->operating_days ?? range(1,7))))> {{ $day }}</label>
@endforeach</div>@if($replay) @error('operating_days')<div class="text-danger small">{{ $message }}</div>@enderror @endif</div>
<div class="col-md-4"><label class="form-label" for="{{ $modalId }}-opening">Opens</label><input class="form-control @if($replay && $errors->has('opening_time')) is-invalid @endif" type="time" id="{{ $modalId }}-opening" name="opening_time" value="{{ $replay ? old('opening_time', '09:00') : substr($facility?->opening_time ?? '09:00', 0, 5) }}">@if($replay) @error('opening_time')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif</div>
<div class="col-md-4"><label class="form-label" for="{{ $modalId }}-closing">Closes</label><input class="form-control @if($replay && $errors->has('closing_time')) is-invalid @endif" type="time" id="{{ $modalId }}-closing" name="closing_time" value="{{ $replay ? old('closing_time', '18:00') : substr($facility?->closing_time ?? '18:00', 0, 5) }}">@if($replay) @error('closing_time')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif</div>
<div class="col-md-4"><label class="form-label" for="{{ $modalId }}-slot">Slot duration</label><select class="form-select @if($replay && $errors->has('slot_minutes')) is-invalid @endif" id="{{ $modalId }}-slot" name="slot_minutes"><option value="30" @selected(($replay ? old('slot_minutes') : $facility?->slot_minutes)==30)>30 minutes</option><option value="60" @selected(($replay ? old('slot_minutes',60) : ($facility?->slot_minutes ?? 60))==60)>60 minutes</option></select>@if($replay) @error('slot_minutes')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif</div>
<div class="col-md-6"><label class="form-label" for="{{ $modalId }}-amenities">Equipment and amenities</label><textarea class="form-control" id="{{ $modalId }}-amenities" name="amenities" rows="2" maxlength="2000">{{ $replay ? old('amenities') : $facility?->amenities }}</textarea></div>
<div class="col-md-6"><label class="form-label" for="{{ $modalId }}-rules">Booking rules</label><textarea class="form-control" id="{{ $modalId }}-rules" name="booking_rules" rows="2" maxlength="2000">{{ $replay ? old('booking_rules') : $facility?->booking_rules }}</textarea></div>
</div>
