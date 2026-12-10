<?php

use App\Enums\ContactMessageStatus;
use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

const MAP_URL = 'https://www.google.com/maps/embed?pb=abc';

beforeEach(function () {
    $this->withoutVite();
    $this->withoutDefer();
    Mail::fake();
    Http::preventStrayRequests();
});

/**
 * The form filled in correctly, some seconds after the page was opened.
 *
 * @param  array<string, mixed>  $fields
 */
function contactForm(array $fields = [], ?Testable $page = null): Testable
{
    $page ??= Livewire::test('contact');
    test()->travel(5)->seconds();

    return $page->set([
        'fullName' => 'Nguyễn Văn A',
        'phone' => '0912 345.678',
        'content' => 'Tôi cần mua kệ',
        'consent' => true,
        ...$fields,
    ]);
}

function turnstileKeys(): void
{
    config(['services.turnstile.site_key' => 'site-key', 'services.turnstile.secret_key' => 'secret-key']);
}

it('shows the contact details and the map when they are set', function () {
    configureSite([
        'hotline' => '0900000111',
        'zalo_phone' => '0900000222',
        'email' => 'lienhe@example.com',
        'address' => '12 Đường Số 3',
        'google_maps_embed' => MAP_URL,
    ]);

    $this->get('/lien-he')
        ->assertOk()
        ->assertSeeInOrder(['Liên hệ mua hàng', 'Gọi ngay', 'Nhắn Zalo', 'lienhe@example.com', '12 Đường Số 3', 'Gửi tin nhắn cho chúng tôi', '<iframe'], false)
        ->assertSee('src="'.MAP_URL.'"', false)
        ->assertSee('loading="lazy"', false)
        ->assertSee('referrerpolicy="no-referrer-when-downgrade"', false);
});

it('offers only the form when nothing is configured', function () {
    $this->get('/lien-he')
        ->assertOk()
        ->assertSee('wire:submit="send"', false)
        ->assertDontSee('Liên hệ mua hàng')
        ->assertDontSee('<iframe', false)
        ->assertDontSee('challenges.cloudflare.com', false)
        // Without a name, a browser without JavaScript sends nothing the visitor typed.
        ->assertDontSee(' name="fullName"', false)
        ->assertDontSee(' name="phone"', false);
});

it('frames only a Google Maps address', function () {
    configureSite(['google_maps_embed' => 'https://example.org/maps/embed?pb=abc']);

    $this->get('/lien-he')->assertDontSee('<iframe', false);
});

it('links the privacy policy once that page is published', function () {
    $this->get('/lien-he')
        ->assertSee('chính sách bảo mật.')
        ->assertDontSee('href="/chinh-sach-bao-mat"', false);

    Page::factory()->published()->create(['slug' => 'chinh-sach-bao-mat']);

    $this->get('/lien-he')->assertSee('href="/chinh-sach-bao-mat"', false);
});

it('stores a valid message, clears the form and says so', function () {
    configureSite(['hotline' => '0900000111']);
    $this->freezeSecond();

    contactForm()
        ->call('send')
        ->assertHasNoErrors()
        ->assertDispatched('contact-submitted')
        ->assertSet('fullName', '')
        ->assertSet('content', '')
        ->assertSee('Đã gửi tin nhắn')
        ->assertSee('Cần gấp, gọi');

    $message = ContactMessage::query()->sole();

    expect($message->only(['product_id', 'full_name', 'phone', 'content', 'source_url', 'status']))->toBe([
        'product_id' => null,
        'full_name' => 'Nguyễn Văn A',
        'phone' => '0912345678',
        'content' => 'Tôi cần mua kệ',
        'source_url' => '/lien-he',
        'status' => ContactMessageStatus::New,
    ])->and($message->consented_at->toDateTimeString())->toBe(now()->toDateTimeString());
});

it('accepts an international number written with separators', function () {
    contactForm(['phone' => '+84-912-345-678'])->call('send')->assertHasNoErrors();

    expect(ContactMessage::query()->sole()->phone)->toBe('+84912345678');
});

