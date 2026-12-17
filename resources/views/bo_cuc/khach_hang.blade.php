<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('tieu_de', 'KT Shop - Điện thoại chính hãng giá tốt & Bảo hành IMEI chuẩn')</title>
    <meta name="description" content="@yield('mo_ta', 'Hệ thống bán lẻ điện thoại di động chính hãng KT Shop - Quản lý kho IMEI minh bạch, thanh toán payOS siêu tốc, giao nhanh 2 giờ.')">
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
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700;800&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.2/src/regular/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.2/src/fill/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.2/src/duotone/style.css">
    <link rel="stylesheet" href="{{ asset('css/phong_cach.css') }}">
    <link rel="stylesheet" href="{{ asset('css/ktshop_theme.css') }}">
    @stack('styles')
</head>
<body>
    {{-- Top App Bar dạng Native Mobile App (chỉ hiển thị <= 768px) --}}
    <header class="kt-mobile-topbar" aria-label="Thanh điều hướng di động">
        <a href="{{ url('/') }}" class="kt-mobile-logo" aria-label="KT Shop Trang chủ">
            <svg class="kt-mobile-logo-svg" viewBox="0 0 144 32" fill="none" role="img" aria-hidden="true">
                <rect x="0" y="2" width="28" height="28" rx="8" fill="#1E56F0"/>
                <rect x="8" y="6.5" width="12" height="19" rx="2.8" fill="#FFFFFF"/>
                <rect x="9.8" y="8.8" width="8.4" height="12.8" rx="1.2" fill="#0B1120"/>
                <circle cx="14" cy="23.5" r="1" fill="#0B1120"/>
                <path d="M11.6 15.3L13.3 17L16.7 13.4" stroke="#10B981" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                <text x="35" y="22.5" font-family="'Be Vietnam Pro', system-ui, sans-serif" font-weight="800" font-size="18.5" fill="currentColor" letter-spacing="-0.4">KT<tspan class="kt-mobile-logo-accent">.SHOP</tspan></text>
            </svg>
        </a>

        <button
            type="button"
            id="kt-mobile-search-trigger"
            class="kt-mobile-search-trigger"
            aria-label="Mở tìm kiếm điện thoại"
            aria-controls="kt-mobile-search-overlay"
            aria-expanded="false"
        >
            <i class="ph ph-magnifying-glass" aria-hidden="true"></i>
            <span>{{ request('tu_khoa') ? request('tu_khoa') : 'Tìm điện thoại...' }}</span>
        </button>

        <div class="kt-mobile-top-actions">
            <button
                type="button"
                class="kt-mobile-icon-btn js-kt-theme-toggle"
                title="Chuyển chế độ tối / sáng"
                aria-label="Chuyển đổi chế độ sáng tối"
            >
                <i class="ph ph-moon" aria-hidden="true"></i>
            </button>
            <a
                href="{{ url('/bao-hanh') }}"
                class="kt-mobile-icon-btn"
                title="Tra cứu bảo hành IMEI"
                aria-label="Tra cứu bảo hành IMEI"
            >
                <i class="ph ph-shield-check" aria-hidden="true"></i>
            </a>
        </div>
    </header>

    {{-- Full-Screen Mobile Search Overlay --}}
    <div
        id="kt-mobile-search-overlay"
        class="kt-mobile-search-overlay"
        role="dialog"
        aria-modal="true"
        aria-label="Tìm kiếm điện thoại"
        hidden
    >
        <div class="kt-mobile-search-head">
            <button type="button" id="kt-mobile-search-close" class="kt-mobile-icon-btn" aria-label="Đóng tìm kiếm">
                <i class="ph ph-arrow-left" aria-hidden="true"></i>
            </button>
            <form action="{{ url('/dien-thoai') }}" method="GET" id="kt-mobile-search-form" class="kt-mobile-search-form" autocomplete="off">
                <i class="ph ph-magnifying-glass kt-mobile-search-ico" aria-hidden="true"></i>
                <input
                    type="search"
                    id="kt-mobile-search-input"
                    name="tu_khoa"
                    value="{{ request('tu_khoa') }}"
                    placeholder="Nhập tên máy, hãng hoặc nhu cầu..."
                    aria-label="Nhập từ khóa tìm kiếm"
                >
                <button type="button" id="kt-mobile-search-clear" class="kt-mobile-search-clear" aria-label="Xóa từ khóa" hidden>
                    <i class="ph ph-x" aria-hidden="true"></i>
                </button>
            </form>
        </div>

        <div class="kt-mobile-search-body">
            <section id="kt-mobile-history-section" class="kt-mobile-search-section" hidden>
                <div class="kt-mobile-search-section-head">
                    <span>Lịch sử tìm kiếm</span>
                    <button type="button" id="kt-mobile-history-clear-all" class="kt-mobile-text-btn">Xóa tất cả</button>
                </div>
                <div id="kt-mobile-history-list" class="kt-mobile-history-list"></div>
            </section>

            <section id="kt-mobile-suggest-section" class="kt-mobile-search-section">
                <div class="kt-mobile-search-section-head">
                    <span>Gợi ý tìm kiếm nhanh</span>
                </div>
                <div class="kt-mobile-chip-list">
                    <button type="button" class="kt-mobile-chip" data-mobile-suggest="iPhone 16">iPhone 16</button>
                    <button type="button" class="kt-mobile-chip" data-mobile-suggest="Samsung S25">Samsung S25</button>
                    <button type="button" class="kt-mobile-chip" data-mobile-suggest="Xiaomi">Xiaomi</button>
                    <button type="button" class="kt-mobile-chip" data-mobile-suggest="OPPO">OPPO</button>
                    <button type="button" class="kt-mobile-chip" data-mobile-suggest="Pro Max">Pro Max</button>
                    <button type="button" class="kt-mobile-chip" data-mobile-suggest="Ultra">Ultra</button>
                    <button type="button" class="kt-mobile-chip" data-mobile-suggest="5G">Điện thoại 5G</button>
                </div>
            </section>

            <section id="kt-mobile-results-section" class="kt-mobile-search-section" hidden>
                <div class="kt-mobile-search-section-head">
                    <span id="kt-mobile-results-title">Kết quả gợi ý</span>
                </div>
                <div id="kt-mobile-search-results" class="kt-mobile-search-results"></div>
            </section>
        </div>
    </div>

    {{-- Thanh tiện ích đầu trang --}}
    <div class="thanh-thong-bao-top">
        <div class="khung-chinh">
            <div class="top-bar-cam-ket">
                @include('thanh_phan.bieu_tuong', ['ten' => 'zap', 'size' => 14, 'class' => 'top-bar-icon'])
                <span><strong>KT Shop Chính Hãng</strong> — 100% nguyên seal có IMEI điện tử • 1 đổi 1 trong 30 ngày • Giao nhanh từ 2 giờ</span>
            </div>
            <div class="top-bar-lien-he">
                <span>Hotline: <strong class="so-lieu">{{ config('ktshop.hotline', '1800.1060') }}</strong> (8:00 – 22:00)</span>
                <span class="top-bar-sep" aria-hidden="true">|</span>
                <a href="{{ url('/don-hang') }}" class="top-bar-link">Đơn hàng của tôi</a>
                <span class="top-bar-sep" aria-hidden="true">|</span>
                <a href="{{ url('/bao-hanh') }}" class="top-bar-link">Tra bảo hành IMEI</a>
            </div>
        </div>
    </div>

    {{-- Header chính 2 tầng xanh công nghệ --}}
    <header class="header-ktshop">
        <div class="khung-chinh">
            <div class="header-tren">
                <a href="{{ url('/') }}" class="logo-link" aria-label="KT Shop Trang chủ">
                    <img src="{{ asset('hinh_anh/bieu_tuong/logo-ktshop.png') }}" alt="KT Shop">
                </a>

                <div class="o-tim-kiem-wrap">
                    <form action="{{ url('/dien-thoai') }}" method="GET" class="o-tim-kiem-form" autocomplete="off">
                        <input
                            type="search"
                            id="kt-header-search"
                            name="tu_khoa"
                            value="{{ request('tu_khoa') }}"
                            placeholder="Bạn tìm điện thoại gì? (iPhone 16, S25 Ultra, Xiaomi...)"
                            aria-label="Tìm kiếm điện thoại"
                        >
                        <button type="submit" aria-label="Tìm kiếm">
                            @include('thanh_phan.bieu_tuong', ['ten' => 'search', 'size' => 16])
                            <span>Tìm</span>
                        </button>
                    </form>
                    <div id="kt-search-dropdown" class="goi-y-tim-kiem"></div>
                </div>

                <div class="nhom-hanh-dong-header" role="toolbar" aria-label="Tiện ích nhanh">
                    <button
                        type="button"
                        class="nut-header-icon js-kt-theme-toggle"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        title="Chuyển chế độ tối / sáng"
                        aria-label="Chuyển đổi chế độ sáng tối"
                    >
                        <i class="ph ph-moon" aria-hidden="true"></i>
                    </button>

                    <a
                        href="{{ url('/so-sanh') }}"
                        class="nut-header-icon"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        title="So sánh điện thoại"
                        aria-label="So sánh điện thoại"
                    >
                        <i class="ph ph-scales" aria-hidden="true"></i>
                        <span class="icon-micro-badge la-cobalt" id="kt-compare-count" data-compare-badge>{{ $soSanhHeader['so_luong'] ?? 0 }}</span>
                    </a>

                    <a
                        href="{{ url('/bao-hanh') }}"
                        class="nut-header-icon"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        title="Tra cứu bảo hành IMEI"
                        aria-label="Tra cứu bảo hành IMEI"
                    >
                        <i class="ph ph-shield-check" aria-hidden="true"></i>
                    </a>

                    <a
                        href="{{ auth()->check() ? url('/tai-khoan#yeu-thich') : url('/dang-nhap') }}"
                        class="nut-header-icon"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        title="Sản phẩm yêu thích"
                        aria-label="Sản phẩm yêu thích"
                    >
                        <i class="ph ph-heart" aria-hidden="true"></i>
                        <span class="icon-micro-badge" data-wishlist-badge>{{ $soLuongYeuThich ?? 0 }}</span>
                    </a>

                    <a
                        href="{{ url('/gio-hang') }}"
                        class="nut-header-icon la-gio"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        title="Giỏ hàng"
                        aria-label="Giỏ hàng"
                    >
                        <i class="ph ph-shopping-cart-simple" aria-hidden="true"></i>
                        <span class="icon-micro-badge" data-cart-badge>{{ $soLuongGioHang ?? 0 }}</span>
                    </a>

                    @auth
                        @if(auth()->user()->laQuanTri())
                            <a
                                href="{{ url('/quan-tri') }}"
                                class="nut-header-icon la-quan-tri"
                                data-bs-toggle="tooltip"
                                data-bs-placement="bottom"
                                title="Bảng điều khiển Quản trị"
                                aria-label="Bảng điều khiển Quản trị"
                            >
                                <i class="ph ph-gear-six" aria-hidden="true"></i>
                            </a>
                        @endif
                        <a
                            href="{{ url('/tai-khoan') }}"
                            class="nut-header-icon"
                            data-bs-toggle="tooltip"
                            data-bs-placement="bottom"
                            title="Tài khoản: {{ auth()->user()->full_name }}"
                            aria-label="Tài khoản của tôi"
                        >
                            <i class="ph ph-user" aria-hidden="true"></i>
                            <span class="icon-online-dot" aria-hidden="true"></span>
                        </a>
                    @else
                        <a
                            href="{{ url('/dang-nhap') }}"
                            class="nut-header-icon"
                            data-bs-toggle="tooltip"
                            data-bs-placement="bottom"
                            title="Đăng nhập tài khoản"
                            aria-label="Đăng nhập tài khoản"
                        >
                            <i class="ph ph-user" aria-hidden="true"></i>
                        </a>
                    @endauth
                </div>
            </div>
        </div>

        {{-- Thanh danh mục ngang tầng 2 + Mega Menu thu gọn --}}
        <nav class="nav-danh-muc" aria-label="Danh mục sản phẩm">
            <div class="khung-chinh position-relative">
                <div class="nav-danh-muc-list">
                    <button
                        type="button"
                        id="kt-mega-trigger"
                        class="kt-mega-trigger"
                        aria-expanded="false"
                        aria-controls="kt-mega-panel"
                    >
                        <i class="ph-duotone ph-squares-four" aria-hidden="true"></i>
                        <span>Danh mục</span>
                        <i class="ph ph-caret-down" style="font-size:13px" aria-hidden="true"></i>
                    </button>

                    <a href="{{ url('/dien-thoai') }}" class="nav-danh-muc-link {{ request()->is('dien-thoai') && !request()->boolean('giam_gia') ? 'active' : '' }}">
                        @include('thanh_phan.bieu_tuong', ['ten' => 'phone', 'size' => 15])
                        <span>Tất cả điện thoại</span>
                    </a>
                    @foreach(($danhMucMenu ?? collect())->take(4) as $dm)
                        <a href="{{ url('/danh-muc/'.$dm->slug) }}" class="nav-danh-muc-link {{ request()->is('danh-muc/'.$dm->slug) ? 'active' : '' }}">
                            <span>{{ $dm->name }}</span>
                        </a>
                    @endforeach
                    <a href="{{ url('/dien-thoai?giam_gia=1&sap_xep=giam_sau') }}" class="nav-danh-muc-link nav-link-gia-soc {{ request()->boolean('giam_gia') ? 'active' : '' }}">
                        @include('thanh_phan.bieu_tuong', ['ten' => 'flame', 'size' => 15])
                        <span>Giá sốc hôm nay</span>
                    </a>
                    <a href="{{ url('/don-hang') }}" class="nav-danh-muc-link {{ request()->is('don-hang*') ? 'active' : '' }}">
                        @include('thanh_phan.bieu_tuong', ['ten' => 'box', 'size' => 15])
                        <span>Đơn hàng của tôi</span>
                    </a>
                </div>

                {{-- Panel Mega Menu đặt ngoài .nav-danh-muc-list để không bao giờ bị cắt overflow --}}
                <div id="kt-mega-panel" class="kt-mega-panel" hidden>
                    <div class="kt-mega-grid">
                        <div>
                            <div class="kt-mega-col-title">
                                <i class="ph-duotone ph-device-mobile" aria-hidden="true"></i>
                                <span>Danh mục điện thoại</span>
                            </div>
                            <ul class="kt-mega-list">
                                <li><a href="{{ url('/dien-thoai') }}" class="kt-mega-link"><span>Tất cả điện thoại</span><i class="ph ph-caret-right" aria-hidden="true"></i></a></li>
                                @foreach(($danhMucMenu ?? collect()) as $dm)
                                    <li><a href="{{ url('/danh-muc/'.$dm->slug) }}" class="kt-mega-link"><span>{{ $dm->name }}</span><i class="ph ph-caret-right" aria-hidden="true"></i></a></li>
                                @endforeach
                            </ul>
                        </div>

                        <div>
                            <div class="kt-mega-col-title">
                                <i class="ph-duotone ph-seal-check" aria-hidden="true"></i>
                                <span>Thương hiệu chính hãng</span>
                            </div>
                            <div class="kt-mega-brands">
                                @foreach(($thuongHieuMenu ?? collect())->take(8) as $th)
                                    <a href="{{ url('/thuong-hieu/'.$th->slug) }}" class="kt-mega-brand-item" title="Điện thoại {{ $th->name }}">
                                        @include('thanh_phan.logo_thuong_hieu', ['slug' => $th->slug, 'ten' => $th->name])
                                    </a>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <div class="kt-mega-col-title">
                                <i class="ph-duotone ph-tag" aria-hidden="true"></i>
                                <span>Chọn theo mức giá</span>
                            </div>
                            <ul class="kt-mega-list">
                                <li><a href="{{ url('/dien-thoai?gia_tu=0&gia_den=5000000') }}" class="kt-mega-link"><span>Dưới 5 triệu</span></a></li>
                                <li><a href="{{ url('/dien-thoai?gia_tu=5000000&gia_den=10000000') }}" class="kt-mega-link"><span>Từ 5 – 10 triệu</span></a></li>
                                <li><a href="{{ url('/dien-thoai?gia_tu=10000000&gia_den=20000000') }}" class="kt-mega-link"><span>Từ 10 – 20 triệu</span></a></li>
                                <li><a href="{{ url('/dien-thoai?gia_tu=20000000&gia_den=30000000') }}" class="kt-mega-link"><span>Từ 20 – 30 triệu</span></a></li>
                                <li><a href="{{ url('/dien-thoai?gia_tu=30000000') }}" class="kt-mega-link"><span>Trên 30 triệu (Cao cấp)</span></a></li>
                            </ul>
                        </div>

                        <div>
                            <div class="kt-mega-col-title">
                                <i class="ph-duotone ph-lightning" aria-hidden="true"></i>
                                <span>Nhu cầu &amp; Tiện ích</span>
                            </div>
                            <ul class="kt-mega-list">
                                <li><a href="{{ url('/dien-thoai?tinh_nang=choi-game-cau-hinh-cao') }}" class="kt-mega-link"><span>Chơi game cấu hình cao</span></a></li>
                                <li><a href="{{ url('/dien-thoai?tinh_nang=chup-anh-quay-phim-dep') }}" class="kt-mega-link"><span>Chụp ảnh &amp; Quay phim đẹp</span></a></li>
                                <li><a href="{{ url('/dien-thoai?tinh_nang=pin-trau') }}" class="kt-mega-link"><span>Pin trâu sạc nhanh</span></a></li>
                                <li><a href="{{ url('/so-sanh') }}" class="kt-mega-link"><span>So sánh 2–3 điện thoại</span></a></li>
                                <li><a href="{{ url('/bao-hanh') }}" class="kt-mega-link"><span>Tra cứu bảo hành IMEI</span></a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </nav>
    </header>

    {{-- Thông báo session flash --}}
    @if(session('thanh_cong') || session('loi'))
        <div class="khung-chinh khung-thong-bao-wrap">
            @if(session('thanh_cong'))
                <div class="thong-bao-flash thong-bao-thanh-cong" role="status">
                    @include('thanh_phan.bieu_tuong', ['ten' => 'check', 'size' => 18])
                    <span>{{ session('thanh_cong') }}</span>
                </div>
            @endif
            @if(session('loi'))
                <div class="thong-bao-flash thong-bao-loi" role="alert">
                    @include('thanh_phan.bieu_tuong', ['ten' => 'x', 'size' => 18])
                    <span>{{ session('loi') }}</span>
                </div>
            @endif
        </div>
    @endif

    <main>
        @yield('noi_dung')
    </main>

    {{-- Thanh So sánh nổi đáy màn hình + Popover Tìm kiếm nhanh --}}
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
            {{-- Popover tìm nhanh điện thoại khi bấm "+ Thêm máy thứ 2/3" --}}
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
                                @include('thanh_phan.bieu_tuong', ['ten' => 'x', 'size' => 14])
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

    {{-- Footer hệ thống xanh công nghệ + Mạng xã hội --}}
    <footer class="footer-ktshop">
        <div class="khung-chinh">
            <div class="footer-grid">
                <div>
                    <img src="{{ asset('hinh_anh/bieu_tuong/logo-ktshop.png') }}" alt="KT Shop" class="footer-logo">
                    <p class="footer-mo-ta">
                        Hệ thống bán lẻ điện thoại di động chính hãng và quản lý bảo hành kho IMEI điện tử minh bạch hàng đầu Việt Nam.
                    </p>
                    <p class="footer-dia-chi"><strong>Địa chỉ:</strong> {{ config('ktshop.dia_chi') }}</p>

                    <div class="footer-social-wrap">
                        <div class="footer-social-label">Kết nối với KT Shop</div>
                        <div class="footer-social-list">
                            <a href="https://facebook.com" target="_blank" rel="noopener noreferrer" class="footer-social-btn social-fb" aria-label="Facebook KT Shop" title="Facebook">
                                <i class="ph-fill ph-facebook-logo" aria-hidden="true"></i>
                            </a>
                            <a href="https://youtube.com" target="_blank" rel="noopener noreferrer" class="footer-social-btn social-yt" aria-label="YouTube KT Shop" title="YouTube">
                                <i class="ph-fill ph-youtube-logo" aria-hidden="true"></i>
                            </a>
                            <a href="https://tiktok.com" target="_blank" rel="noopener noreferrer" class="footer-social-btn social-tt" aria-label="TikTok KT Shop" title="TikTok">
                                <i class="ph-fill ph-tiktok-logo" aria-hidden="true"></i>
                            </a>
                            <a href="https://zalo.me" target="_blank" rel="noopener noreferrer" class="footer-social-btn social-zl" aria-label="Zalo KT Shop" title="Zalo">
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" aria-hidden="true">
                                    <path d="M5.2 7.5h7.6l-7.2 8.8h7.5" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"/>
                                    <circle cx="17.5" cy="14.2" r="2.3" stroke="currentColor" stroke-width="2"/>
                                </svg>
                            </a>
                            <a href="https://instagram.com" target="_blank" rel="noopener noreferrer" class="footer-social-btn social-ig" aria-label="Instagram KT Shop" title="Instagram">
                                <i class="ph-fill ph-instagram-logo" aria-hidden="true"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <div>
                    <h4>Tổng đài hỗ trợ miễn phí</h4>
                    <ul>
                        <li>Gọi mua hàng: <strong class="so-lieu">{{ config('ktshop.hotline') }}</strong> (8:00 – 22:00)</li>
                        <li>Bảo hành &amp; IMEI: <strong class="so-lieu">1800.1064</strong> (8:00 – 21:00)</li>
                        <li>Email CSKH: <strong>{{ config('ktshop.email_ho_tro') }}</strong></li>
                        <li>
                            <a href="{{ url('/bao-hanh') }}" class="footer-link-ico">
                                @include('thanh_phan.bieu_tuong', ['ten' => 'shield', 'size' => 14])
                                <span>Tra cứu bảo hành điện tử IMEI</span>
                            </a>
                        </li>
                    </ul>
                </div>
                <div>
                    <h4>Thông tin &amp; Chính sách</h4>
                    <ul>
                        <li><a href="{{ url('/dien-thoai') }}">Danh mục điện thoại 5G</a></li>
                        <li><a href="{{ url('/so-sanh') }}">So sánh thông số 2–3 máy</a></li>
                        <li><a href="{{ url('/don-hang') }}">Theo dõi tình trạng đơn hàng</a></li>
                        <li>Chính sách 1 đổi 1 trong 30 ngày</li>
                        <li>Thanh toán VietQR PayOS xác nhận tức thì</li>
                    </ul>
                </div>
                <div>
                    <h4>Thương hiệu nổi bật</h4>
                    <div class="footer-thuong-hieu-list">
                        @foreach(($thuongHieuMenu ?? collect())->take(8) as $th)
                            <a href="{{ url('/thuong-hieu/'.$th->slug) }}" class="footer-thuong-hieu-tag">{{ $th->name }}</a>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="footer-ban-quyen">
                © 2026 KT Shop. Bảo lưu mọi quyền. Hệ thống bán lẻ điện thoại chính hãng &amp; bảo hành điện tử IMEI.
            </div>
        </div>
    </footer>

    {{-- Bong bóng hỗ trợ Zalo / Hotline / Tra bảo hành IMEI --}}
    <div class="kt-chat-dock" id="kt-chat-dock">
        <div class="kt-chat-menu" id="kt-chat-menu" hidden>
            <div class="kt-chat-menu-head">
                <span>Hỗ trợ khách hàng KT Shop</span>
                <button type="button" id="kt-chat-close" class="btn-close" style="font-size:10px" aria-label="Đóng hộp hỗ trợ"></button>
            </div>
            <a href="https://zalo.me/{{ preg_replace('/\D+/', '', (string) config('ktshop.hotline', '18001060')) }}" target="_blank" rel="noopener noreferrer" class="kt-chat-item">
                <span class="kt-chat-ico kt-chat-ico-zalo" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none">
                        <path d="M5.2 7.5h7.6l-7.2 8.8h7.5" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"/>
                        <circle cx="17.5" cy="14.2" r="2.3" stroke="currentColor" stroke-width="2"/>
                    </svg>
                </span>
                <div>
                    <strong>Chat Zalo trực tuyến</strong>
                    <small>Tư vấn chọn máy &amp; báo giá nhanh</small>
                </div>
            </a>
            <a href="tel:{{ preg_replace('/\D+/', '', (string) config('ktshop.hotline', '18001060')) }}" class="kt-chat-item">
                <span class="kt-chat-ico kt-chat-ico-phone"><i class="ph-duotone ph-phone-call" aria-hidden="true"></i></span>
                <div>
                    <strong class="so-lieu">Gọi {{ config('ktshop.hotline', '1800.1060') }}</strong>
                    <small>Miễn phí cước (8:00 – 22:00)</small>
                </div>
            </a>
            <a href="{{ url('/bao-hanh') }}" class="kt-chat-item">
                <span class="kt-chat-ico kt-chat-ico-imei"><i class="ph-duotone ph-shield-check" aria-hidden="true"></i></span>
                <div>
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
        >
            <i class="ph-duotone ph-chat-circle-dots" aria-hidden="true"></i>
            <span>Chat Zalo · Hotline</span>
        </button>
    </div>

    {{-- Mobile Bottom Sheet Danh mục & Thương hiệu (<= 768px) --}}
    <div id="kt-mobile-sheet-backdrop" class="kt-mobile-sheet-backdrop" hidden></div>
    <aside
        id="kt-mobile-category-sheet"
        class="kt-mobile-category-sheet"
        role="dialog"
        aria-modal="true"
        aria-label="Danh mục và thương hiệu"
        hidden
    >
        <div class="kt-mobile-sheet-handle" aria-hidden="true"></div>
        <div class="kt-mobile-sheet-head">
            <h2>Danh mục &amp; Thương hiệu</h2>
            <button type="button" id="kt-mobile-sheet-close" class="kt-mobile-icon-btn" aria-label="Đóng danh mục">
                <i class="ph ph-x" aria-hidden="true"></i>
            </button>
        </div>
        <div class="kt-mobile-sheet-body">
            <div class="kt-mobile-sheet-group">
                <div class="kt-mobile-sheet-title">Lối tắt nhanh</div>
                <div class="kt-mobile-quick-grid">
                    <a href="{{ url('/dien-thoai') }}" class="kt-mobile-quick-card">
                        <i class="ph ph-device-mobile" aria-hidden="true"></i>
                        <span>Tất cả máy</span>
                    </a>
                    <a href="{{ url('/dien-thoai?giam_gia=1&sap_xep=giam_sau') }}" class="kt-mobile-quick-card is-hot">
                        <i class="ph ph-flame" aria-hidden="true"></i>
                        <span>Giá sốc hôm nay</span>
                    </a>
                    <a href="{{ url('/don-hang') }}" class="kt-mobile-quick-card">
                        <i class="ph ph-package" aria-hidden="true"></i>
                        <span>Đơn hàng</span>
                    </a>
                    <a href="{{ auth()->check() ? url('/tai-khoan#yeu-thich') : url('/dang-nhap') }}" class="kt-mobile-quick-card">
                        <i class="ph ph-heart" aria-hidden="true"></i>
                        <span>Yêu thích</span>
                    </a>
                    <a href="{{ url('/bao-hanh') }}" class="kt-mobile-quick-card">
                        <i class="ph ph-shield-check" aria-hidden="true"></i>
                        <span>Bảo hành IMEI</span>
                    </a>
                    @auth
                        @if(auth()->user()->laQuanTri())
                            <a href="{{ url('/quan-tri') }}" class="kt-mobile-quick-card is-admin">
                                <i class="ph ph-gear-six" aria-hidden="true"></i>
                                <span>Quản trị</span>
                            </a>
                        @endif
                    @endauth
                </div>
            </div>

            <div class="kt-mobile-sheet-group">
                <div class="kt-mobile-sheet-title">Danh mục điện thoại</div>
                <div class="kt-mobile-cat-pills">
                    @foreach(($danhMucMenu ?? collect()) as $dm)
                        <a href="{{ url('/danh-muc/'.$dm->slug) }}" class="kt-mobile-cat-pill {{ request()->is('danh-muc/'.$dm->slug) ? 'active' : '' }}">
                            <span>{{ $dm->name }}</span>
                            <i class="ph ph-caret-right" aria-hidden="true"></i>
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="kt-mobile-sheet-group">
                <div class="kt-mobile-sheet-title">Hãng điện thoại chính hãng</div>
                <div class="kt-mobile-brand-grid">
                    @foreach(($thuongHieuMenu ?? collect())->take(8) as $th)
                        <a href="{{ url('/thuong-hieu/'.$th->slug) }}" class="kt-mobile-brand-tile" title="Điện thoại {{ $th->name }}">
                            @include('thanh_phan.logo_thuong_hieu', ['slug' => $th->slug, 'ten' => $th->name])
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="kt-mobile-sheet-group">
                <div class="kt-mobile-sheet-title">Mức giá phổ biến</div>
                <div class="kt-mobile-chip-list">
                    <a href="{{ url('/dien-thoai?gia_tu=0&gia_den=5000000') }}" class="kt-mobile-chip">Dưới 5 triệu</a>
                    <a href="{{ url('/dien-thoai?gia_tu=5000000&gia_den=10000000') }}" class="kt-mobile-chip">5 – 10 triệu</a>
                    <a href="{{ url('/dien-thoai?gia_tu=10000000&gia_den=20000000') }}" class="kt-mobile-chip">10 – 20 triệu</a>
                    <a href="{{ url('/dien-thoai?gia_tu=20000000&gia_den=30000000') }}" class="kt-mobile-chip">20 – 30 triệu</a>
                    <a href="{{ url('/dien-thoai?gia_tu=30000000') }}" class="kt-mobile-chip">Trên 30 triệu</a>
                </div>
            </div>
        </div>
    </aside>

    {{-- Bottom App Navigation Bar chuẩn Native Mobile App (5 tab, chỉ hiển thị <= 768px) --}}
    @php
        $tabTrangChuActive = request()->is('/');
        $tabDanhMucActive = request()->is('dien-thoai*') || request()->is('danh-muc*') || request()->is('thuong-hieu*') || request()->is('san-pham*');
        $tabSoSanhActive = request()->is('so-sanh*');
        $tabGioHangActive = request()->is('gio-hang*') || request()->is('thanh-toan*');
        $tabTaiKhoanActive = request()->is('tai-khoan*') || request()->is('don-hang*') || request()->is('dang-nhap') || request()->is('dang-ky') || request()->is('quen-mat-khau');
    @endphp
    <nav class="kt-mobile-bottom-nav" aria-label="Điều hướng ứng dụng">
        <a href="{{ url('/') }}" class="kt-mobile-tab {{ $tabTrangChuActive ? 'active' : '' }}" @if($tabTrangChuActive) aria-current="page" @endif>
            <span class="mobile-tab-pill">
                <i class="{{ $tabTrangChuActive ? 'ph-fill' : 'ph' }} ph-house" aria-hidden="true"></i>
            </span>
            <span class="kt-mobile-tab-label">Trang chủ</span>
        </a>

        <button
            type="button"
            id="kt-mobile-cat-trigger"
            class="kt-mobile-tab {{ $tabDanhMucActive ? 'active' : '' }}"
            aria-expanded="false"
            aria-controls="kt-mobile-category-sheet"
        >
            <span class="mobile-tab-pill">
                <i class="{{ $tabDanhMucActive ? 'ph-fill' : 'ph' }} ph-squares-four" aria-hidden="true"></i>
            </span>
            <span class="kt-mobile-tab-label">Danh mục</span>
        </button>

        <a href="{{ url('/so-sanh') }}" class="kt-mobile-tab {{ $tabSoSanhActive ? 'active' : '' }}" @if($tabSoSanhActive) aria-current="page" @endif>
            <span class="mobile-tab-pill">
                <i class="{{ $tabSoSanhActive ? 'ph-fill' : 'ph' }} ph-scales" aria-hidden="true"></i>
                <span class="kt-mobile-tab-badge la-cobalt" data-compare-badge>{{ $soSanhHeader['so_luong'] ?? 0 }}</span>
            </span>
            <span class="kt-mobile-tab-label">So sánh</span>
        </a>

        <a href="{{ url('/gio-hang') }}" class="kt-mobile-tab {{ $tabGioHangActive ? 'active' : '' }}" @if($tabGioHangActive) aria-current="page" @endif>
            <span class="mobile-tab-pill">
                <i class="{{ $tabGioHangActive ? 'ph-fill' : 'ph' }} ph-shopping-bag" aria-hidden="true"></i>
                <span class="kt-mobile-tab-badge" data-cart-badge>{{ $soLuongGioHang ?? 0 }}</span>
            </span>
            <span class="kt-mobile-tab-label">Giỏ hàng</span>
        </a>

        <a href="{{ auth()->check() ? url('/tai-khoan') : url('/dang-nhap') }}" class="kt-mobile-tab {{ $tabTaiKhoanActive ? 'active' : '' }}" @if($tabTaiKhoanActive) aria-current="page" @endif>
            <span class="mobile-tab-pill">
                <i class="{{ $tabTaiKhoanActive ? 'ph-fill' : 'ph' }} ph-user" aria-hidden="true"></i>
                @auth
                    <span class="kt-mobile-online-dot" aria-hidden="true"></span>
                @endauth
            </span>
            <span class="kt-mobile-tab-label">Tài khoản</span>
        </a>
    </nav>

    <div id="kt-toast-container"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/tien_ich.js') }}"></script>
    <script src="{{ asset('js/api_client.js') }}"></script>
    <script src="{{ asset('js/tuong_tac_chung.js') }}"></script>
    @stack('scripts')
</body>
</html>
