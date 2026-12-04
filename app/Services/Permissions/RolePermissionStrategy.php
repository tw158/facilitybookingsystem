<?php
namespace App\Services\Permissions;

interface RolePermissionStrategy
{
    public function allows(string $ability): bool;
}

