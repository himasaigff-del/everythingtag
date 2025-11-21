<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // --- Create Permissions ---
        $permissions = [
            'view blogs',
            'create blogs',
            'edit blogs',
            'delete blogs',
            'publish blogs',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // --- Create Roles ---
        $admin  = Role::firstOrCreate(['name' => 'admin']);
        $editor = Role::firstOrCreate(['name' => 'editor']);
        $author = Role::firstOrCreate(['name' => 'author']);
        $user   = Role::firstOrCreate(['name' => 'user']);

        // --- Assign Permissions to Roles ---

        // Admin gets everything
        $admin->syncPermissions(Permission::all());

        // Editor can view, edit, and publish blogs
        $editor->syncPermissions([
            'view blogs',
            'edit blogs',
            'publish blogs',
        ]);

        // Author can view, create, and edit their own blogs
        $author->syncPermissions([
            'view blogs',
            'create blogs',
            'edit blogs',
        ]);

        // Normal user can only view blogs
        $user->syncPermissions([
            'view blogs',
        ]);

        // Re-cache
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $this->command->info('✅ Roles and permissions seeded successfully.');
    }
}
