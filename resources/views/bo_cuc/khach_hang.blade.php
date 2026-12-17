<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0B1120">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v=2">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <title>@yield('tieu_de', 'KT Shop - Điện thoại chính hãng & Bảo hành IMEI điện tử')</title>
    <meta name="description" content="@yield('mo_ta', 'Hệ thống bán lẻ điện thoại di động chính hãng KT Shop - Bảo hành kho IMEI điện tử minh bạch, thanh toán VietQR nhanh chóng, giao nhanh từ 2 giờ.')">
    <script>
        (function () {
            try {
                var t = localStorage.getItem('ktshop_theme');
                if (t !== 'dark' && t !== 'light') {
                    t = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                }
                document.documentElement.setAttribute('data-theme', t);
                document.documentElement.setAttribute('data-bs-theme', t);
            } catch (e) {}
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.2/src/regular/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.2/src/fill/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.2/src/duotone/style.css">
    <link rel="stylesheet" href="{{ asset('css/phong_cach.css') }}">
    <link rel="stylesheet" href="{{ asset('css/ktshop_theme.css') }}">
    @stack('styles')
</head>
<body>
    @include('thanh_phan.dau_trang')

    {{-- Thông báo session flash --}}
    @if(session('thanh_cong') || session('loi') || session('canh_bao'))
        <div class="khung-chinh khung-thong-bao-wrap">
            @if(session('thanh_cong'))
                <div class="thong-bao-flash thong-bao-thanh-cong" role="status">
                    <i class="ph-duotone ph-check-circle" aria-hidden="true"></i>
                    <span>{{ session('thanh_cong') }}</span>
                </div>
            @endif
            @if(session('canh_bao'))
                <div class="thong-bao-flash thong-bao-canh-bao" role="status">
                    <i class="ph-duotone ph-warning-circle" aria-hidden="true"></i>
                    <span>{{ session('canh_bao') }}</span>
                </div>
            @endif
            @if(session('loi'))
                <div class="thong-bao-flash thong-bao-loi" role="alert">
                    <i class="ph-duotone ph-x-circle" aria-hidden="true"></i>
                    <span>{{ session('loi') }}</span>
                </div>
            @endif
        </div>
    @endif

    <main>
        @yield('noi_dung')
    </main>

    {{-- Thanh So sánh nổi đáy màn hình + Popover tìm nhanh --}}
    @php
        $spSoSanhNoi = $soSanhHeader['san_pham'] ?? [];
        $hienThanhSoSanh = count($spSoSanhNoi) > 0 && !request()->is('so-sanh');
        $soSanhIdsCsv = collect($spSoSanhNoi)->pluck('product_id')->implode(',');
        $giaThamChieuSoSanh = (float) ($spSoSanhNoi[0]['bien_the_dang_chon']['gia_ban'] ?? 0);
    @endphp
    <div
        id="kt-thanh-so-sanh"
        class="thanh-so-sanh-noi {{ $hienThanhSoSanh ? 'hien' : '' }}"
        data-compare-ids="{{ $soSanhIdsCsv }}"
        data-compare-price="{{ $giaThamChieuSoSanh }}"
    >
        <div class="khung-chinh position-relative">
            <div id="kt-so-sanh-popover" class="so-sanh-popover" role="dialog" aria-label="Tìm nhanh điện thoại để so sánh" hidden>
                <div class="so-sanh-popover-head">
                    <div class="so-sanh-popover-input-wrap">
                        <i class="ph ph-magnifying-glass" aria-hidden="true"></i>
                        <input
                            type="search"
                            id="kt-so-sanh-tim-input"
                            placeholder="Nhập tên điện thoại cần so sánh..."
                            autocomplete="off"
                            aria-label="Nhập tên điện thoại cần so sánh"
                        >
                    </div>
                    <button type="button" class="so-sanh-popover-close" id="kt-dong-so-sanh-popover" aria-label="Đóng tìm kiếm so sánh">
                        <i class="ph ph-x" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="so-sanh-popover-sub" id="kt-so-sanh-popover-nhan">Gợi ý cùng tầm giá và nổi bật</div>
                <div class="so-sanh-popover-list" id="kt-so-sanh-goi-y-list"></div>
            </div>

            <div class="thanh-so-sanh-grid">
                @for($i = 0; $i < 3; $i++)
                    @if(isset($spSoSanhNoi[$i]))
                        @php $s = $spSoSanhNoi[$i]; @endphp
                        <div class="o-sp-so-sanh-noi">
                            <img src="{{ $s['anh_dai_dien'] }}" alt="{{ $s['ten'] }}">
                            <div class="o-sp-so-sanh-info">
                                <div class="o-sp-so-sanh-ten">{{ $s['ten'] }}</div>
                                <div class="o-sp-so-sanh-gia so-lieu">{{ \App\Helpers\DinhDangHelper::tienVnd($s['bien_the_dang_chon']['gia_ban'] ?? 0) }}</div>
                            </div>
                            <button type="button" class="xoa-nho" data-xoa-so-sanh="{{ $s['item_id'] }}" title="Xóa khỏi so sánh" aria-label="Xóa {{ $s['ten'] }}">
                                <i class="ph ph-x" aria-hidden="true"></i>
                            </button>
                        </div>
                    @else
                        <button type="button" class="o-sp-so-sanh-noi o-sp-so-sanh-trong" data-mo-tim-so-sanh="{{ $i + 1 }}">
                            <i class="ph ph-plus-circle" aria-hidden="true"></i>
                            <span>Thêm máy thứ {{ $i + 1 }}</span>
                        </button>
                    @endif
                @endfor
                <div class="thanh-so-sanh-hanh-dong">
                    <a href="{{ url('/so-sanh') }}" class="nut nut-xanh nut-nho">So sánh ngay ({{ count($spSoSanhNoi) }}/3)</a>
                    <button type="button" class="nut nut-vien nut-nho" id="kt-an-thanh-so-sanh">Thu gọn</button>
                </div>
            </div>
        </div>
    </div>

    @include('thanh_phan.chan_trang')
    @include('thanh_phan.bong_bong_lien_he')

    <div id="kt-toast-container"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/tien_ich.js') }}"></script>
    <script src="{{ asset('js/api_client.js') }}"></script>
    <script src="{{ asset('js/tuong_tac_chung.js') }}"></script>
    @stack('scripts')
</body>
</html>
