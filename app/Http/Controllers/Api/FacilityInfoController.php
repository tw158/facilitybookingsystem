<?php
// Facility Management module owner: Tow Jia Wei (25WMR09870).
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Services\FacilityAvailabilityService;
use App\Support\{FacilityInput,InterfaceResponse};
use Illuminate\Http\Request;
class FacilityInfoController extends Controller {
    public function index(Request $r) {
        $filters = FacilityInput::filters($r->query());
        $page = Facility::where('is_active',true)->filtered($filters)->orderBy('name')->paginate(12);
        return InterfaceResponse::make($r,'S',200,'Facilities retrieved.',[
            'records'=>$page->map(fn($f)=>$this->record($f))->all(),
            'page'=>$page->currentPage(),'lastPage'=>$page->lastPage(),'total'=>$page->total()]);
    }
    public function show(Request $r, Facility $facility) {
        return InterfaceResponse::make($r,'S',200,'Facility retrieved.',$this->record($facility));
    }
    public function availability(Request $r, Facility $facility, FacilityAvailabilityService $service) {
        [$from,$to] = FacilityInput::range($r->query());
        $unit = $r->validate(['unitNumber'=>'nullable|integer|min:1|max:'.$facility->unit_count])['unitNumber'] ?? null;
        $result = $service->check($facility,$from,$to,$unit ? (int)$unit : null);
        return InterfaceResponse::make($r,isset($result['service_error'])?'E':'S',isset($result['service_error'])?503:200,
            $result['reason'],['facilityId'=>$facility->id,'from'=>$from->toIso8601String(),'to'=>$to->toIso8601String(),
                'unitNumber'=>$unit ? (int)$unit : null,'available'=>$result['available'],'reason'=>$result['reason'],
                'bookingMode'=>$facility->booking_mode,
                'maxCapacity'=>$facility->isSharedCapacity() ? $facility->capacity : null,
                'reservedCapacity'=>$result['reserved_capacity'] ?? null,
                'remainingCapacity'=>$result['remaining_capacity'] ?? null,
                'slots'=>$result['capacity_slots'] ?? null]);
    }
    private function record(Facility $f): array {
        return ['facilityId'=>$f->id,'name'=>$f->name,'type'=>$f->type,'sportType'=>$f->sport_type,'location'=>$f->location,
            'capacity'=>$f->capacity,'maxCapacity'=>$f->capacity,'maxPeoplePerBooking'=>$f->isSharedCapacity() ? 1 : $f->capacity,
            'bookingMode'=>$f->booking_mode,'unitCount'=>$f->unit_count,'unitLabel'=>$f->unitLabel(),
            'requiresUnitSelection'=>$f->requiresUnitSelection(),'description'=>$f->description,'active'=>$f->is_active,
            'operatingDays'=>$f->operating_days ?? range(1,7),'openingTime'=>$f->opening_time ?? '09:00:00',
            'closingTime'=>$f->closing_time ?? '18:00:00','slotMinutes'=>$f->slot_minutes ?? 60,
            'amenities'=>$f->amenities,'bookingRules'=>$f->booking_rules];
    }
}
