<?php

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

const USER_MANAGER_PERMISSIONS = ['ViewAny:User', 'View:User', 'Create:User', 'Update:User', 'Delete:User'];

it('hashes the password of a new account', function () {
    $this->actingAs(superAdmin());

    Livewire::test(CreateUser::class)
        ->fillForm(['name' => 'Biên tập', 'email' => 'editor@example.com', 'password_hash' => 'a-long-password'])
        ->call('create')
        ->assertHasNoFormErrors();

    $user = User::where('email', 'editor@example.com')->sole();
    expect(Hash::check('a-long-password', $user->password_hash))->toBeTrue();
});

it('requires a password for a new account', function () {
    $this->actingAs(superAdmin());

    Livewire::test(CreateUser::class)
        ->fillForm(['name' => 'Biên tập', 'email' => 'editor@example.com'])
        ->call('create')
        ->assertHasFormErrors(['password_hash' => 'required']);
});

it('keeps the password when the field is left empty', function () {
    $this->actingAs(superAdmin());
    $user = User::factory()->create();
    $hash = $user->password_hash;

    Livewire::test(EditUser::class, ['record' => $user->getKey()])
        ->assertSchemaStateSet(['password_hash' => null])
        ->fillForm(['name' => 'Tên mới'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($user->refresh()->name)->toBe('Tên mới')
        ->and($user->password_hash)->toBe($hash);
});

it('changes the password when a new one is entered', function () {
    $this->actingAs(superAdmin());
    $user = User::factory()->create();

    Livewire::test(EditUser::class, ['record' => $user->getKey()])
        ->fillForm(['password_hash' => 'another-long-password'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Hash::check('another-long-password', $user->refresh()->password_hash))->toBeTrue();
});

it('does not offer to delete your own account', function () {
    $admin = superAdmin();
    $this->actingAs($admin);

    Livewire::test(EditUser::class, ['record' => $admin->getKey()])
        ->assertActionHidden(DeleteAction::class);

    expect($admin->can('delete', $admin))->toBeFalse();
});

it('does not let you disable your own account', function () {
    $admin = superAdmin();
    $this->actingAs($admin);

    Livewire::test(EditUser::class, ['record' => $admin->getKey()])
        ->fillForm(['is_active' => false])
        ->call('save');

    expect($admin->refresh()->is_active)->toBeTrue();
});

it('does not let a super admin drop their own role', function () {
    $admin = superAdmin();
    $this->actingAs($admin);

    Livewire::test(EditUser::class, ['record' => $admin->getKey()])
        ->fillForm(['roles' => []])
        ->call('save')
        ->assertHasFormErrors(['roles']);

    expect($admin->fresh()->isSuperAdmin())->toBeTrue();
});

it('lets a super admin remove the role from someone else', function () {
    $this->actingAs(superAdmin());
    $other = User::factory()->superAdmin()->create();

    Livewire::test(EditUser::class, ['record' => $other->getKey()])
        ->fillForm(['roles' => []])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($other->fresh()->isSuperAdmin())->toBeFalse();
});

it('stops other roles from changing a super admin account', function () {
    $actor = userWithPermissions(...USER_MANAGER_PERMISSIONS);
    $superAdmin = User::factory()->superAdmin()->create();
    $this->actingAs($actor);

    Livewire::test(EditUser::class, ['record' => $superAdmin->getKey()])->assertForbidden();

    expect($actor->can('delete', $superAdmin))->toBeFalse();
});

it('hides the super admin role from other roles', function () {
    $actor = userWithPermissions(...USER_MANAGER_PERMISSIONS);
    $superAdmin = User::factory()->superAdmin()->create();
    $this->actingAs($actor);

    Livewire::test(ListUsers::class)
        ->assertCanSeeTableRecords([$superAdmin])
        ->assertDontSee('super_admin');
});

it('shows the super admin role to a super admin', function () {
    $this->actingAs(superAdmin());

    Livewire::test(ListUsers::class)->assertSee('super_admin');
});

it('stops other roles from assigning the super admin role', function () {
    $this->actingAs(userWithPermissions(...USER_MANAGER_PERMISSIONS));
    $user = User::factory()->create();
    $superAdminRoleId = Role::findByName('super_admin')->getKey();

    Livewire::test(EditUser::class, ['record' => $user->getKey()])
        ->fillForm(['roles' => [$superAdminRoleId]])
        ->call('save')
        ->assertHasFormErrors();

    expect($user->fresh()->isSuperAdmin())->toBeFalse();
});
