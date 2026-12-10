<?php

namespace App\Livewire;

use App\Enums\ContactMessageStatus;
use App\Enums\PageType;
use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use App\Services\Turnstile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Throwable;

use function Illuminate\Support\defer;

/**
 * The contact page and its form. What visitors type is personal data: it is stored
 * and mailed to the seller, and goes nowhere else.
 */
class ContactPageComponent extends SystemPageComponent
{
    /** Nobody fills the form in faster than this. */
    private const int MIN_SECONDS = 3;

    private const int MAX_ATTEMPTS = 5;

    private const int ATTEMPT_WINDOW_SECONDS = 600;

    private const int SOURCE_URL_LENGTH = 255;

    public string $fullName = '';

    public string $phone = '';

    public string $content = '';

    public bool $consent = false;

    /** A field people never see, so only a bot fills it in. */
    public string $website = '';

    public string $turnstileToken = '';

    public bool $sent = false;

    #[Locked]
    public ?int $productId = null;

    #[Locked]
    public string $sourceUrl = '';

    #[Locked]
    public int $openedAt = 0;

    protected function systemPageSlug(): string
    {
        return 'lien-he';
    }

    public function mount(): void
    {
        $slug = request()->query('san-pham');

        if (is_string($slug)) {
            $this->productId = Product::query()->published()->where('slug', $slug)->first()?->id;
        }

        $this->sourceUrl = $this->referringPage();
        $this->openedAt = now()->getTimestamp();
    }

    public function send(Turnstile $turnstile): void
    {
        $this->resetErrorBag();
        $this->sent = false;

        // A bot is told it worked, so that it does not try another way.
        if ($this->website !== '') {
            $this->clearForm();

            return;
        }

        $this->phone = (string) preg_replace('/[\s.\-]+/u', '', $this->phone);
        $this->validateForm();

        if (now()->getTimestamp() - $this->openedAt < self::MIN_SECONDS) {
            $this->refuse('Bạn gửi hơi nhanh. Vui lòng bấm gửi lại sau vài giây.');

            return;
        }

        $limitKey = 'contact:'.request()->ip();

        if (RateLimiter::tooManyAttempts($limitKey, self::MAX_ATTEMPTS)) {
            $this->refuse('Bạn đã gửi quá nhiều lần. Vui lòng thử lại sau ít phút.');

            return;
        }

        RateLimiter::hit($limitKey, self::ATTEMPT_WINDOW_SECONDS);

        if ($turnstile->siteKey() !== null) {
            $passed = $turnstile->passes($this->turnstileToken, request()->ip());

            // The token is spent either way, so the widget has to make a new one.
            $this->turnstileToken = '';
            $this->dispatch('turnstile-reset');

            if (! $passed) {
                $this->refuse('Chưa xác minh được bạn không phải robot. Vui lòng thử lại.');

                return;
            }
        }

        $message = ContactMessage::query()->create([
            // Looked up again: the product may be gone since the page was opened.
            'product_id' => $this->product()?->id,
            'full_name' => $this->fullName,
            'phone' => $this->phone,
            'content' => $this->content,
            'source_url' => $this->sourceUrl,
            'status' => ContactMessageStatus::New,
            'consented_at' => now(),
        ]);

        $this->notifySeller($message);
        $this->dispatch('contact-submitted');
        $this->clearForm();
    }

    /**
     * @return array<string, mixed>
     */
    public function with(): array
    {
        $privacyPage = Page::query()
            ->published()
            ->whereIn('type', [PageType::Static, PageType::Area])
            ->where('slug', 'chinh-sach-bao-mat')
            ->first();

        return [
            'product' => $this->product(),
            'siteName' => Setting::siteName(),
            'hotline' => Setting::valueOf('hotline'),
            'telUrl' => Setting::telUrl(),
            'mapUrl' => Setting::mapEmbedUrl(),
            'hasContactDetails' => Setting::hasContactDetails(),
            'privacyUrl' => $privacyPage?->publicPath(),
            'turnstileSiteKey' => app(Turnstile::class)->siteKey(),
        ];
    }

    private function validateForm(): void
    {
        $this->validate(
            [
                'fullName' => ['required', 'string', 'max:100'],
                'phone' => ['required', 'string', 'regex:/^(\+84|0)\d{8,10}$/D'],
                'content' => ['required', 'string', 'max:2000'],
                'consent' => ['accepted'],
            ],
            [
                'phone.regex' => 'Số điện thoại bắt đầu bằng 0 hoặc +84, ví dụ 0912 345 678.',
                'consent.accepted' => 'Bạn cần đồng ý để chúng tôi liên hệ lại.',
            ],
            [
                'fullName' => 'họ tên',
                'phone' => 'số điện thoại',
                'content' => 'nội dung',
            ],
        );
    }

    private function refuse(string $reason): void
    {
        $hotline = Setting::valueOf('hotline');

        $this->addError('form', filled($hotline) ? $reason.' Bạn cũng có thể gọi hotline '.$hotline.'.' : $reason);
    }

    private function clearForm(): void
    {
        $this->reset('fullName', 'phone', 'content', 'consent', 'website');
        $this->sent = true;
    }

    private function product(): ?Product
    {
        return $this->productId === null ? null : Product::query()->published()->find($this->productId);
    }

    /**
     * The page of this site the visitor came from, or the contact page itself.
     */
    private function referringPage(): string
    {
        $referer = (string) request()->headers->get('referer');

        $page = parse_url($referer, PHP_URL_HOST) === request()->getHost()
            ? $referer
            : route('contact', absolute: false);

        return mb_substr($page, 0, self::SOURCE_URL_LENGTH);
    }

    /**
     * Mail the seller once the visitor has their answer. The message is stored whatever happens here.
     */
    private function notifySeller(ContactMessage $message): void
    {
        $recipient = Setting::valueOf('notify_email');

        if (blank($recipient)) {
            return;
        }

        defer(function () use ($message, $recipient): void {
            try {
                Mail::to($recipient)->send(new ContactMessageReceived($message));
                $message->update(['notified_at' => now()]);
            } catch (Throwable $exception) {
                report($exception);
            }
        });
    }
}
