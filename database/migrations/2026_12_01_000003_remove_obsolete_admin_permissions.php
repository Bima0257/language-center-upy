<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * @var array<int, string>
     */
    private array $routeNames = [
        'admin.analitik.daftar',
        'admin.laporan.sesi.ekspor',
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ($this->routeNames as $routeName) {
            $permission = Permission::query()
                ->where('route_name', $routeName)
                ->where('guard_name', 'web')
                ->first();

            if ($permission === null) {
                continue;
            }

            Role::query()
                ->where('name', 'admin')
                ->where('guard_name', 'web')
                ->first()
                ?->revokePermissionTo($permission);

            $permission->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        //
    }
};
