<?php

use App\Enums\PublishStatus;
use App\Models\Page;
use App\Models\Post;
use Database\Seeders\PageSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('public');
});

it('lists the published posts as cards, newest first', function () {
    $older = Post::factory()->published()->create(['title' => 'Bài cũ', 'excerpt' => null, 'content' => '<p>Đoạn mở đầu bài cũ</p>', 'published_at' => '2026-01-05 08:00:00']);
    $newer = Post::factory()->published()->create(['title' => 'Bài mới', 'excerpt' => 'Tóm tắt bài mới']);
    $cover = $newer->addMedia(UploadedFile::fake()->image('c.jpg', 900, 600))->toMediaCollection('cover');
    Post::factory()->create(['title' => 'Bài nháp']);
    Post::factory()->create(['title' => 'Bài đã ẩn', 'status' => PublishStatus::Hidden]);

    $html = $this->get('/tin-tuc')
        ->assertOk()
        ->assertSeeInOrder(['Bài mới', 'Tóm tắt bài mới', 'Bài cũ', 'Đoạn mở đầu bài cũ', '05/01/2026'])
        ->assertSee('src="'.$cover->getUrl('thumb').'"', false)
        ->assertSee('alt="Bài mới"', false)
        ->assertDontSee('Bài nháp')
        ->assertDontSee('Bài đã ẩn')
        ->getContent();

    expect(substr_count($html, 'href="/tin-tuc/'.$older->slug.'"'))->toBe(1);
});

it('puts nine posts on a page with real page links, before and after an update', function () {
    Post::factory()->published()->count(9)->create();
    Post::factory()->published()->create(['title' => 'Bài cũ nhất', 'published_at' => now()->subYear()]);
    $list = route('posts.index');

    $this->get('/tin-tuc')
        ->assertDontSee('Bài cũ nhất')
        ->assertSee('href="'.$list.'?page=2"', false);
    $this->get('/tin-tuc?page=2')->assertSee('Bài cũ nhất');

    Volt::test('posts.index')
        ->call('nextPage')
        ->assertSee('Bài cũ nhất')
        ->assertSeeHtml('href="'.$list.'"')
        ->assertDontSeeHtml('livewire/update');
});

it('shows the system page text on the first page only', function () {
    $this->seed(PageSeeder::class);
    Page::query()->where('slug', 'tin-tuc')->firstOrFail()->update(['content' => '<p>Lời đầu mục tin</p>']);
    Post::factory()->published()->count(10)->create();

    $this->get('/tin-tuc')->assertSee('<p>Lời đầu mục tin</p>', false);
    $this->get('/tin-tuc?page=2')->assertDontSee('<p>Lời đầu mục tin</p>', false);
});

it('says so when there is no post yet', function () {
    $this->get('/tin-tuc')->assertSee('Chưa có bài viết nào');
});
