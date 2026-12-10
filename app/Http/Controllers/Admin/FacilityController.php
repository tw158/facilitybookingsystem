<?php
// Facility Management module owner: Tow Jia Wei (25WMR09870).
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\Booking;
use App\Services\SharedCapacity;
use App\Support\FacilityInput;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
class FacilityController extends Controller {
    public function index(Request $r) {
        $filters = FacilityInput::filters($r->query());
        $status = $r->validate(['status'=>'nullable|in:active,inactive,archived'])['status'] ?? '';
        $query = ($status === 'archived' ? Facility::onlyTrashed()->with('archivedBy') : Facility::query())->with('closures');
        if (in_array($status,['active','inactive'])) $query->where('is_active',$status==='active');
        return view('admin.facilities.index',['facilities'=>$query->filtered($filters)->orderBy('name')->paginate(12)->withQueryString(),
            'counts'=>['total'=>Facility::withTrashed()->count(),'active'=>Facility::where('is_active',true)->count(),
                'inactive'=>Facility::where('is_active',false)->count(),'archived'=>Facility::onlyTrashed()->count()]]);
    }
    public function store(Request $r) {
        $data = $this->input($r);
        unset($data['photo']);
        $photo = $this->storePhoto($r->file('photo'));

        try {
            Facility::create($data + ['photo_path' => $photo]);
        } catch (\Throwable $error) {
            if ($photo) {
                Storage::disk('local')->delete($photo);
            }
            throw $error;
        }
        return back()->with('success','Facility added.');
    }
    public function edit(Facility $facility) { return view('admin.facilities.edit',compact('facility')); }
    public function update(Request $r, Facility $facility) {
        $data = $this->input($r,$facility->id);
        unset($data['photo']);
        $photo = $this->storePhoto($r->file('photo'));

        try {
            $previousPhoto = DB::transaction(function () use ($facility, $data, $photo) {
                $locked = Facility::whereKey($facility->id)->lockForUpdate()->firstOrFail();
                $future = $locked->bookings()->whereIn('status',['pending','approved'])
                    ->where('ends_at','>',now())->lockForUpdate()->get();
                if ($future->isNotEmpty() && ($data['booking_mode'] !== $locked->booking_mode
                    || $data['type'] !== $locked->type || $data['sport_type'] !== $locked->sport_type
                    || $data['unit_count'] !== $locked->unit_count)) {
                    throw ValidationException::withMessages(['booking_mode'=>
                        'Future pending or approved bookings prevent changing the booking mode, type, sport or units.']);
                }
                if ($locked->isSharedCapacity() && $data['booking_mode'] === 'shared_capacity'
                    && $data['capacity'] < $locked->capacity) {
                    $records = $future->map(static fn (Booking $booking) => [
                        'starts_at'=>$booking->starts_at, 'ends_at'=>$booking->ends_at,
                    ])->all();
                    if (SharedCapacity::peak($records, now()) > $data['capacity']) {
                        throw ValidationException::withMessages(['capacity'=>
                            'Maximum people per time slot cannot be below existing active reservations.']);
                    }
                }
                if (isset($data['unit_count']) && $data['unit_count'] < $locked->unit_count
                    && ($locked->bookings()->where('unit_number', '>', $data['unit_count'])->exists()
                        || $locked->closures()->where('unit_number', '>', $data['unit_count'])->exists())) {
                    throw ValidationException::withMessages([
                        'unit_count' => 'A court or room being removed has booking or closure history.',
                    ]);
                }
                $days = $data['operating_days'] ?? $locked->operating_days;
                $opens = $data['opening_time'] ?? $locked->opening_time;
                $closes = $data['closing_time'] ?? $locked->closing_time;
                $slot = $data['slot_minutes'] ?? $locked->slot_minutes;
                if ($days && $opens && $closes && $slot) {
                    $openMinute = ((int)substr($opens,0,2))*60+(int)substr($opens,3,2);
                    $closeMinute = ((int)substr($closes,0,2))*60+(int)substr($closes,3,2);
                    foreach ($locked->bookings()->whereIn('status',['pending','approved'])
                        ->where('ends_at','>',now())->cursor() as $booking) {
                        $start = $booking->starts_at->copy()->setTimezone(FacilityInput::VENUE_TIMEZONE);
                        $end = $booking->ends_at->copy()->setTimezone(FacilityInput::VENUE_TIMEZONE);
                        $startMinute = $start->hour*60+$start->minute;
                        $endMinute = $end->hour*60+$end->minute;
                        if ($start->toDateString() !== $end->toDateString()
                            || !in_array($start->dayOfWeekIso,$days,true)
                            || $startMinute < $openMinute || $endMinute > $closeMinute
                            || ($startMinute-$openMinute) % $slot !== 0
                            || ($endMinute-$startMinute) % $slot !== 0) {
                            throw ValidationException::withMessages(['opening_time'=>
                                'Existing pending or approved bookings fall outside these opening hours or slots.']);
                        }
                    }
                }

                $previousPhoto = $locked->photo_path;
                $locked->update($photo ? $data + ['photo_path' => $photo] : $data);

                return $previousPhoto;
            }, 3);
        } catch (\Throwable $error) {
            if ($photo) {
                Storage::disk('local')->delete($photo);
            }
            throw $error;
        }

        if ($photo && $previousPhoto) {
            Storage::disk('local')->delete($previousPhoto);
        }
        return back()->with('success','Facility updated.');
    }
    public function destroy(Request $r, Facility $facility) {
        $data=$r->validate(['archive_reason'=>['required','string','min:10','max:500'],
            'confirm_archive'=>['required','accepted']]);
        DB::transaction(function () use ($facility,$data,$r) {
            $locked = Facility::whereKey($facility->id)->lockForUpdate()->firstOrFail();
            if ($locked->bookings()->whereIn('status',['pending','approved'])->where('ends_at','>',now())->lockForUpdate()->exists())
                throw ValidationException::withMessages(['facility'=>'Cannot archive a facility with current or future pending/approved bookings.']);
            $locked->update(['is_active'=>false,'archive_reason'=>trim($data['archive_reason']),'archived_by'=>$r->user()->id]);
            $locked->delete();
        },3);
        return back()->with('success','Facility archived. Historical booking records were preserved.');
    }
    private function storePhoto(?UploadedFile $photo): ?string {
        if ($photo === null) {
            return null;
        }

        $path = $photo->store('facility-photos', 'local');
        if ($path === false) {
            throw ValidationException::withMessages(['photo' => 'The photo could not be saved. Please try again.']);
        }

        return $path;
    }

