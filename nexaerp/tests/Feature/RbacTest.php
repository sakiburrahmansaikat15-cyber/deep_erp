<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;

test('user permissions are derived from roles', function () {
    $user = User::factory()->create();

    $permission = Permission::create([
        'name' => 'View users',
        'slug' => 'users.view',
        'group' => 'auth',
        'is_active' => true,
    ]);

    $role = Role::create([
        'company_id' => null,
        'name' => 'Employee',
        'slug' => 'employee',
        'is_active' => true,
        'is_system' => false,
    ]);

    $role->permissions()->attach($permission->id);
    $user->roles()->attach($role->id, [
        'company_id' => null,
        'branch_id' => null,
        'department_id' => null,
        'assigned_by' => null,
    ]);

    expect($user->fresh()->hasPermission('users.view'))->toBeTrue();
    expect($user->fresh()->hasPermission('users.edit'))->toBeFalse();
});

test('wildcard permissions are supported', function () {
    $user = User::factory()->create();

    $permission = Permission::create([
        'name' => 'Manage users',
        'slug' => 'users.*',
        'group' => 'auth',
        'is_active' => true,
    ]);

    $role = Role::create([
        'company_id' => null,
        'name' => 'Admin',
        'slug' => 'admin',
        'is_active' => true,
        'is_system' => false,
    ]);

    $role->permissions()->attach($permission->id);
    $user->roles()->attach($role->id, [
        'company_id' => null,
        'branch_id' => null,
        'department_id' => null,
        'assigned_by' => null,
    ]);

    expect($user->fresh()->hasPermission('users.delete'))->toBeTrue();
});

