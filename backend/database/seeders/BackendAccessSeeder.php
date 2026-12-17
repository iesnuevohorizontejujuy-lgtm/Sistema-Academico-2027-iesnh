<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\BackendRoleAssignments;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class BackendAccessSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (BackendRoleAssignments::allPermissions() as $permissionName) {
            Permission::query()->firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        foreach (BackendRoleAssignments::allRoles() as $roleName) {
            Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
        }

        $superadminRole = Role::findByName(BackendRoleAssignments::ROLE_SUPERADMIN, 'web');
        $superadminRole->syncPermissions(BackendRoleAssignments::allPermissions());

        $preceptorRole = Role::findByName(BackendRoleAssignments::ROLE_PRECEPTOR, 'web');
        $preceptorRole->syncPermissions(BackendRoleAssignments::preceptorPermissions());

        $superadmin = User::query()->firstOrCreate(
            ['userName' => 'superadmin'],
            [
                'name' => 'Super Administrador SGA',
                'email' => 'admin@iesnh.edu.ar',
                'password' => Hash::make('Superadmin2027!'),
                'must_change_password' => false,
                'password_changed_at' => now(),
                'email_verified_at' => now(),
            ],
        );

        if (! $superadmin->hasRole(BackendRoleAssignments::ROLE_SUPERADMIN)) {
            $superadmin->assignRole(BackendRoleAssignments::ROLE_SUPERADMIN);
        }
    }
}
