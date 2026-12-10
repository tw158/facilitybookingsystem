<?php
// Facility Management module owner: Tow Jia Wei (25WMR09870).
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\FacilityClosure;
use App\Support\FacilityInput;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FacilityClosureController extends Controller {
    public function store(Request $request, Facility $facility) {
        $data = $request->validate([
            'unit_number'=>'nullable|integer|min:1',
            'starts_at'=>'required|date',
            'ends_at'=>'nullable|date|after:starts_at',
            'reason'=>'required|string|min:10|max:500',
            'confirm_close'=>'required|accepted',
        ]);
        $reason = trim($data['reason']);
        if (mb_strlen($reason) < 10) throw ValidationException::withMessages(['reason'=>'Give a reason of at least 10 characters.']);
        $from = CarbonImmutable::parse($data['starts_at'], FacilityInput::VENUE_TIMEZONE)->setTimezone(config('app.timezone'));
        $to = isset($data['ends_at'])
            ? CarbonImmutable::parse($data['ends_at'], FacilityInput::VENUE_TIMEZONE)->setTimezone(config('app.timezone'))
            : null;
        if ($from <= now()) throw ValidationException::withMessages(['starts_at'=>'Choose a future closure start.']);
        DB::transaction(function () use ($facility,$data,$request,$reason,$from,$to) {
            $locked = Facility::whereKey($facility->id)->lockForUpdate()->firstOrFail();
            $unit = isset($data['unit_number']) ? (int) $data['unit_number'] : null;
            if ($locked->isSharedCapacity() && $unit !== null) throw ValidationException::withMessages([
                'unit_number'=>'Close the whole shared-capacity facility, not an internal unit.',
            ]);
            if ($unit !== null && $unit > $locked->unit_count) throw ValidationException::withMessages(['unit_number'=>'Choose an existing room or court.']);
            $conflicts = $locked->bookings()->whereIn('status',['pending','approved'])
                ->where('ends_at','>',$from);
            if ($to) $conflicts->where('starts_at','<',$to);
            if ($unit !== null) $conflicts->where(fn ($q) => $q->where('unit_number',$unit)->orWhereNull('unit_number'));
            if ($conflicts->lockForUpdate()->exists()) throw ValidationException::withMessages(['starts_at'=>'An existing pending or approved booking conflicts with this closure.']);
            $overlaps = $locked->closures()->whereNull('reopened_at')
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at','>',$from));
            if ($to) $overlaps->where('starts_at','<',$to);
            if ($unit !== null) $overlaps->where(fn ($q) => $q->whereNull('unit_number')->orWhere('unit_number',$unit));
            if ($overlaps->exists()) throw ValidationException::withMessages(['starts_at'=>'A closure already covers this period.']);
            $locked->closures()->create(['unit_number'=>$unit,'starts_at'=>$from,
                'ends_at'=>$to,'reason'=>$reason,'closed_by'=>$request->user()->id]);
        },3);
        return back()->with('success','Closure scheduled.');
    }
    public function reopen(Request $request, Facility $facility, FacilityClosure $closure) {
        $request->validate(['confirm_reopen'=>'required|accepted']);
        DB::transaction(function () use ($facility,$closure,$request) {
            Facility::whereKey($facility->id)->lockForUpdate()->firstOrFail();
            $locked = FacilityClosure::where('facility_id',$facility->id)->whereKey($closure->id)->lockForUpdate()->firstOrFail();
            if ($locked->reopened_at) throw ValidationException::withMessages(['closure'=>'This closure was already reopened.']);
            $locked->update(['reopened_at'=>now(),'reopened_by'=>$request->user()->id]);
        },3);
        return back()->with('success','Facility or unit reopened.');
    }
}
