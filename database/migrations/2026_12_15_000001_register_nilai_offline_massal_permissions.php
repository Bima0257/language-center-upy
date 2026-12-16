<?php

use App\Models\Permission;
use App\Models\Role;
use App\Modules\Identity\Services\PermissionScanner;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * @var array<int, string>
     */
    private array $routeNames = [
        'admin.nilai-offline.massal',
        'admin.nilai-offline.simpan-massal',
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        app(PermissionScanner::class)->scan();

        $permissions = Permission::query()
            ->whereIn('route_name', $this->routeNames)
            ->where('guard_name', 'web')
            ->get();

        foreach (['admin', 'superadmin'] as $roleName) {
            $role = Role::query()
                ->where('name', $roleName)
                ->where('guard_name', 'web')
                ->first();

            if ($role !== null && $permissions->isNotEmpty()) {
                $role->givePermissionTo($permissions);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = Permission::query()
            ->whereIn('route_name', $this->routeNames)
            ->where('guard_name', 'web')
            ->get();

        if ($permissions->isNotEmpty()) {
            foreach (['admin', 'superadmin'] as $roleName) {
                Role::query()
                    ->where('name', $roleName)
                    ->where('guard_name', 'web')
                    ->first()
                    ?->revokePermissionTo($permissions);
            }

            Permission::query()->whereKey($permissions->modelKeys())->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
