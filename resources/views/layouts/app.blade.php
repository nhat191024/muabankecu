<!DOCTYPE html>
<html lang="vi">
    <head>
        <x-site.head
            :title="$title ?? null"
            :description="$description ?? null"
            :page-number="$pageNumber ?? 1"
            :robots="$robots ?? null"
            :og-type="$ogType ?? 'website'"
            :record="$record ?? null"
            :is-error-page="$isErrorPage ?? false"
        />

        {{-- Livewire adds its files by itself only to a successful page, and the menus need its Alpine. --}}
        @if ($isErrorPage ?? false)
            @livewireStyles
        @endif
    </head>
    <body class="blueprint flex min-h-screen flex-col bg-muted font-sans antialiased">
        <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-60 focus:rounded-md focus:bg-primary focus:px-4 focus:py-2 focus:text-primary-foreground">
            Bỏ qua đến nội dung
        </a>

        {{-- Fills the empty sides of a very wide screen, behind everything else. --}}
        <x-site.rack-art class="fixed bottom-0 left-3 -z-10 hidden w-40 opacity-30 min-[96rem]:block" />
        <x-site.rack-art class="fixed right-3 bottom-0 -z-10 hidden w-40 -scale-x-100 opacity-30 min-[96rem]:block" />

        <x-site.header />

        <main id="main" tabindex="-1" class="mx-auto w-full max-w-6xl flex-1 px-4 py-4">
            {{ $slot }}
        </main>

        <x-site.footer />
        <x-site.floating-contact />

        @if ($isErrorPage ?? false)
            @livewireScripts
        @endif
    </body>
</html>
