<?php
namespace App\Http\Controllers;
use App\Models\Facility;
use App\Services\FacilityAvailabilityService;
use App\Support\FacilityInput;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
class FacilityBrowseController extends Controller {
    public function index(Request $r) {
        $filters = FacilityInput::filters($r->query());
        return view('facilities.index',['facilities'=>Facility::where('is_active',true)->filtered($filters)
            ->orderBy('name')->paginate(12)->withQueryString()]);
    }
    public function photo(Facility $facility) {
        $disk = Storage::disk('local');
        abort_unless($facility->photo_path && $disk->exists($facility->photo_path), 404);

        return $disk->response($facility->photo_path, headers: [
            'Cache-Control' => 'private, no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function show(Request $r, Facility $facility, FacilityAvailabilityService $service) {
        $today = CarbonImmutable::today(FacilityInput::VENUE_TIMEZONE);
        $latest = $today->addDays(90);
        $date = $r->validate([
            'date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.$today->toDateString(), 'before_or_equal:'.$latest->toDateString()],
        ])['date'] ?? $today->toDateString();
        $day = CarbonImmutable::parse($date, FacilityInput::VENUE_TIMEZONE);
        $slots = $facility->is_active ? $service->slotsForDay($facility, $day) : [];

        $weekStart = $day->lt($today->addDays(7))
            ? $today
            : $day->startOfWeek()->max($today)->min($latest->subDays(6));
        $weekDates = array_map(fn (int $offset) => $weekStart->addDays($offset), range(0, 6));

        return view('facilities.show', compact('facility', 'date', 'today', 'latest', 'slots', 'weekDates'));
    }
}
