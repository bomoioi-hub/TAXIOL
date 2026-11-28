<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use RuntimeException;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        $permissionIds = [];

        foreach (config('rbac.permissions') as $name => $meta) {
            $permission = Permission::updateOrCreate(
                ['name' => $name],
                ['label' => $meta['label'], 'group' => $meta['group']]
            );
            $permissionIds[$name] = $permission->id;
        }

        foreach (config('rbac.roles') as $name => $meta) {
            $role = Role::updateOrCreate(
                ['name' => $name],
                ['label' => $meta['label'], 'description' => $meta['description']]
            );

            $ids = $meta['permissions'] === '*'
                ? array_values($permissionIds)
                : array_map(function (string $permission) use ($permissionIds) {
                    return $permissionIds[$permission]
                        ?? throw new RuntimeException("Permission '{$permission}' belum didefinisikan di config/rbac.php.");
                }, $meta['permissions']);

            $role->permissions()->sync($ids);
        }
    }
}
