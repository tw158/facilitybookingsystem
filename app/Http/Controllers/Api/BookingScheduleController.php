<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Services\FacilityAvailabilityService;
use App\Support\{FacilityInput,InterfaceResponse};
use Illuminate\Http\Request;
class BookingScheduleController extends Controller {
    public function index(Request $r, FacilityAvailabilityService $service) {
        $data = $r->validate(['facilityId'=>'required|integer|min:1']);
        $facility = Facility::findOrFail($data['facilityId']);
        [$from,$to] = FacilityInput::range($r->query(),false);
        // Reads bookings only; never calls Facility Availability API.
        $limit = $facility->isSharedCapacity() ? 5000 : 2000;
        $records = $service->blockingBookings($data['facilityId'],$from,$to)->orderBy('starts_at')->limit($limit + 1)->get();
        if ($records->count() > $limit) return InterfaceResponse::make($r,'F',422,'Select a smaller date range.');
        return InterfaceResponse::make($r,'S',200,'Reservation schedule retrieved.',$records->map(fn($b)=>[
            'facilityId'=>$b->facility_id,'unitNumber'=>$b->unit_number,'startTime'=>$b->starts_at->toIso8601String(),
            'endTime'=>$b->ends_at->toIso8601String(),'bookingStatus'=>$b->status])->all());
    }
}
