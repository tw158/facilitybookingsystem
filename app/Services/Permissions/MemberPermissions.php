<?php
namespace App\Services\Permissions;

final class MemberPermissions implements RolePermissionStrategy
{
    public function allows(string $ability): bool
    {
        return in_array($ability, ['manage-profile', 'view-own-bookings', 'browse-facilities'], true);
    }
}

