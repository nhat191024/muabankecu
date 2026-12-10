@component('layouts.app', ['title' => 'Không tìm thấy trang', 'isErrorPage' => true])
    <div class="empty border">
        <header>
            <h1 class="text-2xl font-bold">Không tìm thấy trang</h1>
            <p>Trang này không còn hoặc đường dẫn chưa đúng. Bạn thử tìm sản phẩm bên dưới.</p>
        </header>
        <section class="flex w-full max-w-md flex-col gap-3">
            <x-site.search-form id="not-found-search" class="w-full" />

            <div class="flex flex-wrap justify-center gap-2">
                <a href="{{ route('home') }}" class="btn h-11 px-4">Về trang chủ</a>
                <a href="{{ route('products.index') }}" class="btn h-11 px-4" data-variant="outline">Xem sản phẩm</a>
            </div>
        </section>
    </div>
@endcomponent
