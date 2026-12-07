<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Facility;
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
        $query = $status === 'archived' ? Facility::onlyTrashed()->with('archivedBy') : Facility::query();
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
                if (isset($data['unit_count']) && $data['unit_count'] < $locked->unit_count
                    && $locked->bookings()->whereIn('status', ['pending', 'approved'])
                        ->where('ends_at', '>', now())->where('unit_number', '>', $data['unit_count'])->exists()) {
                    throw ValidationException::withMessages([
                        'unit_count' => 'A court or room being removed still has an active reservation.',
                    ]);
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
        return $r->validate(['name'=>['required','string','min:2','max:120',Rule::unique('facilities','name')->ignore($id)],
            'type'=>['required',Rule::in(Facility::TYPES)],'capacity'=>'required|integer|min:1|max:10000','location'=>'required|string|min:2|max:120',
            'unit_count'=>'sometimes|required|integer|min:1|max:100',
            'description'=>'nullable|string|max:2000','is_active'=>'required|boolean',
            'photo'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:2048']]);
    }
}
