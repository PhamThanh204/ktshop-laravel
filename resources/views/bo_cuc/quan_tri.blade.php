<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0B1120">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v=2">
    <title>@yield('tieu_de', 'Quản trị KT Shop & Kho IMEI')</title>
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
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.2/src/regular/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.2/src/fill/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.2/src/duotone/style.css">
    <link rel="stylesheet" href="{{ asset('css/phong_cach.css') }}">
    <link rel="stylesheet" href="{{ asset('css/ktshop_theme.css') }}">
    <link rel="stylesheet" href="{{ asset('css/quan_tri.css') }}">
    <link rel="stylesheet" href="{{ asset('css/quantri_theme.css') }}">
    @stack('styles')
</head>
<body class="quan-tri-body">
<div class="qt-sidebar-overlay" id="qt-sidebar-overlay"></div>
<div class="qt-khung">
    {{-- SIDEBAR OBSIDIAN INK #0B1120 --}}
    <aside class="qt-sidebar" id="qt-sidebar" aria-label="Điều hướng quản trị">
        <div class="qt-logo-row">
            <a href="{{ url('/quan-tri') }}" class="qt-logo">
                <span class="qt-logo-icon" style="background:transparent;padding:0;overflow:hidden"><img src="{{ asset('favicon.svg') }}?v=2" width="32" height="32" alt="KT Shop"></span>
                <div>
                    <strong>QUẢN TRỊ KT SHOP</strong>
                    <div style="font-size:11px;color:rgba(255,255,255,0.62)">Hệ thống Kho IMEI &amp; Bán lẻ</div>
                </div>
            </a>
            <button type="button" class="qt-dong-sidebar-mobile" id="qt-dong-sidebar" aria-label="Đóng thanh điều hướng">
                <i class="ph-duotone ph-x" aria-hidden="true"></i>
            </button>
        </div>

        <div class="qt-nhom-menu">Tổng quan</div>
        <a href="{{ url('/quan-tri') }}" class="qt-menu-link {{ request()->is('quan-tri') ? 'active' : '' }}">
            <i class="ph-duotone ph-chart-line-up" aria-hidden="true"></i><span>Bảng điều khiển</span>
        </a>

        <div class="qt-nhom-menu">Bán hàng &amp; Sản phẩm</div>
        <a href="{{ url('/quan-tri/don-hang') }}" class="qt-menu-link {{ request()->is('quan-tri/don-hang*') ? 'active' : '' }}">
            <i class="ph-duotone ph-shopping-bag" aria-hidden="true"></i><span>Đơn hàng &amp; payOS</span>
        </a>
        <a href="{{ url('/quan-tri/san-pham') }}" class="qt-menu-link {{ request()->is('quan-tri/san-pham*') ? 'active' : '' }}">
            <i class="ph-duotone ph-device-mobile" aria-hidden="true"></i><span>Sản phẩm &amp; Biến thể</span>
        </a>
        <a href="{{ url('/quan-tri/danh-muc') }}" class="qt-menu-link {{ request()->is('quan-tri/danh-muc*') ? 'active' : '' }}">
            <i class="ph-duotone ph-folders" aria-hidden="true"></i><span>Danh mục</span>
        </a>
        <a href="{{ url('/quan-tri/thuong-hieu') }}" class="qt-menu-link {{ request()->is('quan-tri/thuong-hieu*') ? 'active' : '' }}">
            <i class="ph-duotone ph-tag" aria-hidden="true"></i><span>Thương hiệu</span>
        </a>
        <a href="{{ url('/quan-tri/khuyen-mai') }}" class="qt-menu-link {{ request()->is('quan-tri/khuyen-mai*') ? 'active' : '' }}">
            <i class="ph-duotone ph-ticket" aria-hidden="true"></i><span>Mã khuyến mãi</span>
        </a>
        <a href="{{ url('/quan-tri/danh-gia') }}" class="qt-menu-link {{ request()->is('quan-tri/danh-gia*') ? 'active' : '' }}">
            <i class="ph-duotone ph-star" aria-hidden="true"></i><span>Đánh giá khách hàng</span>
        </a>

        <div class="qt-nhom-menu">Kho hàng &amp; Quản lý IMEI</div>
        <a href="{{ url('/quan-tri/imei') }}" class="qt-menu-link {{ request()->is('quan-tri/imei*') ? 'active' : '' }}">
            <i class="ph-duotone ph-barcode" aria-hidden="true"></i><span>Tra cứu Kho IMEI</span>
        </a>
        <a href="{{ url('/quan-tri/phieu-nhap') }}" class="qt-menu-link {{ request()->is('quan-tri/phieu-nhap*') ? 'active' : '' }}">
            <i class="ph-duotone ph-download-simple" aria-hidden="true"></i><span>Nhập kho hàng loạt IMEI</span>
        </a>
        <a href="{{ url('/quan-tri/phieu-xuat') }}" class="qt-menu-link {{ request()->is('quan-tri/phieu-xuat*') ? 'active' : '' }}">
            <i class="ph-duotone ph-upload-simple" aria-hidden="true"></i><span>Xuất kho gắn IMEI</span>
        </a>
        <a href="{{ url('/quan-tri/kho-hang') }}" class="qt-menu-link {{ request()->is('quan-tri/kho-hang*') ? 'active' : '' }}">
            <i class="ph-duotone ph-warehouse" aria-hidden="true"></i><span>Danh sách Kho hàng</span>
        </a>
        <a href="{{ url('/quan-tri/nha-cung-cap') }}" class="qt-menu-link {{ request()->is('quan-tri/nha-cung-cap*') ? 'active' : '' }}">
            <i class="ph-duotone ph-handshake" aria-hidden="true"></i><span>Nhà cung cấp</span>
        </a>

        <div class="qt-nhom-menu">Hệ thống</div>
        <a href="{{ url('/quan-tri/nguoi-dung') }}" class="qt-menu-link {{ request()->is('quan-tri/nguoi-dung*') ? 'active' : '' }}">
            <i class="ph-duotone ph-users" aria-hidden="true"></i><span>Tài khoản người dùng</span>
        </a>
        <a href="{{ url('/quan-tri/banner') }}" class="qt-menu-link {{ request()->is('quan-tri/banner*') ? 'active' : '' }}">
            <i class="ph-duotone ph-image" aria-hidden="true"></i><span>Banner &amp; Nhật ký Email</span>
        </a>

        <div style="margin-top:auto;padding-top:16px;border-top:1px solid rgba(255,255,255,0.12)">
            <a href="{{ url('/') }}" class="qt-menu-link qt-menu-trang-chu">
                <i class="ph-duotone ph-arrow-square-out" aria-hidden="true"></i><span>Xem Trang chủ bán hàng</span>
            </a>
        </div>
    </aside>

    {{-- NỘI DUNG QUẢN TRỊ --}}
    <div class="qt-noi-dung">
        <header class="qt-topbar">
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="qt-nut-menu-mobile" id="qt-mo-sidebar" aria-label="Mở menu quản trị">
                    <i class="ph-duotone ph-list" aria-hidden="true"></i>
                </button>
                <div>
                    <nav class="qt-breadcrumb" aria-label="Đường dẫn quản trị">
                        <a href="{{ url('/quan-tri') }}">Quản trị</a>
                        <i class="ph ph-caret-right" aria-hidden="true"></i>
                        <span>@yield('tieu_de_trang', 'Bảng điều khiển')</span>
                    </nav>
                    <strong class="qt-topbar-title">@yield('tieu_de_trang', 'Bảng điều khiển')</strong>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 qt-topbar-actions">
                <button
                    type="button"
                    class="qt-theme-toggle js-kt-theme-toggle"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    title="Chuyển chế độ tối / sáng"
                    aria-label="Chuyển đổi chế độ sáng tối"
                >
                    <i class="ph ph-moon" aria-hidden="true"></i>
                </button>
                <span class="qt-topbar-user" style="font-size:13px;color:var(--ss-chu-phu)">Xin chào, <strong style="color:var(--ss-chu-chinh)">{{ auth()->user()->full_name }}</strong></span>
                <form action="{{ url('/dang-xuat') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-kt-outline btn-sm">Đăng xuất</button>
                </form>
            </div>
        </header>

        <main class="qt-main">
            @if(session('thanh_cong'))
                <div class="thong-bao-flash thong-bao-thanh-cong mb-3" role="status">
                    <i class="ph-duotone ph-check-circle" aria-hidden="true"></i>
                    <span>{{ session('thanh_cong') }}</span>
                </div>
            @endif
            @if(session('loi'))
                <div class="thong-bao-flash thong-bao-loi mb-3" role="alert">
                    <i class="ph-duotone ph-x-circle" aria-hidden="true"></i>
                    <span>{{ session('loi') }}</span>
                </div>
            @endif
            @if($errors->any())
                <div class="thong-bao-flash thong-bao-loi mb-3" role="alert">
                    <i class="ph-duotone ph-warning-circle" aria-hidden="true"></i>
                    <span><strong>Vui lòng kiểm tra lại:</strong> {{ $errors->first() }}</span>
                </div>
            @endif

            @yield('noi_dung')
        </main>
    </div>
</div>

<div id="kt-toast-container"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/tien_ich.js') }}"></script>
<script src="{{ asset('js/api_client.js') }}"></script>
<script src="{{ asset('js/quan_tri_kho_imei.js') }}"></script>
<script>
  (function () {
    const sb = document.getElementById('qt-sidebar');
    const ov = document.getElementById('qt-sidebar-overlay');
    const openBtn = document.getElementById('qt-mo-sidebar');
    const closeBtn = document.getElementById('qt-dong-sidebar');
    function dong() { sb?.classList.remove('mo-drawer'); ov?.classList.remove('hien'); }
    openBtn?.addEventListener('click', () => { sb?.classList.add('mo-drawer'); ov?.classList.add('hien'); });
    closeBtn?.addEventListener('click', dong);
    ov?.addEventListener('click', dong);
  })();
</script>
@stack('scripts')
</body>
</html>
