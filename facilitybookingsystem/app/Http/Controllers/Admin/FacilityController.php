<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Support\FacilityInput;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        Facility::create($this->input($r));
        return back()->with('success','Facility added.');
    }
    public function edit(Facility $facility) { return view('admin.facilities.edit',compact('facility')); }
    public function update(Request $r, Facility $facility) {
        $data = $this->input($r,$facility->id);
        DB::transaction(fn()=>Facility::whereKey($facility->id)->lockForUpdate()->firstOrFail()->update($data),3);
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
    private function input(Request $r, ?int $id = null): array {
        return $r->validate(['name'=>['required','string','min:2','max:120',Rule::unique('facilities','name')->ignore($id)],
            'type'=>['required',Rule::in(Facility::TYPES)],'capacity'=>'required|integer|min:1|max:10000','location'=>'required|string|min:2|max:120',
            'description'=>'nullable|string|max:2000','is_active'=>'required|boolean']);
    }
}
