{{-- Header Desktop (68px + 40px = 108px) + Native Mobile App UI (<= 768px) --}}
@php
    $danhMucTop = $danhMucMenu ?? collect();
    $thuongHieuTop = $thuongHieuMenu ?? collect();
    $soGioHang = (int) ($soLuongGioHang ?? 0);
    $soSoSanh = (int) ($soSanhHeader['so_luong'] ?? 0);
    $soYeuThich = (int) ($soLuongYeuThich ?? 0);
    $coSanPhamMenu = isset($sanPhamNoiBatMenu) && $sanPhamNoiBatMenu instanceof \Illuminate\Support\Collection && $sanPhamNoiBatMenu->isNotEmpty();

    $tabTrangChuActive = request()->is('/');
    $tabDanhMucActive = request()->is('dien-thoai*') || request()->is('danh-muc*') || request()->is('thuong-hieu*') || request()->is('san-pham*');
    $tabSoSanhActive = request()->is('so-sanh*');
    $tabGioHangActive = request()->is('gio-hang*') || request()->is('thanh-toan*');
    $tabTaiKhoanActive = request()->is('tai-khoan*') || request()->is('don-hang*') || request()->is('dang-nhap') || request()->is('dang-ky') || request()->is('quen-mat-khau');
@endphp

{{-- 1. Top App Bar di động (chỉ hiển thị <= 768px) --}}
<header class="kt-mobile-topbar" aria-label="Thanh điều hướng di động">
    <a href="{{ url('/') }}" class="kt-mobile-logo" aria-label="KT Shop Trang chủ">
        <svg class="kt-mobile-logo-svg" viewBox="0 0 144 32" fill="none" role="img" aria-hidden="true">
            <defs>
                <linearGradient id="kt-logo-grad-m" x1="0" y1="2" x2="28" y2="30" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#972828"/>
                    <stop offset="55%" stop-color="#E45742"/>
                    <stop offset="100%" stop-color="#EB7F31"/>
                </linearGradient>
            </defs>
            <rect x="0" y="2" width="28" height="28" rx="8" fill="url(#kt-logo-grad-m)"/>
            <rect x="8.2" y="6.6" width="11.6" height="18.8" rx="2.7" fill="#FFFFFF"/>
            <rect x="10" y="9" width="8" height="12.4" rx="1.1" fill="#0B1120"/>
            <circle cx="14" cy="23.4" r="1" fill="#0B1120"/>
            <path d="M11.6 15.2L13.3 16.9L16.6 13.4" stroke="#FCAD38" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
            <text x="35" y="22.4" font-family="'Be Vietnam Pro', system-ui, sans-serif" font-weight="800" font-size="18" fill="currentColor" letter-spacing="-0.45">KT<tspan class="kt-mobile-logo-accent">.SHOP</tspan></text>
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

{{-- 2. Full-Screen Mobile Search Overlay --}}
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

