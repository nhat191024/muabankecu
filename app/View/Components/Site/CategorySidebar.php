<?php

namespace App\View\Components\Site;

use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\Component;

/**
 * The product categories beside a page, on wide screens only: a phone has them in its menu.
 */
class CategorySidebar extends Component
{
    /** @var Collection<int, Category> */
    public Collection $categories;

    public function __construct()
    {
        $this->categories = Category::visibleProductTree();
    }

    public function shouldRender(): bool
    {
        return $this->categories->isNotEmpty();
    }

    public function render(): View
    {
        return view('components.site.category-sidebar');
    }
}
