<?php

namespace App\Exceptions;

use App\Models\Category;
use RuntimeException;

class CategoryInUseException extends RuntimeException
{
    public function __construct(public readonly Category $category)
    {
        parent::__construct("Không thể xóa danh mục \"{$category->name}\" vì vẫn còn danh mục con, sản phẩm hoặc bài viết.");
    }
}
