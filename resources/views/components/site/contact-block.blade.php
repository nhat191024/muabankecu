<div {{ $attributes->merge(['class' => 'card']) }} data-size="sm">
    <header>
        <h2>Liên hệ mua hàng</h2>
    </header>

    <section class="flex flex-col gap-3">
        <x-site.contact-buttons />

        @if ($telUrl)
            <p>Hotline: <span class="font-semibold">{{ $hotline }}</span></p>
        @endif

        @if (filled($email))
            <p>Email: <a href="mailto:{{ $email }}" class="break-all underline underline-offset-4 hover:text-primary">{{ $email }}</a></p>
        @endif

        @if (filled($address))
            <p class="whitespace-pre-line">{{ $address }}</p>
        @endif
    </section>
</div>
