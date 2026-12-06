@php($replay = old('modal') === $modalId)
<input type="hidden" name="modal" value="{{ $modalId }}">
<div class="row g-3">
<div class="col-md-6"><label class="form-label" for="{{ $modalId }}-from">Start <span aria-hidden="true">*</span></label><input id="{{ $modalId }}-from" name="from" type="datetime-local" required class="form-control @if($replay && $errors->has('from')) is-invalid @endif" value="{{ $replay ? old('from') : ($period ? $period->starts_at->format('Y-m-d\TH:i') : '') }}">@if($replay) @error('from')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif</div>
<div class="col-md-6"><label class="form-label" for="{{ $modalId }}-to">End <span aria-hidden="true">*</span></label><input id="{{ $modalId }}-to" name="to" type="datetime-local" required class="form-control @if($replay && $errors->has('to')) is-invalid @endif" value="{{ $replay ? old('to') : ($period ? $period->ends_at->format('Y-m-d\TH:i') : '') }}">@if($replay) @error('to')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif</div>
<div class="col-12"><label class="form-label" for="{{ $modalId }}-reason">Reason <span aria-hidden="true">*</span></label>
<textarea id="{{ $modalId }}-reason" name="reason" required minlength="2" maxlength="500" rows="3" class="form-control @if($replay && $errors->has('reason')) is-invalid @endif">{{ $replay ? old('reason') : $period?->reason }}</textarea>
@if($replay) @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif</div>
</div>
