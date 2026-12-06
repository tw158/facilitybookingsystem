<?php
namespace App\Services\Permissions;

final class AdministratorPermissions implements RolePermissionStrategy
{
    public function allows(string $ability): bool
    {
        return in_array($ability, ['manage-profile', 'manage-users', 'manage-facilities', 'manage-bookings', 'browse-facilities'], true);
    }
}

