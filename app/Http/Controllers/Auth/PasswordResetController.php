<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\UserInput;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class PasswordResetController extends Controller
{
    private const CONFIRMATION = 'If an account exists with this email address, password reset instructions have been generated.';

    public function requestForm()
    {
        return view('auth.forgot-password');
    }

    public function sendLink(Request $request)
    {
        $input = $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);
        $email = Str::lower(trim($input['email']));
        $ipKey = 'password-reset:ip:'.hash('sha256', $request->ip());
        $emailKey = 'password-reset:email:'.hash('sha256', $email);
        if (RateLimiter::tooManyAttempts($ipKey, 10) || RateLimiter::tooManyAttempts($emailKey, 3)) {
            abort(429, 'Too many reset requests. Please try again later.');
        }
        RateLimiter::hit($ipKey, 60);
        RateLimiter::hit($emailKey, 60);

        $started = microtime(true);
        try {
            Password::broker()->sendResetLink(['email' => $email]);
        } catch (\Throwable $error) {
            Log::error('Password reset delivery failed.', ['exception' => $error]);
        } finally {
            // Give unknown and known addresses a similar minimum response time.
            $remaining = 400000 - (int) ((microtime(true) - $started) * 1000000);
            if ($remaining > 0) usleep($remaining);
        }
        return back()->with('success', self::CONFIRMATION);
    }

    public function resetForm(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email', '')]);
    }

    public function reset(Request $request)
    {
        $request->merge(['email' => is_string($request->input('email'))
            ? Str::lower(trim($request->input('email'))) : $request->input('email')]);
        $input = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => UserInput::passwordRules(),
        ]);

        $status = Password::broker()->reset($input, function (User $user, string $password) {
            $user->forceFill([
                'password' => Hash::make($password),
                'remember_token' => Str::random(60),
            ])->save();
            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
            }
            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'This reset link is invalid or has expired. Request a new one.']);
        }
        return redirect()->route('login')->with('success', 'Password reset. You can now sign in.');
    }
}
