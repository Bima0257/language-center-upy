<?php

use App\Models\Permission;
use App\Models\Role;
use App\Modules\Identity\Services\PermissionScanner;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private string $routeName = 'ujian.keluar-tryout';

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        app(PermissionScanner::class)->scan();

        $permission = Permission::query()
            ->where('route_name', $this->routeName)
            ->where('guard_name', 'web')
            ->first();

        $peserta = Role::query()
            ->where('name', 'peserta')
            ->where('guard_name', 'web')
            ->first();

        if ($permission !== null && $peserta !== null) {
            $peserta->givePermissionTo($permission);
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
            $peserta = Role::query()
                ->where('name', 'peserta')
                ->where('guard_name', 'web')
                ->first();

            $peserta?->revokePermissionTo($permission);
            $permission->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
