<?php
// Facility Management module owner: Tow Jia Wei (25WMR09870).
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
        abort_unless($facility->is_active || request()->routeIs('admin.facilities.photo'), 404);
        $disk = Storage::disk('local');
        abort_unless($facility->photo_path && $disk->exists($facility->photo_path), 404);

        return $disk->response($facility->photo_path, headers: [
            'Cache-Control' => 'private, no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function show(Request $r, Facility $facility, FacilityAvailabilityService $service) {
        $adminView = $r->routeIs('admin.facilities.show');
        abort_unless($adminView || $facility->is_active, 404);
        $detailRoute = $adminView ? 'admin.facilities.show' : 'facilities.show';
        $returnRoute = $adminView ? 'admin.facilities.index' : 'facilities.index';
        $photoRoute = $adminView ? 'admin.facilities.photo' : 'facilities.photo';
        $today = CarbonImmutable::today(FacilityInput::VENUE_TIMEZONE);
        $latest = $today->addDays(90);
        $filters = $r->validate([
            'unit' => ['nullable', 'integer', 'min:1', 'max:'.$facility->unit_count],
            'date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.$today->toDateString(), 'before_or_equal:'.$latest->toDateString()],
        ]);
        $date = $filters['date'] ?? $today->toDateString();
        $requiresUnit = $facility->requiresUnitSelection();
        $unit = $requiresUnit ? (int) ($filters['unit'] ?? 0) : 1;
        $day = CarbonImmutable::parse($date, FacilityInput::VENUE_TIMEZONE);
        $slots = $facility->is_active ? $service->slotsForDay($facility, $day) : [];

        $availableTimesByUnit = array_fill(1, $facility->unit_count, 0);
        foreach ($slots as &$slot) {
            foreach ($slot['free_units'] as $freeUnit) {
                $availableTimesByUnit[$freeUnit]++;
            }
            if ($slot['status'] === 'Available' && !in_array($unit, $slot['free_units'], true)) {
                $slot['status'] = $slot['unit_states'][$unit] ?? 'Unavailable';
            }
        }
        unset($slot);
        $showTimes = !$requiresUnit || ($unit && $availableTimesByUnit[$unit] > 0);
        $activeClosures = $facility->closures()->whereNull('reopened_at')->where('starts_at','<=',now())
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at','>',now()))
            ->orderBy('unit_number')->get();

        return view('facilities.show', compact('facility', 'date', 'today', 'latest', 'slots',
            'availableTimesByUnit', 'requiresUnit', 'unit', 'showTimes', 'activeClosures',
            'adminView', 'detailRoute', 'returnRoute', 'photoRoute'));
    }
}
