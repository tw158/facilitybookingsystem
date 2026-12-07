@extends('layouts.user')
@section('title','Edit facility')
@section('content')
<h1 class="h3">Edit facility</h1>
<a class="btn btn-outline-secondary mb-3" href="{{ route('admin.facilities.index') }}">Back to facilities</a>
<div class="card card-body"><form method="POST" enctype="multipart/form-data" action="{{ route('admin.facilities.update',$facility) }}" data-submit-once>@csrf @method('PATCH') @include('admin.facilities.form',['modalId'=>'facility-edit-'.$facility->id])<button class="btn btn-primary mt-3" type="submit">Save changes</button></form></div>
@endsection
