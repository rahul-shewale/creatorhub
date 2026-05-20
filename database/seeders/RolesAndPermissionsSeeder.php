<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Create roles
        $adminRole   = Role::firstOrCreate(['name' => 'admin'],   ['display_name' => 'Administrator', 'description' => 'Full system access']);
        $creatorRole = Role::firstOrCreate(['name' => 'creator'], ['display_name' => 'Creator',       'description' => 'Can create and manage content']);
        $viewerRole  = Role::firstOrCreate(['name' => 'viewer'],  ['display_name' => 'Viewer',        'description' => 'Can only view content']);

        // Create permissions
        $permissions = [
            // Post permissions
            ['name' => 'post.create',  'display_name' => 'Create Post',  'group' => 'post'],
            ['name' => 'post.edit',    'display_name' => 'Edit Post',    'group' => 'post'],
            ['name' => 'post.delete',  'display_name' => 'Delete Post',  'group' => 'post'],
            ['name' => 'post.publish', 'display_name' => 'Publish Post', 'group' => 'post'],

            // User permissions
            ['name' => 'user.view',   'display_name' => 'View Users',   'group' => 'user'],
            ['name' => 'user.edit',   'display_name' => 'Edit Users',   'group' => 'user'],
            ['name' => 'user.delete', 'display_name' => 'Delete Users', 'group' => 'user'],
            ['name' => 'user.ban',    'display_name' => 'Ban Users',    'group' => 'user'],

            // Admin permissions
            ['name' => 'admin.access',     'display_name' => 'Admin Access',     'group' => 'admin'],
            ['name' => 'admin.analytics',  'display_name' => 'View Analytics',   'group' => 'admin'],
            ['name' => 'admin.roles',      'display_name' => 'Manage Roles',     'group' => 'admin'],
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission['name']], $permission);
        }

        // Assign all permissions to admin
        $adminRole->permissions()->attach(Permission::all());

        // Assign creator permissions
        $creatorRole->permissions()->attach(
            Permission::whereIn('name', [
                'post.create', 'post.edit', 'post.delete', 'post.publish'
            ])->get()
        );

        // Viewer gets no special permissions

        // Make first user admin
        $firstUser = User::first();
        if ($firstUser) {
            $firstUser->roles()->attach($adminRole);
        }
    }
}