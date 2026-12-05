@extends('layouts.auth')
@section('title', 'Page expired')
@section('content')
    <h1 class="h4 mb-2">Page expired</h1>
    <p class="mb-4">This form belonged to an older browser session. Open a fresh page before trying again.</p>
    <a class="btn btn-primary w-100" href="{{ route('login') }}">Return to sign in</a>
@endsection
