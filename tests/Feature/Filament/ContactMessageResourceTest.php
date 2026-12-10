<?php

use App\Enums\ContactMessageStatus;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\ContactMessages\Pages\ListContactMessages;
use App\Filament\Resources\ContactMessages\Pages\ViewContactMessage;
use App\Models\ContactMessage;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

it('keeps accounts without permission out', function () {
    $this->actingAs(userWithPermissions())
        ->get(ContactMessageResource::getUrl('index'))
        ->assertForbidden();
});

it('offers no way to write a message', function () {
    $admin = superAdmin();
    $this->actingAs($admin);

    Livewire::test(ListContactMessages::class)->assertActionDoesNotExist(CreateAction::class);

    expect(ContactMessageResource::hasPage('create'))->toBeFalse()
        ->and(ContactMessageResource::hasPage('edit'))->toBeFalse()
        ->and($admin->can('create', ContactMessage::class))->toBeFalse();
});

it('records when a message was handled and forgets it when reopened', function () {
    $this->actingAs(superAdmin());
    $message = ContactMessage::factory()->create();

    Livewire::test(ListContactMessages::class)
        ->callAction(TestAction::make('markHandled')->table($message));

    expect($message->refresh()->status)->toBe(ContactMessageStatus::Handled)
        ->and($message->handled_at)->not->toBeNull();

    Livewire::test(ViewContactMessage::class, ['record' => $message->getKey()])
        ->assertActionHidden('markHandled')
        ->callAction('markSpam');

    expect($message->refresh()->status)->toBe(ContactMessageStatus::Spam)
        ->and($message->handled_at)->toBeNull();
});

it('does not let a role that may only read change the status', function () {
    $this->actingAs(userWithPermissions('ViewAny:ContactMessage', 'View:ContactMessage'));
    $message = ContactMessage::factory()->create();

    Livewire::test(ViewContactMessage::class, ['record' => $message->getKey()])
        ->assertActionHidden('markHandled');
});

it('deletes several messages at once', function () {
    $this->actingAs(superAdmin());
    $messages = ContactMessage::factory()->count(2)->create();

    Livewire::test(ListContactMessages::class)
        ->selectTableRecords($messages->modelKeys())
        ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

    expect(ContactMessage::count())->toBe(0);
});

it('counts the new messages in the menu', function () {
    expect(ContactMessageResource::getNavigationBadge())->toBeNull();

    ContactMessage::factory()->count(2)->create();
    ContactMessage::factory()->create(['status' => ContactMessageStatus::Spam]);

    expect(ContactMessageResource::getNavigationBadge())->toBe('2');
});

it('shows what visitors sent as plain text', function () {
    $this->actingAs(superAdmin());
    $message = ContactMessage::factory()->create([
        'content' => '<b>đậm</b>',
        'source_url' => 'javascript:alert(1)',
    ]);

    $this->get(ContactMessageResource::getUrl('view', ['record' => $message]))
        ->assertOk()
        ->assertSee('<b>đậm</b>')
        ->assertDontSee('<b>đậm</b>', false)
        ->assertDontSee('href="javascript:', false);
});

it('searches by name and phone and filters by status', function () {
    $this->actingAs(superAdmin());
    $first = ContactMessage::factory()->create(['full_name' => 'Nguyễn An', 'phone' => '0911111111']);
    $second = ContactMessage::factory()->create(['full_name' => 'Trần Bình', 'phone' => '0922222222', 'status' => ContactMessageStatus::Spam]);

    Livewire::test(ListContactMessages::class)
        ->searchTable('Nguyễn')
        ->assertCanSeeTableRecords([$first])
        ->assertCanNotSeeTableRecords([$second])
        ->searchTable('0922222222')
        ->assertCanSeeTableRecords([$second])
        ->assertCanNotSeeTableRecords([$first])
        ->searchTable('')
        ->filterTable('status', ContactMessageStatus::Spam->value)
        ->assertCanSeeTableRecords([$second])
        ->assertCanNotSeeTableRecords([$first]);
});
