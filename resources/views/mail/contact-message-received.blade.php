<!DOCTYPE html>
<html lang="vi">
    <head>
        <meta charset="utf-8">
        <title>Liên hệ mới từ website</title>
    </head>
    <body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.5;">
        <h1 style="font-size: 18px;">Liên hệ mới từ website</h1>

        <p><strong>Họ tên:</strong> {{ $contactMessage->full_name }}</p>
        <p><strong>Số điện thoại:</strong> <a href="tel:{{ $contactMessage->phone }}">{{ $contactMessage->phone }}</a></p>

        <p style="margin-bottom: 4px;"><strong>Nội dung:</strong></p>
        <div style="white-space: pre-wrap;">{{ $contactMessage->content }}</div>

        @if ($contactMessage->product)
            <p><strong>Sản phẩm:</strong> <a href="{{ url($contactMessage->product->publicPath()) }}">{{ $contactMessage->product->name }} ({{ $contactMessage->product->code }})</a></p>
        @endif

        @if ($contactMessage->source_url)
            <p><strong>Gửi từ trang:</strong> {{ url($contactMessage->source_url) }}</p>
        @endif

        <p><strong>Thời điểm:</strong> {{ $contactMessage->created_at?->format('d/m/Y H:i') }}</p>

        <p><a href="{{ $adminUrl }}">Xem trong trang quản trị</a></p>
    </body>
</html>
