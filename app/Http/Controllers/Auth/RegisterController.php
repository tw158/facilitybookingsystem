<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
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
class RegisterController extends Controller
{
    public function showRegistrationForm()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->merge([
            'university_id' => is_string($request->input('university_id')) ? Str::upper($request->input('university_id')) : $request->input('university_id'),
            'email' => is_string($request->input('email')) ? Str::lower($request->input('email')) : $request->input('email'),
        ]);

        $input = $request->validate(UserInput::contactRules() + [
            'university_id' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9_-]+$/', 'unique:users,university_id'],
            'password' => UserInput::passwordRules(),
        ]);

        $user = new User($input);
        // Self-registration is deliberately limited to student accounts.
        $user->role = 'student';
        $user->status = 'active';

        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'university_id' => 'The University ID or email address is already registered.',
            ]);
        }

        return redirect()->route('login')->with('success', 'Registration successful. You may now sign in.');
    }
}
