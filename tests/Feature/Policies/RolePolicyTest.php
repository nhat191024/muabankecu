<?php

use Spatie\Permission\Models\Role;

it('protects the super admin role from changes', function (string $ability) {
    $admin = superAdmin();
    $role = Role::findByName('super_admin');

    expect($admin->can($ability, $role))->toBeFalse();
})->with(['update', 'delete']);

it('lets a super admin manage other roles', function (string $ability) {
    $admin = superAdmin();
    $role = Role::findOrCreate('editor');

    expect($admin->can($ability, $role))->toBeTrue();
})->with(['view', 'update', 'delete']);

it('keeps role management from other roles even with the permission', function () {
    $user = userWithPermissions('ViewAny:Role', 'Create:Role', 'Update:Role', 'Delete:Role');
    $role = Role::findByName('editor');

    expect($user->can('viewAny', Role::class))->toBeFalse()
        ->and($user->can('create', Role::class))->toBeFalse()
        ->and($user->can('update', $role))->toBeFalse()
        ->and($user->can('delete', $role))->toBeFalse();
});
