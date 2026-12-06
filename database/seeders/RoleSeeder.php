<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Modules\Identity\Contracts\IdentityContract;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $identity = app(IdentityContract::class);
        $identity->scanPermissions();

        $superadmin = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
        $superadmin->update(['is_system' => true, 'is_default' => false]);

        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin->update(['is_system' => true, 'is_default' => true]);

        $peserta = Role::firstOrCreate(['name' => 'peserta', 'guard_name' => 'web']);
        $peserta->update(['is_system' => true, 'is_default' => true]);

        $identity->syncDefaultRolePermissions();

        Permission::query()->whereNull('route_name')->delete();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
