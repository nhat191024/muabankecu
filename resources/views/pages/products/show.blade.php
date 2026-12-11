<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Volt\Component;

new class extends Component
{
    #[Locked]
    public string $slug = '';

    public function mount(string $slug): void
    {
        $this->slug = $slug;
    }

    public function rendering(View $view): void
    {
        $product = Product::query()->published()->where('slug', $this->slug)->with('media')->firstOrFail();

        $view->with([
            'product' => $product,
            'categories' => Category::visibleTrailTo($product->category_id),
            'related' => $product->related(),
        ])
            ->title($product->seoTitle())
            ->layoutData(['description' => $product->seoDescription(), 'record' => $product, 'ogType' => 'product']);
    }
}; ?>

<div class="flex flex-col gap-4">
    @php
        $trail = [['label' => 'Sản phẩm', 'url' => route('products.index')]];

        foreach ($categories as $category) {
            $trail[] = ['label' => $category->name, 'url' => $category->publicPath()];
        }

        $trail[] = ['label' => $product->name];

        // The trail stops above a hidden category, so only link the product's own one when it ends there.
        $ownCategory = collect($categories)->firstWhere('id', $product->category_id);
    @endphp

    <div class="flex flex-col gap-4">
        <x-site.breadcrumb :items="$trail" />

        <div class="panel grid items-start gap-6 lg:grid-cols-2">
            <x-site.product-gallery :$product />

            <div class="flex min-w-0 flex-col gap-4">
                <div class="flex flex-col gap-2">
                    <h1 class="text-2xl font-bold">{{ $product->name }}</h1>
                    <p class="text-muted-foreground">Mã: {{ $product->code }}</p>

                    @if (filled($product->short_description))
                        <p class="whitespace-pre-line">{{ $product->short_description }}</p>
                    @endif

                    @if ($ownCategory)
                        <p>Danh mục: <a href="{{ $ownCategory->publicPath() }}" class="underline underline-offset-4 hover:text-primary">{{ $ownCategory->name }}</a></p>
                    @endif
                </div>

                <x-site.contact-block />

                <a href="{{ route('contact', ['san-pham' => $product->slug]) }}" class="btn h-11 px-4 text-base" data-variant="outline">Gửi yêu cầu tư vấn</a>
            </div>
        </div>
    </div>

    @if (filled($product->description))
        <section aria-labelledby="product-description" class="panel">
            <h2 id="product-description" class="text-xl font-bold">Mô tả chi tiết</h2>
            <x-site.rich-content :html="$product->renderRichContent('description')" class="mt-3" />
        </section>
    @endif

    @if ($related->isNotEmpty())
        <section aria-labelledby="related-products" class="panel">
            <h2 id="related-products" class="text-xl font-bold">Sản phẩm liên quan</h2>
            <ul class="mt-3 grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-4">
                @foreach ($related as $item)
                    <li wire:key="related-{{ $item->id }}">
                        <x-site.product-card :product="$item" heading="h3" />
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
