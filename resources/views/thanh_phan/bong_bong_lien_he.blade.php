{{-- Bong bóng hỗ trợ tròn gọn (52px desktop / 48px mobile) --}}
@php
    $hotlineHienThi = (string) config('ktshop.hotline', '1800.1060');
    $hotlineSo = preg_replace('/\D+/', '', $hotlineHienThi) ?: '18001060';
@endphp

<div class="kt-chat-dock" id="kt-chat-dock">
    <div class="kt-chat-menu" id="kt-chat-menu" role="dialog" aria-label="Kênh hỗ trợ khách hàng" hidden>
        <div class="kt-chat-menu-head">
            <span>Hỗ trợ khách hàng</span>
            <button type="button" id="kt-chat-close" class="kt-chat-close-btn" aria-label="Đóng hộp hỗ trợ">
                <i class="ph ph-x" aria-hidden="true"></i>
            </button>
        </div>

        <a href="https://zalo.me/{{ $hotlineSo }}" target="_blank" rel="noopener noreferrer" class="kt-chat-item">
            <span class="kt-chat-ico kt-chat-ico-zalo" aria-hidden="true">
                <i class="ph-fill ph-chat-circle-text"></i>
            </span>
            <div class="kt-chat-item-body">
                <strong>Chat Zalo trực tuyến</strong>
                <small>Tư vấn chọn máy &amp; báo giá nhanh</small>
            </div>
        </a>

        <div class="kt-chat-item kt-chat-item-hotline">
            <a href="tel:{{ $hotlineSo }}" class="kt-chat-hotline-link">
                <span class="kt-chat-ico kt-chat-ico-phone" aria-hidden="true">
                    <i class="ph-duotone ph-phone-call"></i>
                </span>
                <div class="kt-chat-item-body">
                    <strong class="so-lieu">Gọi {{ $hotlineHienThi }}</strong>
                    <small>Miễn phí cước (8:00 – 22:00)</small>
                </div>
            </a>
            <button
                type="button"
                class="kt-chat-copy-btn"
                data-copy-hotline="{{ $hotlineSo }}"
                data-hotline-label="{{ $hotlineHienThi }}"
                title="Sao chép số Hotline"
                aria-label="Sao chép số Hotline {{ $hotlineHienThi }}"
            >
                <i class="ph ph-copy" aria-hidden="true"></i>
            </button>
        </div>

        <a href="{{ url('/bao-hanh') }}" class="kt-chat-item">
            <span class="kt-chat-ico kt-chat-ico-imei" aria-hidden="true">
                <i class="ph-duotone ph-shield-check"></i>
            </span>
            <div class="kt-chat-item-body">
                <strong>Tra cứu bảo hành IMEI</strong>
                <small>Kiểm tra hạn bảo hành điện tử 24/7</small>
            </div>
        </a>
    </div>

    <button
        type="button"
        class="kt-chat-fab"
        id="kt-chat-toggle"
        aria-expanded="false"
        aria-controls="kt-chat-menu"
        aria-label="Mở kênh hỗ trợ Zalo và Hotline"
        title="Hỗ trợ Zalo & Hotline"
    >
        <i class="ph-duotone ph-chat-circle-dots" aria-hidden="true"></i>
    </button>
</div>
