<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\BloggerSetting;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class BloggerProgramSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'ViewAny:Blogger',
            'Create:Blogger',
            'Update:Blogger',
            'Delete:Blogger',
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

        if (! BloggerSetting::query()->exists()) {
            BloggerSetting::query()->create([
                'is_enabled' => true,
                'free_gift_item_name' => null,
                'free_gift_min_order_amount' => 1000.00,
            ]);
        }
    }
}

