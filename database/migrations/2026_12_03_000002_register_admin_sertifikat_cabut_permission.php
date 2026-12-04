<?php

use App\Models\Permission;
use App\Models\Role;
use App\Modules\Identity\Services\PermissionScanner;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private string $routeName = 'admin.sertifikat.cabut';

    private string $routeNameLama = 'admin.sertifikat.hapus';

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        app(PermissionScanner::class)->scan();

        $permission = Permission::query()
            ->where('route_name', $this->routeName)
            ->where('guard_name', 'web')
            ->first();

        if ($permission !== null) {
            Role::query()
                ->where('name', 'admin')
                ->where('guard_name', 'web')
                ->first()
                ?->givePermissionTo($permission);
        }

        $permissionLama = Permission::query()
            ->where('route_name', $this->routeNameLama)
            ->where('guard_name', 'web')
            ->first();

        if ($permissionLama !== null) {
            Role::query()
                ->where('guard_name', 'web')
                ->get()
                ->each(fn (Role $role) => $role->revokePermissionTo($permissionLama));

            $permissionLama->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permission = Permission::query()
            ->where('route_name', $this->routeName)
            ->where('guard_name', 'web')
            ->first();

        if ($permission !== null) {
            Role::query()
                ->where('name', 'admin')
                ->where('guard_name', 'web')
                ->first()
                ?->revokePermissionTo($permission);

            $permission->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
