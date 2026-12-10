<?php

use App\Enums\PageType;
use App\Enums\PublishStatus;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Fixtures\ContentFieldsForm;

it('makes the slug from the title while creating', function () {
    Livewire::test(ContentFieldsForm::class)
        ->fillForm(['title' => 'Kệ Cũ Giá Rẻ'])
        ->assertSchemaStateSet(['slug' => 'ke-cu-gia-re'])
        ->fillForm(['title' => 'Kệ Mới'])
        ->assertSchemaStateSet(['slug' => 'ke-moi']);
});

it('cleans up a slug typed by hand and then leaves it alone', function () {
    Livewire::test(ContentFieldsForm::class)
        ->fillForm(['title' => 'Kệ Cũ'])
        ->fillForm(['slug' => 'Đường dẫn RIÊNG!'])
        ->assertSchemaStateSet(['slug' => 'duong-dan-rieng'])
        ->fillForm(['title' => 'Tên khác'])
        ->assertSchemaStateSet(['slug' => 'duong-dan-rieng']);
});

it('keeps a long slug within the length redirects can store', function () {
    Livewire::test(ContentFieldsForm::class)
        ->fillForm(['title' => str_repeat('a', 179).' bcd'])
        ->assertSchemaStateSet(['slug' => str_repeat('a', 179)]);
});

it('does not change the address when an existing record is renamed', function () {
    $post = Post::factory()->create(['slug' => 'dia-chi-cu']);

    Livewire::test(ContentFieldsForm::class, ['record' => $post])
        ->fillForm(['title' => 'Tên mới'])
        ->assertSchemaStateSet(['slug' => 'dia-chi-cu'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($post->refresh()->slug)->toBe('dia-chi-cu');
});

it('rejects a slug that cannot be used', function (string $slug, string $rule) {
    Post::factory()->create(['slug' => 'da-co']);

    Livewire::test(ContentFieldsForm::class)
        ->fillForm(['title' => 'Bài viết'])
        ->fillForm(['slug' => $slug])
        ->call('save')
        ->assertHasFormErrors(['slug' => $rule]);

    expect(Post::count())->toBe(1);
})->with([
    'already used' => ['da-co', 'unique'],
    'used by the site' => ['admin', 'not_in'],
    'empty' => ['', 'required'],
]);

it('lets a system page keep a reserved slug', function () {
    $page = Page::factory()->create(['type' => PageType::System, 'slug' => 'lien-he']);

    Livewire::test(ContentFieldsForm::class, ['record' => $page])
        ->call('save')
        ->assertHasNoFormErrors();
});

it('rejects meta values longer than their columns', function (string $field, int $length) {
    Livewire::test(ContentFieldsForm::class)
        ->fillForm(['title' => 'Bài viết', $field => str_repeat('a', $length)])
        ->call('save')
        ->assertHasFormErrors([$field => 'max']);
})->with([
    ['meta_title', 256],
    ['meta_description', 321],
]);

it('creates a record with its status and content', function () {
    Livewire::test(ContentFieldsForm::class)
        ->assertSchemaStateSet(['status' => PublishStatus::Draft])
        ->fillForm([
            'title' => 'Bài mới',
            'status' => PublishStatus::Published,
            'content' => '<h2>Mở đầu</h2><p>Nội dung bài</p>',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $post = Post::sole();
    expect($post->status)->toBe(PublishStatus::Published)
        ->and($post->content)->toContain('<h2>Mở đầu</h2>')
        ->toContain('Nội dung bài');
});

it('stores the share image on the public disk with its WebP copies', function () {
    Storage::fake('public');

    Livewire::test(ContentFieldsForm::class)
        ->fillForm([
            'title' => 'Bài có ảnh',
            'og' => [UploadedFile::fake()->image('og.jpg', 2000, 1000)],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $media = Post::sole()->getFirstMedia('og');
    expect($media?->disk)->toBe('public')
        ->and($media->getPathRelativeToRoot('large'))->toEndWith('.webp');
    Storage::disk('public')->assertExists($media->getPathRelativeToRoot('large'));
});
