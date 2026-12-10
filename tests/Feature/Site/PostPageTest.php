<?php

use App\Enums\PublishStatus;
use App\Models\Category;
use App\Models\Post;
use App\Models\Product;
use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
});

it('shows the post under its breadcrumb without naming the account that wrote it', function () {
    $post = Post::factory()->published()
        ->for(Category::factory()->post()->state(['name' => 'Kinh nghiệm']))
        ->for(User::factory()->state(['name' => 'Tài khoản quản trị']), 'author')
        ->create([
            'title' => 'Cách chọn kệ',
            'excerpt' => 'Chọn kệ theo tải trọng',
            'content' => '<p>Nội dung bài</p>',
            'published_at' => '2026-03-09 10:00:00',
        ]);

    $this->get('/tin-tuc/'.$post->slug)
        ->assertOk()
        ->assertSee('<title>Cách chọn kệ - ', false)
        ->assertSee('<meta name="description" content="Chọn kệ theo tải trọng">', false)
        ->assertSeeInOrder(['aria-label="Breadcrumb"', route('posts.index'), 'aria-current="page">Cách chọn kệ'], false)
        ->assertSee('<h1 class="text-2xl font-bold">Cách chọn kệ</h1>', false)
        ->assertSee('09/03/2026')
        ->assertSee('Kinh nghiệm')
        ->assertSee('<p>Nội dung bài</p>', false)
        ->assertDontSee('Tài khoản quản trị')
        ->assertDontSee('Sản phẩm liên quan')
        ->assertDontSee('Bài viết liên quan');
});

it('is gone for a post visitors may not open', function (PublishStatus $status) {
    $post = Post::factory()->create(['status' => $status]);

    $this->get('/tin-tuc/'.$post->slug)->assertNotFound();
})->with(['draft' => PublishStatus::Draft, 'hidden' => PublishStatus::Hidden]);

it('is gone for an unknown address', function () {
    $this->get('/tin-tuc/khong-co')->assertNotFound();
});

it('shows the published products attached to the post in their order', function () {
    $post = Post::factory()->published()->create();
    $second = Product::factory()->published()->create(['name' => 'Gắn thứ hai']);
    $first = Product::factory()->published()->create(['name' => 'Gắn thứ nhất']);
    $draft = Product::factory()->create(['name' => 'Gắn bản nháp']);
    $post->products()->attach([
        $second->id => ['sort_order' => 2],
        $first->id => ['sort_order' => 1],
        $draft->id => ['sort_order' => 0],
    ]);

    $this->get('/tin-tuc/'.$post->slug)
        ->assertSeeInOrder(['Sản phẩm liên quan', 'Gắn thứ nhất', 'Gắn thứ hai'])
        ->assertDontSee('Gắn bản nháp');
});

it('shows related posts and the contact block', function () {
    configureSite(['hotline' => '0900000111', 'zalo_phone' => '0900000222']);
    $post = Post::factory()->published()->create();
    $other = Post::factory()->published()->create(['category_id' => $post->category_id, 'title' => 'Bài cùng mục']);

    $this->get('/tin-tuc/'.$post->slug)
        ->assertSeeInOrder(['Bài viết liên quan', 'href="/tin-tuc/'.$other->slug.'"', 'Bài cùng mục', 'Liên hệ mua hàng', 'Gọi ngay', 'Nhắn Zalo'], false);
});
