<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class CmsPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'ViewAny:Page',
            'View:Page',
            'Create:Page',
            'Update:Page',
            'Delete:Page',
            'Restore:Page',
            'ForceDelete:Page',
            'ForceDeleteAny:Page',
            'RestoreAny:Page',
            'Replicate:Page',
            'Reorder:Page',
            'ViewAny:CookieConsentLog',
            'View:CookieConsentLog',
            'Delete:CookieConsentLog',
        ];

        foreach ($permissions as $permission) {
            Permission::query()->firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $roles = Role::query()->whereIn('name', ['admin', 'super_admin'])->get();
        foreach ($roles as $role) {
            $role->givePermissionTo($permissions);
        }
    }
}

