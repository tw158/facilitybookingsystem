<?php
// Author: Tow Jia Wei (25WMR09870)
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller; use App\Models\Facility; use Illuminate\Http\Request;
class FacilityController extends Controller {
 public function index(){return view('admin.facilities.index',['facilities'=>Facility::orderBy('name')->paginate(12)]);}
 public function store(Request $r){$data=$this->validateFacility($r);Facility::create($data);return back()->with('success','Facility added.');}
 public function update(Request $r,Facility $facility){$facility->update($this->validateFacility($r,$facility->id));return back()->with('success','Facility updated.');}
 private function validateFacility(Request $r,?int $ignore=null):array{return $r->validate(['name'=>['required','string','max:120','unique:facilities,name'.($ignore?','.$ignore:'')],'type'=>['required','string','max:80'],'capacity'=>['required','integer','min:1','max:10000'],'location'=>['required','string','max:120'],'description'=>['nullable','string','max:2000'],'is_active'=>['required','boolean']]);}
}
