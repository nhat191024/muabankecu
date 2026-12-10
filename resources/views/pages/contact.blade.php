<?php

use App\Livewire\ContactPageComponent;

new class extends ContactPageComponent {}; ?>

<div>
    <x-site.breadcrumb :items="[['label' => $page->title]]" class="mb-4" />

    <h1 class="text-2xl font-bold">{{ $page->title }}</h1>

    @if (filled($page->content))
        <x-site.rich-content :html="$page->renderRichContent('content')" class="mt-3" />
    @endif

    @php($twoColumns = $hasContactDetails || $mapUrl)

    {{-- One column on a phone: details, form, map. --}}
    <div @class(['mt-6 grid items-start gap-6', 'lg:grid-cols-2 lg:grid-rows-[auto_1fr]' => $twoColumns])>
        <x-site.contact-block />

        <section @class(['card', 'lg:col-start-2 lg:row-span-2 lg:row-start-1' => $twoColumns, 'max-w-xl' => ! $twoColumns]) data-size="sm" aria-labelledby="contact-form-title">
            <header>
                <h2 id="contact-form-title">Gửi tin nhắn cho chúng tôi</h2>
            </header>

            <section class="flex flex-col gap-4">
                @if ($sent)
                    <div class="alert" role="status" x-init="$el.scrollIntoView({ block: 'nearest' })">
                        <h3>Đã gửi tin nhắn</h3>
                        <section>
                            <p>Chúng tôi sẽ liên hệ lại với bạn sớm.</p>
                            @if ($telUrl)
                                <p>Cần gấp, gọi <a href="{{ $telUrl }}" data-track="call" class="font-semibold">{{ $hotline }}</a>.</p>
                            @endif
                        </section>
                    </div>
                @endif

                <noscript>
                    <p class="alert">
                        Trình duyệt đang tắt JavaScript nên không gửi được biểu mẫu.
                        @if ($telUrl)
                            Vui lòng gọi <a href="{{ $telUrl }}" class="font-semibold underline">{{ $hotline }}</a>.
                        @endif
                    </p>
                </noscript>

                @if ($product)
                    <p>Bạn đang hỏi về: <span class="font-semibold">{{ $product->name }} ({{ $product->code }})</span></p>
                @endif

                {{-- The fields carry no name, so a browser without Livewire cannot put them in the address. --}}
                <form wire:submit="send" class="flex flex-col gap-4">
                    <div class="field" @error('fullName') data-invalid="true" @enderror>
                        <label for="contact-name">Họ tên</label>
                        <input id="contact-name" type="text" wire:model="fullName" maxlength="100" autocomplete="name" aria-required="true" class="h-11" @error('fullName') aria-invalid="true" aria-describedby="contact-name-error" @enderror>
                        @error('fullName') <p id="contact-name-error" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <div class="field" @error('phone') data-invalid="true" @enderror>
                        <label for="contact-phone">Số điện thoại</label>
                        <input id="contact-phone" type="tel" wire:model="phone" maxlength="20" autocomplete="tel" aria-required="true" class="h-11" @error('phone') aria-invalid="true" aria-describedby="contact-phone-error" @enderror>
                        @error('phone') <p id="contact-phone-error" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <div class="field" @error('content') data-invalid="true" @enderror>
                        <label for="contact-content">Nội dung</label>
                        <textarea id="contact-content" wire:model="content" rows="5" maxlength="2000" aria-required="true" @error('content') aria-invalid="true" aria-describedby="contact-content-error" @enderror></textarea>
                        @error('content') <p id="contact-content-error" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <div class="absolute -left-[9999px]" aria-hidden="true">
                        <label for="contact-extra">Để trống ô này</label>
                        <input id="contact-extra" type="text" wire:model="website" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="flex flex-col gap-1">
                        <div class="field" data-orientation="horizontal" @error('consent') data-invalid="true" @enderror>
                            <input id="contact-consent" type="checkbox" wire:model="consent" class="size-5" @error('consent') aria-invalid="true" aria-describedby="contact-consent-error" @enderror>
                            <label for="contact-consent" class="font-normal">
                                Tôi đồng ý cho {{ $siteName }} dùng thông tin này để liên hệ lại, theo
                                @if ($privacyUrl)
                                    <a href="{{ $privacyUrl }}" class="underline underline-offset-4 hover:text-primary">chính sách bảo mật</a>.
                                @else
                                    chính sách bảo mật.
                                @endif
                            </label>
                        </div>
                        @error('consent') <p id="contact-consent-error" role="alert" class="text-sm text-destructive">{{ $message }}</p> @enderror
                    </div>

                    @if ($turnstileSiteKey)
                        @assets
                            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit" defer></script>
                        @endassets

                        <div
                            wire:ignore
                            x-data="{
                                widget: null,
                                init() {
                                    if (! window.turnstile) {
                                        setTimeout(() => this.init(), 200)

                                        return
                                    }

                                    this.widget = window.turnstile.render(this.$el, {
                                        sitekey: @js($turnstileSiteKey),
                                        callback: (token) => this.$wire.set('turnstileToken', token, false),
                                        'expired-callback': () => {
                                            this.$wire.set('turnstileToken', '', false)
                                            window.turnstile.reset(this.widget)
                                        },
                                    })
                                },
                            }"
                            x-on:turnstile-reset.window="widget && window.turnstile.reset(widget)"
                        ></div>
                    @endif

                    @error('form')
                        <div class="alert" data-variant="destructive" role="alert">
                            <section>
                                <p>{{ $message }}</p>
                            </section>
                        </div>
                    @enderror

                    <button type="submit" class="btn h-11 px-4 text-base font-semibold" wire:loading.attr="disabled" wire:target="send">
                        <span wire:loading.remove wire:target="send">Gửi tin nhắn</span>
                        <span wire:loading wire:target="send">Đang gửi…</span>
                    </button>
                </form>
            </section>
        </section>

        @if ($mapUrl)
            <iframe
                src="{{ $mapUrl }}"
                title="Bản đồ đến {{ $siteName }}"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                allowfullscreen
                class="aspect-4/3 w-full rounded-xl border-0"
            ></iframe>
        @endif
    </div>
</div>
