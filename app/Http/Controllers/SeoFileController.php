<?php

namespace App\Http\Controllers;

use App\Enums\PageType;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Services\SiteUrl;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Response;

/**
 * The files search engines ask for. They are made on every request, so they are never out of date.
 */
class SeoFileController extends Controller
{
    public function sitemap(): Response
    {
        return response()
            ->view('sitemap', ['entries' => $this->entries()])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            '',
            'Sitemap: '.SiteUrl::to('/sitemap.xml'),
        ];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /**
     * Every address visitors can open.
     *
     * @return list<array{url: string, lastModified: string|null}>
     */
    private function entries(): array
    {
        $products = Product::query()->published()->orderBy('id')->get(['slug', 'updated_at']);
        $posts = Post::query()->published()->orderBy('id')->get(['slug', 'updated_at']);

        // A list page changes with what it lists, not only with its own text.
        $productsChanged = $products->max('updated_at');
        $postsChanged = $posts->max('updated_at');

        $entries = [
            $this->systemEntry('/', 'home', $productsChanged, $postsChanged),
            $this->systemEntry(route('products.index', absolute: false), 'san-pham', $productsChanged),
            $this->systemEntry(route('posts.index', absolute: false), 'tin-tuc', $postsChanged),
            $this->systemEntry(route('contact', absolute: false), 'lien-he'),
        ];

        $pages = Page::query()
            ->published()
            ->whereIn('type', [PageType::Static, PageType::Area])
            ->orderBy('id')
            ->get(['slug', 'type', 'updated_at']);

        foreach ([...$this->flatten(Category::visibleProductTree()), ...$products, ...$posts, ...$pages] as $record) {
            $entries[] = $this->entry((string) $record->publicPath(), $record->updated_at);
        }

        return $entries;
    }

    /**
     * @return array{url: string, lastModified: string|null}
     */
    private function systemEntry(string $path, string $slug, ?DateTimeInterface ...$alsoChanged): array
    {
        $dates = array_filter([Page::system($slug)->updated_at, ...$alsoChanged]);

        return $this->entry($path, $dates === [] ? null : max($dates));
    }

    /**
     * @return array{url: string, lastModified: string|null}
     */
    private function entry(string $path, ?DateTimeInterface $lastModified): array
    {
        return ['url' => SiteUrl::to($path), 'lastModified' => $lastModified?->format(DateTimeInterface::ATOM)];
    }

    /**
     * @param  Collection<int, Category>  $categories
     * @return list<Category>
     */
    private function flatten(Collection $categories): array
    {
        $flat = [];

        foreach ($categories as $category) {
            array_push($flat, $category, ...$this->flatten($category->children));
        }

        return $flat;
    }
}
