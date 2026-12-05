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
        'admin.cms.faq.daftar',
        'admin.cms.faq.simpan',
        'admin.cms.faq.perbarui',
        'admin.cms.faq.hapus',
        'admin.cms.faq.urutkan',
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        app(PermissionScanner::class)->scan();

        $admin = Role::query()
            ->where('name', 'admin')
            ->where('guard_name', 'web')
            ->first();

        foreach ($this->routeNames as $routeName) {
            $permission = Permission::query()
                ->where('route_name', $routeName)
                ->where('guard_name', 'web')
                ->first();

            if ($permission !== null) {
                $admin?->givePermissionTo($permission);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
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
                ->where('guard_name', 'web')
                ->get()
                ->each(fn (Role $role) => $role->revokePermissionTo($permission));

            $permission->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
