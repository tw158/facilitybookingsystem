<?php
namespace App\Http\Controllers;

use App\Support\UserInput;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
/**
 * Author: Wong Tong Wei
 * Student ID: 25WMR09875
 * Module: User Management Module
 * Project: Facilities Booking System
 */

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        return view('profile.show', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower($request->input('email'))]);
        }

        $user = $request->user();
        $input = $request->validate(UserInput::contactRules($user->id));
        $user->fill($input);
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'This email address is already registered.']);
        }

        return back()->with('success', 'Your profile has been updated.');
    }

    public function password(Request $request)
    {
        $input = $request->validate([
            'current_password' => ['bail', 'required', 'string', 'max:255', 'current_password:web'],
            'password' => UserInput::passwordRules(),
        ]);
        $user = $request->user();
        $user->password = $input['password']; // User model hashes automatically.
        $user->save();
        $request->session()->regenerate();

        return back()->with('success', 'Your password has been changed.');
    }
}

