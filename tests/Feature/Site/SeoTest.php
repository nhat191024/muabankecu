<?php

use App\Enums\PublishStatus;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('public');
    // Not the host the tests request, so an address taken from the request would show.
    config(['app.url' => 'https://ke.example']);

    // An empty public folder, so logo files dropped into the real one change nothing here.
    $this->publicFolder = storage_path('framework/testing/public-'.uniqid());
    File::makeDirectory($this->publicFolder.'/images', recursive: true);
    $this->app->usePublicPath($this->publicFolder);
});

afterEach(function () {
    File::deleteDirectory($this->publicFolder);
});

/**
 * The JSON-LD blocks of a page, keyed by their type.
 *
 * @return array<string, array<string, mixed>>
 */
function structuredData(string $html): array
{
    preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $html, $matches);

    return collect($matches[1])
        ->map(fn (string $json): array => json_decode($json, true, flags: JSON_THROW_ON_ERROR))
        ->keyBy('@type')
        ->all();
}

function metaContent(string $html, string $property): ?string
{
    preg_match('~<meta (?:property|name)="'.preg_quote($property, '~').'" content="([^"]*)">~', $html, $matches);

    return $matches[1] ?? null;
}

it('gives each page one canonical address on the configured domain', function (string $path, string $canonical) {
    Category::factory()->create(['slug' => 'ke-kho']);
    Product::factory()->published()->create(['slug' => 'ke-v']);
    Post::factory()->published()->create(['slug' => 'tin-moi']);
    Page::factory()->published()->create(['slug' => 'gioi-thieu']);

    $this->get($path)
        ->assertOk()
        ->assertSee('<link rel="canonical" href="https://ke.example'.$canonical.'">', false)
        ->assertSee('<meta property="og:url" content="https://ke.example'.$canonical.'">', false)
        ->assertDontSee('name="robots"', false);
})->with([
    'home' => ['/', '/'],
    'products, sorted and tracked' => ['/san-pham?sort=name&utm_source=x', '/san-pham'],
    'category' => ['/danh-muc/ke-kho?sort=name', '/danh-muc/ke-kho'],
    'product' => ['/san-pham/ke-v?fbclid=1', '/san-pham/ke-v'],
    'posts' => ['/tin-tuc', '/tin-tuc'],
    'post' => ['/tin-tuc/tin-moi', '/tin-tuc/tin-moi'],
    'contact about a product' => ['/lien-he?san-pham=ke-v', '/lien-he'],
    'page' => ['/gioi-thieu', '/gioi-thieu'],
]);

it('gives a later page of a list its own address and title', function (string $path) {
    $category = Category::factory()->create(['slug' => 'ke-kho']);
    Product::factory()->count(13)->published()->for($category)->create();
    Post::factory()->count(10)->published()->create();

    $this->get($path.'?page=2&sort=name')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="https://ke.example'.$path.'?page=2">', false)
        ->assertSee(' - Trang 2 - ', false)
        ->assertDontSee('name="robots"', false);

    $this->get($path.'?page=1')
        ->assertSee('<link rel="canonical" href="https://ke.example'.$path.'">', false)
        ->assertDontSee(' - Trang ', false);

    $this->get($path.'?page=9')->assertSee('<meta name="robots" content="noindex">', false);
})->with(['/san-pham', '/danh-muc/ke-kho', '/tin-tuc']);

it('keeps search results out of search engines', function (string $path) {
    Category::factory()->create(['slug' => 'ke-kho']);

    $this->get($path.'?q=kho')->assertSee('<meta name="robots" content="noindex, follow">', false);
})->with(['/san-pham', '/danh-muc/ke-kho']);

it('describes a product for social networks', function () {
    configureSite(['site_name' => 'Kệ Sắt']);
    Product::factory()->published()->create(['name' => 'Kệ V', 'slug' => 'ke-v', 'short_description' => 'Chịu tải 200kg']);

    $html = $this->get('/san-pham/ke-v')->assertOk()->getContent();

    expect(metaContent($html, 'og:type'))->toBe('product')
        ->and(metaContent($html, 'og:title'))->toBe('Kệ V')
        ->and(metaContent($html, 'og:description'))->toBe('Chịu tải 200kg')
        ->and(metaContent($html, 'og:site_name'))->toBe('Kệ Sắt')
        ->and(metaContent($html, 'og:locale'))->toBe('vi_VN')
        ->and(metaContent($html, 'og:image'))->toBeNull()
        ->and(metaContent($html, 'twitter:card'))->toBe('summary');
});

it('shares the picture chosen for it, else its own picture', function (string $kind, string $ownCollection, string $type) {
    $record = match ($kind) {
        'product' => Product::factory()->published()->create(),
        'post' => Post::factory()->published()->create(),
        'page' => Page::factory()->published()->create(),
    };
    $own = $record->addMedia(UploadedFile::fake()->image('own.jpg', 600, 400))->toMediaCollection($ownCollection);

    $html = $this->get($record->publicPath())->assertOk()->getContent();

    expect(metaContent($html, 'og:type'))->toBe($type)
        ->and(metaContent($html, 'og:image'))->toStartWith('http')->toEndWith($own->getUrl('share'))
        ->and(metaContent($html, 'twitter:card'))->toBe('summary_large_image');

    $chosen = $record->addMedia(UploadedFile::fake()->image('chosen.jpg', 600, 400))->toMediaCollection('og');

    expect(metaContent($this->get($record->publicPath())->getContent(), 'og:image'))->toEndWith($chosen->getUrl('share'));
})->with([
    'product' => ['product', 'images', 'product'],
    'post' => ['post', 'cover', 'article'],
    'page' => ['page', 'cover', 'website'],
]);

