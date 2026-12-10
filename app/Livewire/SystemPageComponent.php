<?php

namespace App\Livewire;

use App\Models\Page;
use Illuminate\View\View;
use Livewire\Volt\Component;

/**
 * A full page component whose heading and meta tags come from a system page.
 */
abstract class SystemPageComponent extends Component
{
    abstract protected function systemPageSlug(): string;

    public function rendering(View $view): void
    {
        $page = Page::system($this->systemPageSlug());

        $view->with('page', $page)
            ->title($page->seoTitle())
            ->layoutData(['description' => $page->seoDescription(), 'record' => $page]);
    }
}
