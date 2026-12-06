<?php
namespace App\Http\Controllers;
use App\Models\Facility;
use App\Services\FacilityAvailabilityService;
use App\Support\FacilityInput;
use Illuminate\Http\Request;
class FacilityBrowseController extends Controller {
    public function index(Request $r) {
        $filters = FacilityInput::filters($r->query());
        return view('facilities.index',['facilities'=>Facility::where('is_active',true)->filtered($filters)
            ->orderBy('name')->paginate(12)->withQueryString()]);
    }
    public function show(Request $r, Facility $facility, FacilityAvailabilityService $service) {
        $availability = null;
        if ($r->hasAny(['from','to'])) {
            [$from,$to] = FacilityInput::range($r->query());
            $availability = $service->check($facility,$from,$to);
        }
        return view('facilities.show',compact('facility','availability'));
    }
}
