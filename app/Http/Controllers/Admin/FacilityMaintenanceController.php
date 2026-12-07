<?php
// Facility Management module owner: Tow Jia Wei (25WMR09870).
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Facility,FacilityMaintenancePeriod};
use App\Services\FacilityAvailabilityService;
use App\Support\FacilityInput;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class FacilityMaintenanceController extends Controller {
    public function index(Facility $facility) {
        return view('admin.facilities.maintenance',['facility'=>$facility,
            'periods'=>$facility->maintenancePeriods()->orderByDesc('starts_at')->paginate(12)]);
    }
    public function store(Request $r, Facility $facility) { return $this->save($r,$facility); }
    public function update(Request $r, Facility $facility, FacilityMaintenancePeriod $maintenance) {
        abort_unless($maintenance->facility_id === $facility->id,404);
        return $this->save($r,$facility,$maintenance);
    }
    private function save(Request $r, Facility $facility, ?FacilityMaintenancePeriod $maintenance=null) {
        $data = $r->validate(['reason'=>'required|string|min:2|max:500']);
        [$from,$to] = FacilityInput::range($r->all());
        DB::transaction(function () use ($facility,$maintenance,$data,$from,$to) {
            Facility::whereKey($facility->id)->lockForUpdate()->firstOrFail();
            if (app(FacilityAvailabilityService::class)->blockingBookings($facility->id,$from,$to)->lockForUpdate()->exists())
                throw ValidationException::withMessages(['from'=>'Maintenance overlaps an existing pending or approved reservation.']);
            $conflict = $facility->maintenancePeriods()->where('starts_at','<',$to)->where('ends_at','>',$from);
            if ($maintenance) $conflict->where('id','!=',$maintenance->id);
            if ($conflict->exists()) throw ValidationException::withMessages(['from'=>'Maintenance overlaps another maintenance period.']);
            $values = $data + ['facility_id'=>$facility->id,'starts_at'=>$from,'ends_at'=>$to];
            if ($maintenance) $maintenance->update($values);
            else FacilityMaintenancePeriod::create($values);
        },3);
        return back()->with('success','Maintenance period saved.');
    }
    public function destroy(Facility $facility, FacilityMaintenancePeriod $maintenance) {
        abort_unless($maintenance->facility_id === $facility->id,404);
        DB::transaction(function () use ($facility,$maintenance) {
            Facility::whereKey($facility->id)->lockForUpdate()->firstOrFail();
            $maintenance->delete();
        },3);
        return back()->with('success','Maintenance period removed.');
    }
}
