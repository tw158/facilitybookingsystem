<?php
// Author: Soo Bing Cheng (25WMR09861) — Booking Management Module API
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller; use App\Models\Booking; use App\Support\InterfaceResponse; use Illuminate\Http\Request; use Illuminate\Support\Facades\Validator;
class BookingInfoController extends Controller {
 public function index(Request $request) {
  if (!in_array($request->attributes->get('service_module'), ['booking','approval'], true)) return InterfaceResponse::make($request,'F',403,'This module is not authorised.');
  $v=Validator::make($request->query(),['userId'=>['required','integer','min:1'],'requestID'=>['required','uuid']]);
  if($v->fails())return InterfaceResponse::make($request,'F',422,'A valid userId and UUID requestID are required.');
  $data=Booking::with('facility')->where('user_id',$request->integer('userId'))->orderByDesc('starts_at')->get()->map(fn(Booking $b)=>['bookingId'=>$b->id,'userId'=>$b->user_id,'facilityName'=>$b->facility?->name ?? 'Facility #'.$b->facility_id,'startTime'=>$b->starts_at->format('Y-m-d H:i:s'),'endTime'=>$b->ends_at->format('Y-m-d H:i:s'),'bookingStatus'=>$b->status])->all();
  return InterfaceResponse::make($request,'S',200,'Bookings retrieved.',$data);
 }
}
