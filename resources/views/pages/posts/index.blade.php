<?php

use App\Livewire\SystemPageComponent;
use App\Models\Post;
use Illuminate\View\View;
use Livewire\WithPagination;

new class extends SystemPageComponent
{
    use WithPagination;

    private const int PER_PAGE = 9;

    protected function systemPageSlug(): string
    {
        return 'tin-tuc';
    }

    public function rendering(View $view): void
    {
        parent::rendering($view);

        $posts = Post::query()
            ->published()
            ->newest()
            ->with('media')
            ->paginate(self::PER_PAGE)
            // The default path is relative to the Livewire request once the component updates.
            ->withPath(route('posts.index'));

        $view->with('posts', $posts)->layoutData([
            'pageNumber' => $posts->currentPage(),
            'robots' => $posts->currentPage() > $posts->lastPage() ? 'noindex' : null,
        ]);
    }
}; ?>

<div>
    <x-site.breadcrumb :items="[['label' => $page->title]]" class="mb-4" />

    <h1 class="text-2xl font-bold">{{ $page->title }}</h1>

    @if ($posts->currentPage() === 1 && filled($page->content))
        <x-site.rich-content :html="$page->renderRichContent('content')" class="mt-3" />
    @endif

    <div data-results class="mt-4 flex scroll-mt-4 flex-col gap-4">
        @if ($posts->isEmpty())
            <div class="empty border">
                <header>
                    <h2>Chưa có bài viết nào</h2>
                </header>
            </div>
        @else
            <ul class="grid gap-3 sm:grid-cols-2 md:gap-4 lg:grid-cols-3" wire:loading.class="opacity-50">
                @foreach ($posts as $post)
                    <li wire:key="post-{{ $post->id }}">
                        <x-site.post-card :$post :lazy="$loop->index >= 3" />
                    </li>
                @endforeach
            </ul>
        @endif

        {{ $posts->onEachSide(1)->links('components.site.pagination', ['firstPageUrl' => route('posts.index')]) }}
    </div>
</div>