{{-- 3. Header Desktop kính mờ Obsidian 2 tầng (68px + 40px = 108px) --}}
<header class="header-ktshop" aria-label="Điều hướng chính">
    <div class="header-tren-wrap">
        <div class="khung-chinh">
            <div class="header-tren">
                <a href="{{ url('/') }}" class="logo-link kt-brand-wordmark" aria-label="KT Shop Trang chủ">
                    <svg class="kt-logo-svg" viewBox="0 0 156 36" fill="none" role="img" aria-hidden="true">
                        <defs>
                            <linearGradient id="kt-logo-grad-d" x1="0" y1="2" x2="32" y2="34" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#972828"/>
                                <stop offset="52%" stop-color="#E45742"/>
                                <stop offset="100%" stop-color="#EB7F31"/>
                            </linearGradient>
                        </defs>
                        <rect x="0" y="2" width="32" height="32" rx="9" fill="url(#kt-logo-grad-d)"/>
                        <rect x="9.5" y="7.5" width="13" height="21" rx="3" fill="#FFFFFF"/>
                        <rect x="11.5" y="10" width="9" height="14" rx="1.3" fill="#0B1120"/>
                        <circle cx="16" cy="26.2" r="1.1" fill="#0B1120"/>
                        <path d="M13.2 17.1L15.1 19L18.9 15" stroke="#FCAD38" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        <text x="41" y="24.8" font-family="'Be Vietnam Pro', system-ui, sans-serif" font-weight="800" font-size="20" fill="#FFFFFF" letter-spacing="-0.5">KT<tspan fill="#FCAD38">.SHOP</tspan></text>
                    </svg>
                </a>

                <div class="o-tim-kiem-wrap">
                    <form action="{{ url('/dien-thoai') }}" method="GET" class="o-tim-kiem-form" autocomplete="off" role="search">
                        <input
                            type="search"
                            id="kt-header-search"
                            name="tu_khoa"
                            value="{{ request('tu_khoa') }}"
                            placeholder="Tìm iPhone 16 Pro Max, Galaxy S25 Ultra, Xiaomi..."
                            aria-label="Tìm kiếm điện thoại"
                        >
                        <button type="submit" class="o-tim-kiem-btn" aria-label="Tìm kiếm">
                            <i class="ph ph-magnifying-glass" aria-hidden="true"></i>
                        </button>
                    </form>
                    <div id="kt-search-dropdown" class="goi-y-tim-kiem"></div>
                </div>

                {{-- Cụm đúng 4 nút icon thuần không chữ + tooltip --}}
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
                        href="{{ url('/bao-hanh') }}"
                        class="nut-header-icon {{ request()->is('bao-hanh*') || request()->is('tra-cuu-bao-hanh*') ? 'is-active' : '' }}"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        title="Tra cứu bảo hành IMEI"
                        aria-label="Tra cứu bảo hành IMEI"
                    >
                        <i class="ph ph-shield-check" aria-hidden="true"></i>
                    </a>

                    <a
                        href="{{ url('/gio-hang') }}"
                        class="nut-header-icon la-gio {{ request()->is('gio-hang*') ? 'is-active' : '' }}"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        title="Giỏ hàng"
                        aria-label="Giỏ hàng"
                    >
                        <i class="ph ph-shopping-cart-simple" aria-hidden="true"></i>
                        <span class="icon-micro-badge {{ $soGioHang === 0 ? 'is-empty' : '' }}" data-cart-badge>{{ $soGioHang }}</span>
                    </a>

                    <div
                        class="dropdown kt-account-dropdown"
                        data-kt-tooltip="bottom"
                        title="@auth Tài khoản: {{ auth()->user()->full_name }} @else Tài khoản / Đăng nhập @endauth"
                    >
                        <button
                            type="button"
                            class="nut-header-icon {{ $tabTaiKhoanActive ? 'is-active' : '' }}"
                            id="kt-account-menu-btn"
                            data-bs-toggle="dropdown"
                            data-bs-auto-close="true"
                            aria-expanded="false"
                            aria-label="@auth Mở menu tài khoản @else Mở menu đăng nhập @endauth"
                        >
                            <i class="ph ph-user" aria-hidden="true"></i>
                            @auth
                                <span class="icon-online-dot" aria-hidden="true"></span>
                            @endauth
                        </button>

                        <ul class="dropdown-menu dropdown-menu-end kt-account-menu" aria-labelledby="kt-account-menu-btn">
                            @auth
                                <li class="kt-account-menu-head">
                                    <strong class="kt-account-menu-name">{{ auth()->user()->full_name }}</strong>
                                    <span class="kt-account-menu-email">{{ auth()->user()->email }}</span>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item kt-account-menu-item" href="{{ url('/tai-khoan') }}">
                                        <i class="ph ph-user-circle" aria-hidden="true"></i>
                                        <span>Hồ sơ tài khoản</span>
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item kt-account-menu-item" href="{{ url('/tai-khoan#yeu-thich') }}">
                                        <i class="ph ph-heart" aria-hidden="true"></i>
                                        <span>Sản phẩm yêu thích</span>
                                        <span class="kt-dd-count so-lieu {{ $soYeuThich === 0 ? 'is-empty' : '' }}" data-wishlist-badge>{{ $soYeuThich }}</span>
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item kt-account-menu-item" href="{{ url('/don-hang') }}">
                                        <i class="ph ph-package" aria-hidden="true"></i>
                                        <span>Đơn hàng của tôi</span>
                                    </a>
                                </li>
                                @if(auth()->user()->laQuanTri())
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <a class="dropdown-item kt-account-menu-item is-admin" href="{{ url('/quan-tri') }}">
                                            <i class="ph ph-gear-six" aria-hidden="true"></i>
                                            <span>Trang quản trị</span>
                                        </a>
                                    </li>
                                @endif
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="POST" action="{{ url('/dang-xuat') }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item kt-account-menu-item is-danger">
                                            <i class="ph ph-sign-out" aria-hidden="true"></i>
                                            <span>Đăng xuất</span>
                                        </button>
                                    </form>
                                </li>
                            @else
                                <li class="kt-account-menu-head">
                                    <strong class="kt-account-menu-name">Chào mừng đến KT Shop</strong>
                                    <span class="kt-account-menu-email">Đăng nhập để đồng bộ giỏ hàng &amp; bảo hành</span>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item kt-account-menu-item" href="{{ url('/dang-nhap') }}">
                                        <i class="ph ph-sign-in" aria-hidden="true"></i>
                                        <span>Đăng nhập</span>
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item kt-account-menu-item" href="{{ url('/dang-ky') }}">
                                        <i class="ph ph-user-plus" aria-hidden="true"></i>
                                        <span>Tạo tài khoản mới</span>
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item kt-account-menu-item" href="{{ url('/dang-nhap') }}">
                                        <i class="ph ph-heart" aria-hidden="true"></i>
                                        <span>Yêu thích đã lưu</span>
                                        <span class="kt-dd-count so-lieu {{ $soYeuThich === 0 ? 'is-empty' : '' }}" data-wishlist-badge>{{ $soYeuThich }}</span>
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item kt-account-menu-item" href="{{ url('/so-sanh') }}">
                                        <i class="ph ph-scales" aria-hidden="true"></i>
                                        <span>So sánh sản phẩm</span>
                                        <span class="kt-dd-count so-lieu {{ $soSoSanh === 0 ? 'is-empty' : '' }}" data-compare-badge>{{ $soSoSanh }}</span>
                                    </a>
                                </li>
                            @endauth
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Thanh điều hướng phụ 40px + Mega Menu 3 cột --}}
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
                    <i class="ph ph-squares-four" aria-hidden="true"></i>
                    <span>Danh mục</span>
                    <i class="ph ph-caret-down kt-mega-caret" aria-hidden="true"></i>
                </button>

                <span class="nav-danh-muc-sep" aria-hidden="true"></span>

                <a href="{{ url('/dien-thoai') }}" class="nav-danh-muc-link {{ request()->is('dien-thoai') && !request()->boolean('giam_gia') ? 'active' : '' }}">
                    <span>Tất cả điện thoại</span>
                </a>
                @foreach($danhMucTop->take(4) as $dm)
                    <a href="{{ url('/danh-muc/'.$dm->slug) }}" class="nav-danh-muc-link {{ request()->is('danh-muc/'.$dm->slug) ? 'active' : '' }}">
                        <span>{{ $dm->name }}</span>
                    </a>
                @endforeach
                <a href="{{ url('/dien-thoai?giam_gia=1&sap_xep=giam_sau') }}" class="nav-danh-muc-link nav-link-gia-soc {{ request()->boolean('giam_gia') ? 'active' : '' }}">
                    <i class="ph-fill ph-flame" aria-hidden="true"></i>
                    <span>Giá sốc hôm nay</span>
                </a>
                <a href="{{ url('/so-sanh') }}" class="nav-danh-muc-link {{ request()->is('so-sanh*') ? 'active' : '' }}">
                    <span>So sánh máy</span>
                </a>
                <a href="{{ url('/don-hang') }}" class="nav-danh-muc-link ms-auto {{ request()->is('don-hang*') ? 'active' : '' }}">
                    <span>Đơn hàng</span>
                </a>
            </div>

            {{-- Mega Menu 3 cột đặt ngoài vùng cuộn ngang để không bao giờ bị cắt --}}
            <div id="kt-mega-panel" class="kt-mega-panel" hidden>
                <div class="kt-mega-grid">
                    {{-- Cột 1: Danh mục dọc --}}
                    <div class="kt-mega-col">
                        <div class="kt-mega-col-title">
                            <i class="ph ph-device-mobile" aria-hidden="true"></i>
                            <span>Danh mục sản phẩm</span>
                        </div>
                        <ul class="kt-mega-list">
                            <li>
                                <a href="{{ url('/dien-thoai') }}" class="kt-mega-link">
                                    <span>Tất cả điện thoại</span>
                                    <i class="ph ph-caret-right" aria-hidden="true"></i>
                                </a>
                            </li>
                            @foreach($danhMucTop as $dm)
                                <li>
                                    <a href="{{ url('/danh-muc/'.$dm->slug) }}" class="kt-mega-link">
                                        <span>{{ $dm->name }}</span>
                                        <i class="ph ph-caret-right" aria-hidden="true"></i>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                        <div class="kt-mega-quick-links">
                            <a href="{{ url('/so-sanh') }}" class="kt-mega-quick-link">
                                <i class="ph ph-scales" aria-hidden="true"></i>
                                <span>So sánh 2–3 máy</span>
                            </a>
                            <a href="{{ url('/bao-hanh') }}" class="kt-mega-quick-link">
                                <i class="ph ph-shield-check" aria-hidden="true"></i>
                                <span>Tra bảo hành IMEI</span>
                            </a>
                        </div>
                    </div>

                    {{-- Cột 2: Thương hiệu & Mức giá --}}
                    <div class="kt-mega-col">
                        <div class="kt-mega-col-title">
                            <i class="ph ph-seal-check" aria-hidden="true"></i>
                            <span>Thương hiệu chính hãng</span>
                        </div>
                        <div class="kt-mega-brands">
                            @foreach($thuongHieuTop->take(8) as $th)
                                <a href="{{ url('/thuong-hieu/'.$th->slug) }}" class="kt-mega-brand-item" title="Điện thoại {{ $th->name }}">
                                    @include('thanh_phan.logo_thuong_hieu', ['slug' => $th->slug, 'ten' => $th->name])
                                </a>
                            @endforeach
                        </div>

                        <div class="kt-mega-col-title mt-3">
                            <i class="ph ph-tag" aria-hidden="true"></i>
                            <span>Chọn theo mức giá</span>
                        </div>
                        <div class="kt-mega-price-pills">
                            <a href="{{ url('/dien-thoai?gia_tu=0&gia_den=5000000') }}" class="kt-mega-price-pill">Dưới 5 triệu</a>
                            <a href="{{ url('/dien-thoai?gia_tu=5000000&gia_den=10000000') }}" class="kt-mega-price-pill">5 – 10 triệu</a>
                            <a href="{{ url('/dien-thoai?gia_tu=10000000&gia_den=20000000') }}" class="kt-mega-price-pill">10 – 20 triệu</a>
                            <a href="{{ url('/dien-thoai?gia_tu=20000000&gia_den=30000000') }}" class="kt-mega-price-pill">20 – 30 triệu</a>
                            <a href="{{ url('/dien-thoai?gia_tu=30000000') }}" class="kt-mega-price-pill">Trên 30 triệu</a>
                        </div>
                    </div>

                    {{-- Cột 3: 4 sản phẩm nổi bật (SSR nếu truyền $sanPhamNoiBatMenu, ngược lại lazy-load từ API) --}}
                    <div class="kt-mega-col kt-mega-col-featured">
                        <div class="kt-mega-col-title">
                            <i class="ph-fill ph-sparkle" aria-hidden="true"></i>
                            <span>Sản phẩm nổi bật</span>
                            <a href="{{ url('/dien-thoai?sap_xep=ban_chay') }}" class="kt-mega-see-all">Xem thêm</a>
                        </div>
                        <div
                            id="kt-mega-featured-list"
                            class="kt-mega-featured-list"
                            data-loaded="{{ $coSanPhamMenu ? '1' : '0' }}"
                        >
                            @if($coSanPhamMenu)
                                @foreach($sanPhamNoiBatMenu->take(4) as $spMenu)
                                    @php
                                        $btMenu = $spMenu->defaultVariant ?? $spMenu->variants?->first();
                                        $giaBanMenu = (float) ($btMenu?->sale_price ?? 0);
                                        $giaGocMenu = (float) ($btMenu?->original_price ?? 0);
                                        $anhMenu = $spMenu->primaryImage?->image_url ?? '/hinh_anh/san_pham/placeholder-phone.png';
                                    @endphp
                                    <a href="{{ url('/san-pham/'.$spMenu->slug) }}" class="kt-mega-prod">
                                        <img src="{{ $anhMenu }}" alt="{{ $spMenu->name }}" width="52" height="52" loading="lazy">
                                        <div class="kt-mega-prod-info">
                                            <div class="kt-mega-prod-name">{{ $spMenu->name }}</div>
                                            <div class="kt-mega-prod-price so-lieu">
                                                <strong>{{ \App\Helpers\DinhDangHelper::tienVnd($giaBanMenu) }}</strong>
                                                @if($giaGocMenu > $giaBanMenu && $giaBanMenu > 0)
                                                    <small>{{ \App\Helpers\DinhDangHelper::tienVnd($giaGocMenu) }}</small>
                                                @endif
                                            </div>
                                        </div>
                                    </a>
                                @endforeach
                            @else
                                @for($sk = 0; $sk < 4; $sk++)
                                    <div class="kt-mega-prod-skel" aria-hidden="true">
                                        <span class="skeleton-box kt-mega-skel-img"></span>
                                        <div class="kt-mega-skel-lines">
                                            <span class="skeleton-box" style="height:12px;width:85%"></span>
                                            <span class="skeleton-box" style="height:12px;width:55%"></span>
                                        </div>
                                    </div>
                                @endfor
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </nav>
</header>

{{-- 4. Mobile Bottom Sheet Danh mục & Thương hiệu (<= 768px) --}}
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
                @foreach($danhMucTop as $dm)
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
                @foreach($thuongHieuTop->take(8) as $th)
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

{{-- 5. Bottom App Navigation Bar cố định 5 tab (<= 768px) --}}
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
            <span class="kt-mobile-tab-badge {{ $soSoSanh === 0 ? 'is-empty' : '' }}" id="kt-compare-count" data-compare-badge>{{ $soSoSanh }}</span>
        </span>
        <span class="kt-mobile-tab-label">So sánh</span>
    </a>

    <a href="{{ url('/gio-hang') }}" class="kt-mobile-tab {{ $tabGioHangActive ? 'active' : '' }}" @if($tabGioHangActive) aria-current="page" @endif>
        <span class="mobile-tab-pill">
            <i class="{{ $tabGioHangActive ? 'ph-fill' : 'ph' }} ph-shopping-bag" aria-hidden="true"></i>
            <span class="kt-mobile-tab-badge {{ $soGioHang === 0 ? 'is-empty' : '' }}" data-cart-badge>{{ $soGioHang }}</span>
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
