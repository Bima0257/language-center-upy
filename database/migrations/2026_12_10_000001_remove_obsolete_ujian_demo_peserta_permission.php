<?php

use App\Models\Permission;
use App\Models\PermissionCategory;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private string $routeName = 'ujian.demo.mulai';

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permission = Permission::query()
            ->where('route_name', $this->routeName)
            ->where('guard_name', 'web')
            ->first();

        if ($permission !== null) {
            Role::query()
                ->where('name', 'peserta')
                ->where('guard_name', 'web')
                ->first()
                ?->revokePermissionTo($permission);

            $permission->delete();
        }

        PermissionCategory::query()
            ->where('code', 'ujian.demo')
            ->whereDoesntHave('permissions')
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        //
    }
};
