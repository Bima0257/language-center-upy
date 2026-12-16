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
    private array $routeNames = ['ujian.riwayat', 'ujian.hasil'];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        app(PermissionScanner::class)->scan();

        $peserta = Role::query()
            ->where('name', 'peserta')
            ->where('guard_name', 'web')
            ->first();

        foreach ($this->routeNames as $routeName) {
            $permission = Permission::query()
                ->where('route_name', $routeName)
                ->where('guard_name', 'web')
                ->first();

            if ($permission !== null && $peserta !== null) {
                $peserta->givePermissionTo($permission);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $peserta = Role::query()
            ->where('name', 'peserta')
            ->where('guard_name', 'web')
            ->first();

        foreach ($this->routeNames as $routeName) {
            $permission = Permission::query()
                ->where('route_name', $routeName)
                ->where('guard_name', 'web')
                ->first();

            if ($permission !== null) {
                $peserta?->revokePermissionTo($permission);
                $permission->delete();
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
