<?php

use App\Enums\PublishStatus;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use Database\Seeders\PageSeeder;

beforeEach(function () {
    config(['app.url' => 'https://ke.example']);
});

it('lists every address visitors can open and nothing else', function () {
    $this->seed(PageSeeder::class);

    $root = Category::factory()->create(['slug' => 'ke-kho']);
    Category::factory()->for($root, 'parent')->create(['slug' => 'ke-trung-tai']);
    $hidden = Category::factory()->create(['slug' => 'dang-an', 'is_visible' => false]);
    Category::factory()->for($hidden, 'parent')->create(['slug' => 'con-cua-an']);
    Category::factory()->post()->create();

    $product = Product::factory()->published()->for($root)->create(['slug' => 'ke-v']);
    Product::factory()->for($root)->create();
    Product::factory()->for($root)->create(['status' => PublishStatus::Hidden]);
    Post::factory()->published()->create(['slug' => 'tin-moi']);
    Post::factory()->create();
    Page::factory()->published()->create(['slug' => 'gioi-thieu']);
    Page::factory()->published()->area()->create(['slug' => 'ke-binh-duong']);
    Page::factory()->create();

    $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

    $xml = simplexml_load_string($response->getContent());
    $urls = collect(iterator_to_array($xml->url, false));
    $lastModified = $urls->mapWithKeys(fn (SimpleXMLElement $url): array => [(string) $url->loc => (string) $url->lastmod]);

    expect($urls->map(fn (SimpleXMLElement $url): string => (string) $url->loc)->sort()->values()->all())->toBe(collect([
        '/', '/san-pham', '/tin-tuc', '/lien-he',
        '/danh-muc/ke-kho', '/danh-muc/ke-trung-tai',
        '/san-pham/ke-v', '/tin-tuc/tin-moi', '/gioi-thieu', '/ke-binh-duong',
    ])->map(fn (string $path): string => 'https://ke.example'.$path)->sort()->values()->all())
        ->and($lastModified['https://ke.example/san-pham/ke-v'])->toBe($product->updated_at->toAtomString())
        ->and($lastModified->filter()->count())->toBe(10);
});

it('works on an empty database', function () {
    $response = $this->get('/sitemap.xml')->assertOk();

    expect(simplexml_load_string($response->getContent())->url)->toHaveCount(4);
});

it('tells crawlers to stay out of the admin panel and where the sitemap is', function () {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertContent("User-agent: *\nAllow: /\nDisallow: /admin\n\nSitemap: https://ke.example/sitemap.xml\n");

    // A file there would be served in place of the route.
    expect(base_path('public/robots.txt'))->not->toBeFile();
});