it('keeps the page of this site the visitor came from', function (string $referer, string $stored) {
    $page = Livewire::withHeaders(['referer' => str_replace('SITE', url('/'), $referer)])->test('contact');

    contactForm(page: $page)->call('send');

    expect(ContactMessage::query()->sole()->source_url)->toBe(str_replace('SITE', url('/'), $stored));
})->with([
    'a page here' => ['SITE/san-pham/ke-sat', 'SITE/san-pham/ke-sat'],
    'another site' => ['https://example.org/quang-cao', '/lien-he'],
]);

it('cuts a long referring address to the column size', function () {
    $page = Livewire::withHeaders(['referer' => url('/san-pham').'?q='.str_repeat('a', 400)])->test('contact');

    contactForm(page: $page)->call('send');

    expect(mb_strlen(ContactMessage::query()->sole()->source_url))->toBe(255);
});

it('refuses a field that is missing or wrong', function (string $field, mixed $value) {
    contactForm([$field => $value])
        ->call('send')
        ->assertHasErrors($field)
        ->assertSeeHtml('aria-invalid="true"');

    $this->assertDatabaseEmpty('contact_messages');
})->with([
    'no name' => ['fullName', ''],
    'name too long' => ['fullName', str_repeat('a', 101)],
    'no phone' => ['phone', ''],
    'phone too short' => ['phone', '0123'],
    'phone without leading zero' => ['phone', '912345678'],
    'phone with letters' => ['phone', '09123abc78'],
    'no content' => ['content', ''],
    'content too long' => ['content', str_repeat('a', 2001)],
    'no consent' => ['consent', false],
]);

it('records the published product the visitor asks about', function () {
    $product = Product::factory()->published()->create(['name' => 'Kệ V lỗ', 'code' => 'KV-100']);
    $page = Livewire::withQueryParams(['san-pham' => $product->slug])->test('contact');

    $page->assertSee('Bạn đang hỏi về:')->assertSee('Kệ V lỗ (KV-100)');
    contactForm(page: $page)->call('send');

    expect(ContactMessage::query()->sole()->product_id)->toBe($product->id);
});

it('ignores a product visitors cannot open', function (string $slug) {
    Product::factory()->create(['slug' => 'ban-nhap']);
    $page = Livewire::withQueryParams(['san-pham' => $slug])->test('contact');

    $page->assertDontSee('Bạn đang hỏi về:');
    contactForm(page: $page)->call('send');

    expect(ContactMessage::query()->sole()->product_id)->toBeNull();
})->with(['draft' => 'ban-nhap', 'unknown' => 'khong-co']);

it('does not fail on a product parameter that is not text', function () {
    $this->get('/lien-he?san-pham[]=a')->assertOk();
});

it('links the product page to an enquiry about it', function () {
    $product = Product::factory()->published()->create(['slug' => 'ke-sat']);

    $this->get('/san-pham/ke-sat')->assertSee('href="'.route('contact', ['san-pham' => 'ke-sat']).'"', false);
});

it('tells a bot it succeeded without storing or mailing anything', function () {
    configureSite(['notify_email' => 'ban@example.com']);

    contactForm(['website' => 'https://spam.example'])
        ->call('send')
        ->assertSee('Đã gửi tin nhắn')
        ->assertNotDispatched('contact-submitted');

    $this->assertDatabaseEmpty('contact_messages');
    Mail::assertNothingSent();
});

it('refuses a form sent right after the page opened', function () {
    $this->freezeSecond();

    Livewire::test('contact')
        ->set(['fullName' => 'A', 'phone' => '0912345678', 'content' => 'B', 'consent' => true])
        ->call('send')
        ->assertHasErrors('form')
        ->assertSee('hơi nhanh');

    $this->assertDatabaseEmpty('contact_messages');
});

it('refuses the sixth message from one address within ten minutes', function () {
    foreach (range(1, 5) as $attempt) {
        contactForm()->call('send')->assertHasNoErrors();
    }

    contactForm()->call('send')->assertHasErrors('form')->assertSee('quá nhiều lần');
    expect(ContactMessage::query()->count())->toBe(5);

    $this->travel(11)->minutes();
    contactForm()->call('send')->assertHasNoErrors();
});

