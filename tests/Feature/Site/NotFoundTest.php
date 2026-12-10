<?php

use App\Enums\PublishStatus;
use App\Models\Product;
use App\Models\Redirect;

beforeEach(function () {
    $this->withoutVite();
});

it('sends the visitor of a hidden product on, with the status of the row', function (int $status) {
    $product = Product::factory()->create(['slug' => 'ke-cu', 'status' => PublishStatus::Hidden]);
    Redirect::factory()->create(['from_path' => '/san-pham/ke-cu', 'to_path' => '/san-pham', 'status_code' => $status]);

    $this->get('/san-pham/'.$product->slug)->assertStatus($status)->assertRedirect('/san-pham');
})->with([301, 302]);

it('sends the visitor of a deleted product to the product list', function () {
    $product = Product::factory()->published()->create(['slug' => 'ke-cu']);
    $product->delete();

    $this->get('/san-pham/ke-cu')->assertStatus(301)->assertRedirect('/san-pham');
});

it('keeps the query of the request', function () {
    Redirect::factory()->create(['from_path' => '/trang-cu', 'to_path' => '/trang-moi']);

    $this->get('/trang-cu?utm_source=zalo&a=1')->assertRedirect('/trang-moi?utm_source=zalo&a=1');
});

it('matches an address written with encoded characters', function () {
    Redirect::factory()->create(['from_path' => '/bài-cũ', 'to_path' => '/tin-tuc']);

    $this->get('/b%C3%A0i-c%C5%A9')->assertRedirect('/tin-tuc');
});

it('never moves a page that exists', function () {
    $product = Product::factory()->published()->create(['slug' => 'ke-v']);
    Redirect::factory()->create(['from_path' => '/san-pham/ke-v', 'to_path' => '/tin-tuc']);

    $this->get('/san-pham/'.$product->slug)->assertOk();
});

it('only moves a visitor who is reading a page', function (string $method, array $headers) {
    Redirect::factory()->create(['from_path' => '/muc/cu', 'to_path' => '/san-pham']);

    $this->call($method, '/muc/cu', server: $this->transformHeadersToServerVars($headers))->assertNotFound();
})->with([
    'a form post' => ['POST', []],
    'a JSON request' => ['GET', ['Accept' => 'application/json']],
    'a Livewire request' => ['GET', ['X-Livewire' => '1']],
]);

it('answers not found rather than send a visitor round in a circle', function () {
    Redirect::factory()->create(['from_path' => '/vong', 'to_path' => '/vong']);

    $this->get('/vong')->assertNotFound();
});

it('shows a page with the way back, and the script its menus need', function (string $path) {
    Product::factory()->create(['slug' => 'ke-nhap']);

    $html = $this->get($path)
        ->assertNotFound()
        ->assertSee('<title>Không tìm thấy trang - ', false)
        ->assertSee('<meta name="robots" content="noindex">', false)
        ->assertDontSee('rel="canonical"', false)
        ->assertSee('id="not-found-search"', false)
        ->assertSee('href="'.route('products.index').'"', false)
        ->assertSee('<header', false)
        ->assertSee('<footer', false)
        ->getContent();

    expect(substr_count($html, 'data-update-uri='))->toBe(1);
})->with([
    'no such route' => '/khong/co/trang',
    'no such page' => '/khong-co',
    'a draft product' => '/san-pham/ke-nhap',
]);
