<?php
namespace App\Services\Permissions;

use App\Models\User;

final class RoleAccess
{
    public function allows(User $user, string $ability): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        $strategy = match ($user->role) {
            'student', 'lecturer' => new MemberPermissions(),
            'admin' => new AdministratorPermissions(),
            default => null,
        };

        return $strategy?->allows($ability) ?? false;
    }
}