it('falls back to the picture of the site, then its logo', function () {
    file_put_contents($this->publicFolder.'/images/logo.png', 'logo');

    expect(metaContent($this->get('/')->assertOk()->getContent(), 'og:image'))->toBe('https://ke.example/images/logo.png');

    file_put_contents($this->publicFolder.'/images/og-default.jpg', 'picture');

    expect(metaContent($this->get('/')->getContent(), 'og:image'))->toBe('https://ke.example/images/og-default.jpg');
});

it('makes the shared copy a small JPG with white where the upload was clear', function () {
    $path = $this->publicFolder.'/clear.png';
    $image = imagecreatetruecolor(2000, 1000);
    imagesavealpha($image, true);
    imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
    imagepng($image, $path);

    $product = Product::factory()->create(['status' => PublishStatus::Draft]);
    $media = $product->addMedia($path)->toMediaCollection('images');

    [$width, $height, $format] = getimagesize($media->getPath('share'));
    $colour = imagecolorat(imagecreatefromjpeg($media->getPath('share')), 10, 10);

    expect([$width, $height, $format])->toBe([1200, 600, IMAGETYPE_JPEG])
        ->and($colour)->toBe(0xFFFFFF);

    $content = $product->addMedia(UploadedFile::fake()->image('inside.jpg'))->toMediaCollection('content');

    expect($content->hasGeneratedConversion('share'))->toBeFalse();
});

it('describes the shop on the home page, as a local business once it has an address', function () {
    configureSite(['site_name' => 'Kệ Sắt', 'hotline' => '0900000111', 'email' => 'ban@example.com']);

    expect(structuredData($this->get('/')->getContent()))->toBe(['Organization' => [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => 'Kệ Sắt',
        'url' => 'https://ke.example/',
        'telephone' => '0900000111',
        'email' => 'ban@example.com',
    ]]);

    configureSite(['address' => '12 Đường Số 3']);

    expect(structuredData($this->get('/')->getContent())['LocalBusiness']['address'])->toBe('12 Đường Số 3');
});

it('lists the breadcrumb for search engines and does not mark up products', function () {
    $category = Category::factory()->create(['name' => 'Kệ kho', 'slug' => 'ke-kho']);
    Product::factory()->published()->for($category)->create(['name' => 'Kệ V', 'slug' => 'ke-v']);

    $data = structuredData($this->get('/san-pham/ke-v')->assertOk()->getContent());

    expect(array_keys($data))->toBe(['BreadcrumbList'])
        ->and($data['BreadcrumbList']['itemListElement'])->toBe([
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Trang chủ', 'item' => 'https://ke.example/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Sản phẩm', 'item' => 'https://ke.example/san-pham'],
            ['@type' => 'ListItem', 'position' => 3, 'name' => 'Kệ kho', 'item' => 'https://ke.example/danh-muc/ke-kho'],
            ['@type' => 'ListItem', 'position' => 4, 'name' => 'Kệ V'],
        ]);
});

it('describes an article', function () {
    configureSite(['site_name' => 'Kệ Sắt']);
    $post = Post::factory()->published()->create(['title' => 'Chọn kệ', 'slug' => 'chon-ke']);
    $media = $post->addMedia(UploadedFile::fake()->image('cover.jpg', 600, 400))->toMediaCollection('cover');

    $article = structuredData($this->get('/tin-tuc/chon-ke')->assertOk()->getContent())['NewsArticle'];

    expect($article)
        ->headline->toBe('Chọn kệ')
        ->datePublished->toBe($post->published_at->toAtomString())
        ->dateModified->toBe($post->updated_at->toAtomString())
        ->mainEntityOfPage->toBe('https://ke.example/tin-tuc/chon-ke')
        ->publisher->toBe(['@type' => 'Organization', 'name' => 'Kệ Sắt', 'url' => 'https://ke.example/'])
        ->and($article['image'][0])->toEndWith($media->getUrl('share'));
});

it('does not let a name end the structured data early', function () {
    Product::factory()->published()->create(['name' => 'Kệ </script><script>alert(1)</script>', 'slug' => 'ke-v']);

    $html = $this->get('/san-pham/ke-v')->assertOk()->assertDontSee('<script>alert(1)', false)->getContent();

    expect(structuredData($html)['BreadcrumbList']['itemListElement'][3]['name'])->toBe('Kệ </script><script>alert(1)</script>');
});

it('loads pictures inside editor text only when scrolled to', function () {
    Product::factory()->published()->create(['slug' => 'ke-v', 'description' => '<p><img src="https://example.com/a.jpg" alt="Mẫu"></p>']);

    $this->get('/san-pham/ke-v')->assertOk()->assertSee('<img loading="lazy" ', false);
});
