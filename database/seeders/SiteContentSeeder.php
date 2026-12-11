<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class SiteContentSeeder extends Seeder
{
    /** The seller's number, for calls and for Zalo. */
    private const string PHONE = '0924418888';

    /**
     * The starting text and search engine descriptions of the system pages.
     *
     * @var array<string, array{title?: string, content?: string, meta_title: string, meta_description: string}>
     */
    private const array PAGES = [
        'home' => [
            'title' => 'Thu Mua - Thanh Lý Kệ Cũ Toàn Quốc',
            'content' => self::HOME_CONTENT,
            'meta_title' => 'Thanh lý kệ trung tải cũ giá rẻ toàn quốc',
            'meta_description' => 'Thu mua, thanh lý kệ trung tải, kệ selective, kệ pallet, kệ khuôn và kệ công nghiệp cũ giá rẻ trên toàn quốc. Hotline '.self::PHONE.'.',
        ],
        'san-pham' => [
            'meta_title' => 'Kệ trung tải, kệ pallet cũ thanh lý',
            'meta_description' => 'Kệ trung tải cũ, kệ selective, kệ pallet, kệ chứa hàng nặng và kệ công nghiệp đã qua sử dụng đang thanh lý. Xem mẫu và gọi để được báo giá.',
        ],
        'tin-tuc' => [
            'meta_title' => 'Kinh nghiệm mua và thanh lý kệ cũ',
            'meta_description' => 'Bài viết về cách chọn, kiểm tra và thanh lý kệ trung tải, kệ pallet, kệ để hàng công nghiệp đã qua sử dụng.',
        ],
        'lien-he' => [
            'meta_title' => 'Liên hệ thu mua, thanh lý kệ cũ',
            'meta_description' => 'Gọi hoặc gửi tin nhắn để mua kệ trung tải thanh lý hay bán lại kệ cũ. Nhận thu mua và thanh lý trên toàn quốc.',
        ],
    ];

    private const string HOME_CONTENT = <<<'HTML'
        <p><strong>muabankecu.com</strong> chuyên thu mua và thanh lý kệ cũ: kệ trung tải, kệ selective, kệ pallet và các loại kệ để hàng công nghiệp đã qua sử dụng.</p>
        <h3>Mua kệ trung tải thanh lý giá rẻ, phục vụ toàn quốc</h3>
        <blockquote><p>Thu mua tận nơi – Giá hợp lý – Toàn quốc</p></blockquote>
        <h2>Dịch vụ thu mua | Thanh lý kệ trung tải, kệ pallet cũ</h2>
        <p><strong>Thanh lý kệ trung tải</strong> là cách giúp kho, xưởng và cửa hàng thu lại vốn từ những bộ kệ không còn dùng đến. Chúng tôi nhận thu mua kệ trung tải, kệ selective, kệ pallet và kệ khuôn cũ, số lượng ít hay trọn kho.</p>
        <p>Bạn đang cần <strong>kệ trung tải cũ giá rẻ</strong>? Kệ đã qua sử dụng giúp tiết kiệm chi phí đầu tư kho mà vẫn đáp ứng nhu cầu lưu trữ hàng ngày. Gọi hoặc nhắn Zalo, gửi kích thước và tải trọng cần dùng để được tư vấn mẫu phù hợp.</p>
        <h2>Danh mục thu mua | Các loại kệ cũ mua bán, thanh lý</h2>
        <ul>
            <li><p>Thanh lý kệ trung tải</p></li>
            <li><p>Kệ trung tải cũ giá rẻ</p></li>
            <li><p>Mua kệ trung tải thanh lý</p></li>
            <li><p>Thanh lý kệ selective</p></li>
            <li><p>Thanh lý kệ pallet cũ</p></li>
            <li><p>Kệ chứa hàng nặng thanh lý</p></li>
            <li><p>Kệ để hàng công nghiệp cũ</p></li>
            <li><p>Thanh lý kệ khuôn cũ</p></li>
        </ul>
        <h2>Khu vực hoạt động | Toàn quốc</h2>
        <p>Chúng tôi nhận mua và bán kệ cũ trên <strong>toàn quốc</strong>. Thời gian xem hàng, tháo dỡ và vận chuyển được thống nhất theo địa điểm và số lượng kệ.</p>
        <h2>Cách làm việc | Bán lại kệ cũ qua ba bước</h2>
        <ol>
            <li><p>Gọi hoặc nhắn Zalo, gửi hình ảnh, kích thước và số lượng kệ.</p></li>
            <li><p>Hẹn xem hàng và nhận báo giá.</p></li>
            <li><p>Thống nhất giá, lịch tháo dỡ và vận chuyển.</p></li>
        </ol>
        HTML;

    /**
     * Fill in what is still empty. Anything written in the admin panel stays.
     */
    public function run(): void
    {
        foreach (self::PAGES as $slug => $values) {
            $page = Page::query()->where('slug', $slug)->first();

            if ($page === null) {
                continue;
            }

            // A title still at its default has not been written by anyone.
            if (isset($values['title']) && $page->title === Page::SYSTEM_PAGES[$slug]) {
                $page->title = $values['title'];
            }

            foreach (['content', 'meta_title', 'meta_description'] as $attribute) {
                if (isset($values[$attribute]) && blank($page->getAttribute($attribute))) {
                    $page->setAttribute($attribute, $values[$attribute]);
                }
            }

            $page->save();
        }

        foreach (['hotline', 'zalo_phone'] as $key) {
            $setting = Setting::query()->where('setting_key', $key)->first();

            if ($setting !== null && blank($setting->setting_value)) {
                $setting->update(['setting_value' => self::PHONE]);
            }
        }
    }
}
