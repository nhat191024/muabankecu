<?php

use App\Models\User;

it('redirects guests to the login page', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});

it('forbids a disabled account', function () {
    $user = superAdmin();
    $user->update(['is_active' => false]);

    $this->actingAs($user)->get('/admin')->assertForbidden();
});

it('forbids an account without a role', function () {
    $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
});

it('lets a super admin open the panel pages', function (string $url) {
    $this->actingAs(superAdmin())->get($url)->assertOk();
})->with(['/admin', '/admin/users', '/admin/users/create', '/admin/shield/roles']);

it('forbids pages the role has no permission for', function (string $url) {
    $this->actingAs(userWithPermissions())->get($url)->assertForbidden();
})->with(['/admin/users', '/admin/users/create', '/admin/shield/roles']);
