<?php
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
        $result = $service->check($facility,$from,$to);
        return InterfaceResponse::make($r,isset($result['service_error'])?'E':'S',isset($result['service_error'])?503:200,
            $result['reason'],['facilityId'=>$facility->id,'from'=>$from->toIso8601String(),'to'=>$to->toIso8601String(),
                'available'=>$result['available'],'reason'=>$result['reason']]);
    }
    private function record(Facility $f): array {
        return ['facilityId'=>$f->id,'name'=>$f->name,'type'=>$f->type,'location'=>$f->location,
            'capacity'=>$f->capacity,'unitCount'=>$f->unit_count,'unitLabel'=>$f->unitLabel(),'description'=>$f->description,'active'=>$f->is_active];
    }
}
