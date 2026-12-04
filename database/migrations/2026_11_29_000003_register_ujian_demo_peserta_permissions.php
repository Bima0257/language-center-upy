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
        'ujian.demo.mulai',
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        app(PermissionScanner::class)->scan();

        $role = Role::query()
            ->where('name', 'peserta')
            ->where('guard_name', 'web')
            ->first();

        $permissions = Permission::query()
            ->whereIn('route_name', $this->routeNames)
            ->where('guard_name', 'web')
            ->get();

        foreach ($permissions as $permission) {
            $role?->givePermissionTo($permission);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = Role::query()
            ->where('name', 'peserta')
            ->where('guard_name', 'web')
            ->first();

        $permissions = Permission::query()
            ->whereIn('route_name', $this->routeNames)
            ->where('guard_name', 'web')
            ->get();

        foreach ($permissions as $permission) {
            $role?->revokePermissionTo($permission);
            $permission->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