it('draws the Turnstile widget and verifies its token when both keys are set', function () {
    turnstileKeys();
    Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);

    $this->get('/lien-he')->assertSee('https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit', false);

    contactForm(['turnstileToken' => 'token'])
        ->call('send')
        ->assertHasNoErrors()
        ->assertDispatched('turnstile-reset')
        ->assertSet('turnstileToken', '');

    Http::assertSent(fn ($request): bool => $request->url() === 'https://challenges.cloudflare.com/turnstile/v0/siteverify'
        && $request->data() === ['secret' => 'secret-key', 'response' => 'token', 'remoteip' => '127.0.0.1']);
    $this->assertDatabaseCount('contact_messages', 1);
});

it('stores nothing when Turnstile does not say yes', function (Closure $answer) {
    turnstileKeys();
    configureSite(['hotline' => '0900000111']);
    Http::fake(['challenges.cloudflare.com/*' => $answer()]);

    contactForm(['turnstileToken' => 'token'])
        ->call('send')
        ->assertHasErrors('form')
        ->assertSee('gọi hotline 0900000111')
        ->assertDispatched('turnstile-reset')
        ->assertSet('fullName', 'Nguyễn Văn A');

    $this->assertDatabaseEmpty('contact_messages');
})->with([
    'rejected' => fn () => fn () => Http::response(['success' => false]),
    'server error' => fn () => fn () => Http::response('', 500),
    'unreachable' => fn () => fn () => throw new ConnectionException('timed out'),
]);

it('does not ask Cloudflare about an empty token', function () {
    turnstileKeys();
    Http::fake();

    contactForm()->call('send')->assertHasErrors('form');

    Http::assertNothingSent();
});

it('does not call Turnstile without both keys', function () {
    config(['services.turnstile.site_key' => 'site-key']);
    Http::fake();

    contactForm()->call('send')->assertHasNoErrors();

    Http::assertNothingSent();
});

it('mails the seller and records when it did', function () {
    configureSite(['notify_email' => 'ban@example.com']);

    contactForm()->call('send');

    $message = ContactMessage::query()->sole();
    Mail::assertSent(ContactMessageReceived::class, fn (ContactMessageReceived $mail): bool => $mail->hasTo('ban@example.com')
        && $mail->contactMessage->is($message)
        && $mail->envelope()->subject === 'Liên hệ mới từ website');
    expect($message->notified_at)->not->toBeNull();
});

it('sends no mail without a recipient', function () {
    contactForm()->call('send')->assertHasNoErrors();

    Mail::assertNothingSent();
    expect(ContactMessage::query()->sole()->notified_at)->toBeNull();
});

it('keeps the message and reports success when the mail fails', function () {
    configureSite(['notify_email' => 'ban@example.com']);
    Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP down'));
    $this->withoutExceptionHandling()->withoutDefer();

    contactForm()->call('send')->assertHasNoErrors()->assertSee('Đã gửi tin nhắn');

    expect(ContactMessage::query()->sole()->notified_at)->toBeNull();
});

it('writes the message into the mail without turning input into markup', function () {
    $product = Product::factory()->published()->create(['name' => 'Kệ V lỗ', 'code' => 'KV-100', 'slug' => 'ke-v']);
    $message = ContactMessage::factory()->create([
        'full_name' => '<b>A</b>',
        'phone' => '0912345678',
        'content' => '<a href="https://example.org">bấm</a> [link](https://example.org)',
        'product_id' => $product->id,
        'source_url' => '/lien-he',
    ]);

    $html = (new ContactMessageReceived($message))->render();

    expect($html)
        ->toContain('href="tel:0912345678"')
        ->toContain('Kệ V lỗ (KV-100)')
        ->toContain(url('/lien-he'))
        ->toContain('/admin/contact-messages/'.$message->id)
        ->toContain('&lt;b&gt;A&lt;/b&gt;')
        ->toContain('[link](https://example.org)')
        ->not->toContain('<b>A</b>')
        ->not->toContain('<a href="https://example.org">');
});
