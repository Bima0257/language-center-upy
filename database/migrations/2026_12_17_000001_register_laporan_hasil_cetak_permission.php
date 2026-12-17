<?php

use App\Models\Permission;
use App\Models\Role;
use App\Modules\Identity\Services\PermissionScanner;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private string $routeName = 'admin.laporan.hasil.cetak';

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        app(PermissionScanner::class)->scan();

        $permission = Permission::query()
            ->where('route_name', $this->routeName)
            ->where('guard_name', 'web')
            ->first();

        if ($permission !== null) {
            $roles = Role::query()
                ->where('guard_name', 'web')
                ->where(function ($query): void {
                    $query->where('name', 'admin')
                        ->orWhereHas('permissions', fn ($permissionQuery) => $permissionQuery
                            ->where('name', 'admin.laporan.hasil.ekspor'));
                })
                ->get();

            foreach ($roles as $role) {
                $role->givePermissionTo($permission);
            }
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
            foreach ($permission->roles as $role) {
                $role->revokePermissionTo($permission);
            }

            $permission->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
