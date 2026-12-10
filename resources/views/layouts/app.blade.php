<!DOCTYPE html>
<html lang="vi">
    <head>
        <x-site.head :title="$title ?? null" :description="$description ?? null" />
    </head>
    <body class="flex min-h-screen flex-col bg-white font-sans text-gray-900 antialiased">
        <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-60 focus:rounded-lg focus:bg-brand focus:px-4 focus:py-2 focus:text-white">
            Bỏ qua đến nội dung
        </a>

        <x-site.header />

        <main id="main" tabindex="-1" class="mx-auto w-full max-w-6xl flex-1 px-4 py-6">
            {{ $slot }}
        </main>

        <x-site.footer />
        <x-site.floating-contact />
    </body>
</html>
