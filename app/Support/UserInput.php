<?php
namespace App\Support;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

final class UserInput
{
    public static function contactRules(?int $userId = null): array
    {
        $email = Rule::unique('users', 'email');
        if ($userId !== null) {
            $email->ignore($userId);
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', $email],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[+0-9() .-]+$/'],
        ];
    }

    public static function passwordRules(): array
    {
        return ['required', 'string', Password::min(8), 'confirmed',
            function ($attribute, $value, $fail) {
                if (is_string($value) && (strlen($value) > 72 || str_contains($value, "\0"))) {
                    $fail('The password must be at most 72 bytes and contain no null characters.');
                }
            },
        ];
    }
}

