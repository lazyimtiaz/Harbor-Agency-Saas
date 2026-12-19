<?php

namespace App\Services;

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSync
{
    public function sync(User $user, Team $team, TeamRole $role): void
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId($team->id);

        Role::findOrCreate($role->value, 'web');

        $user->unsetRelation('roles')->unsetRelation('permissions');
        $user->syncRoles([$role->value]);
    }
}
