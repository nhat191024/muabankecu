<?php

namespace Database\Seeders;

use App\Enums\PageType;
use App\Enums\PublishStatus;
use App\Models\Page;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    /**
     * Create the system pages, leaving existing ones untouched.
     */
    public function run(): void
    {
        $pages = [
            'home' => 'Trang chủ',
            'san-pham' => 'Sản phẩm',
            'tin-tuc' => 'Tin tức',
            'lien-he' => 'Liên hệ',
        ];

        foreach ($pages as $slug => $title) {
            Page::firstOrCreate(
                ['slug' => $slug],
                ['type' => PageType::System, 'title' => $title, 'status' => PublishStatus::Published],
            );
        }
    }
}
