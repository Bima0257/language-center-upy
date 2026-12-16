<?php

use App\Models\Permission;
use App\Models\PermissionCategory;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * @var array<int, string>
     */
    private array $routeNames = [
        'admin.pengaturan.daftar',
        'admin.pengaturan.perbarui',
    ];

    /**
     * @var array<int, string>
     */
    private array $categoryCodes = [
        'pengaturan.daftar',
        'pengaturan.perbarui',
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
                ->each(fn (Role $role) => $role->revokePermissionTo($permission));

            $permission->delete();
        }

        PermissionCategory::query()
            ->whereIn('code', $this->categoryCodes)
            ->whereDoesntHave('permissions')
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        //
    }
};