    private function input(Request $r, ?int $id = null): array {
        $data = $r->validate(['name'=>['required','string','min:2','max:120',Rule::unique('facilities','name')->ignore($id)],
            'type'=>['required',Rule::in(Facility::TYPES)],'capacity'=>'required|integer|min:1|max:10000','location'=>'required|string|min:2|max:120',
            'sport_type'=>['nullable',Rule::requiredIf($r->input('type') === 'Sports facility'),Rule::in(Facility::SPORT_TYPES)],
            'booking_mode'=>['nullable',Rule::in(Facility::BOOKING_MODES)],
            'unit_count'=>'sometimes|required|integer|min:1|max:100',
            'description'=>'nullable|string|max:2000','is_active'=>'required|boolean',
            'operating_days'=>'required_with:operating_days_present|array|min:1',
            'operating_days.*'=>'integer|between:1,7',
            'opening_time'=>'nullable|required_with:closing_time|date_format:H:i',
            'closing_time'=>'nullable|required_with:opening_time|date_format:H:i|after:opening_time',
            'slot_minutes'=>'nullable|integer|in:30,60',
            'amenities'=>'nullable|string|max:2000','booking_rules'=>'nullable|string|max:2000',
            'photo'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:2048']]);
        if (isset($data['operating_days'])) $data['operating_days'] = array_values(array_unique(array_map('intval', $data['operating_days'])));
        if (isset($data['opening_time'], $data['closing_time'], $data['slot_minutes'])) {
            $minutes = static fn ($time) => ((int) substr($time, 0, 2)) * 60 + (int) substr($time, 3, 2);
            if ($minutes($data['closing_time']) - $minutes($data['opening_time']) < (int) $data['slot_minutes']) {
                throw ValidationException::withMessages(['closing_time' => 'Opening hours must include at least one complete booking slot.']);
            }
        }
        $data['sport_type'] = $data['type'] === 'Sports facility' ? ($data['sport_type'] ?? null) : null;
        $submittedUnitCount = array_key_exists('unit_count', $data);
        $shared = $data['type'] === 'Sports facility'
            && in_array($data['sport_type'], Facility::SHARED_SPORT_TYPES, true);
        $expectedMode = $shared ? 'shared_capacity' : 'exclusive';
        if (isset($data['booking_mode']) && $data['booking_mode'] !== $expectedMode) {
            throw ValidationException::withMessages(['booking_mode'=>
                'Swimming and Gym require Shared Capacity Booking; other facilities use Exclusive Booking.']);
        }
        $data['booking_mode'] = $expectedMode;
        if ($shared) {
            if ($submittedUnitCount && (int) $data['unit_count'] !== 1) {
                throw ValidationException::withMessages(['unit_count'=>
                    'A shared-capacity facility uses one internal unit, not separate courts or rooms.']);
            }
            $data['unit_count'] = 1;
            if ($data['capacity'] > 100) throw ValidationException::withMessages([
                'capacity'=>'Maximum people per time slot must be between 1 and 100.',
            ]);
        } else {
            $data['unit_count'] ??= $id ? Facility::findOrFail($id)->unit_count : 1;
        }
        if ($data['type'] === 'Individual study room' && $data['capacity'] !== 1) {
            throw ValidationException::withMessages(['capacity' => 'An individual study room has capacity for one person per unit.']);
        }
        return $data;
    }
}
