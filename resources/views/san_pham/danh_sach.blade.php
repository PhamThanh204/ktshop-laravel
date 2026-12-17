@extends('bo_cuc.khach_hang')

@section('tieu_de', $tieuDeTrang.' | KT Shop')

@php
    $chonMang = static fn (string $key): array => array_values(array_filter(array_map('trim', explode(',', (string) ($thamSo[$key] ?? '')))));
    $chonThuongHieu = $chonMang('thuong_hieu');
    $chonRam = $chonMang('ram_gb');
    $chonRom = $chonMang('storage_gb');
    $chonMau = $chonMang('nhom_mau');
    $chonTinhNang = $chonMang('tinh_nang');

    $soTieuChiDangLoc = count($chonThuongHieu)
        + count($chonRam)
        + count($chonRom)
        + count($chonMau)
        + count($chonTinhNang)
        + ((!empty($thamSo['gia_tu']) || !empty($thamSo['gia_den'])) ? 1 : 0)
        + (!empty($thamSo['pin_tu']) ? 1 : 0)
        + (!empty($thamSo['sac_nhanh_tu']) ? 1 : 0)
        + (!empty($thamSo['tan_so_quet_tu']) ? 1 : 0)
        + (!empty($thamSo['he_dieu_hanh']) ? 1 : 0)
        + (!empty($thamSo['con_hang']) ? 1 : 0)
        + (!empty($thamSo['giam_gia']) ? 1 : 0);

    $mauSwatchMap = static function (string $nhomMau): string {
        $m = mb_strtolower(trim($nhomMau));
        return match (true) {
            str_contains($m, 'đen') => '#1F2937',
            str_contains($m, 'trắng') => '#F8FAFC',
            str_contains($m, 'xám') || str_contains($m, 'bạc') => '#94A3B8',
            str_contains($m, 'titan') || str_contains($m, 'vàng') || str_contains($m, 'kem') => '#C8B8A2',
            str_contains($m, 'xanh lá') || str_contains($m, 'rêu') => '#15803D',
            str_contains($m, 'xanh') => '#2563EB',
            str_contains($m, 'hồng') => '#F472B6',
            str_contains($m, 'tím') => '#8B5CF6',
            str_contains($m, 'đỏ') => '#DC2626',
            str_contains($m, 'cam') => '#EA580C',
            default => '#64748B',
        };
    };
@endphp

@section('noi_dung')
<div class="khung-chinh" style="margin-bottom:32px">
    <div class="khoang-cach-trang">
        <div class="duong-dan-breadcrumb">
            <a href="{{ url('/') }}">Trang chủ</a> <span>/</span> <strong>{{ $tieuDeTrang }}</strong>
        </div>
        <h1 class="tieu-de-trang">{{ $tieuDeTrang }}</h1>
        <p class="mo-ta-trang">{{ $moTaTrang }}</p>
    </div>

    {{-- DẢI LOGO THƯƠNG HIỆU SẮC NÉT (CHỌN NHANH KHÔNG RELOAD) --}}
    <section class="dai-thuong-hieu mb-3" aria-label="Lọc nhanh theo thương hiệu">
        @foreach($boLoc['thuong_hieu'] as $th)
            <button
                type="button"
                class="the-thuong-hieu the-thuong-hieu-btn {{ in_array($th->slug, $chonThuongHieu, true) ? 'dang-chon' : '' }}"
                data-quick-brand="{{ $th->slug }}"
                title="Lọc điện thoại {{ $th->name }}"
            >
                @include('thanh_phan.logo_thuong_hieu', ['slug' => $th->slug, 'ten' => $th->name])
            </button>
        @endforeach
    </section>

    {{-- THANH CÔNG CỤ BỘ LỌC ĐÓNG/MỞ GỌN GÀNG + CHỌN NHANH + SẮP XẾP --}}
    <div class="filter-toolbar-card">
        <div class="filter-toolbar-top">
            <div class="filter-toolbar-left">
                <button
                    type="button"
                    class="nut-mo-bo-loc-icon"
                    data-bs-toggle="offcanvas"
                    data-bs-target="#kt-offcanvas-bo-loc"
                    aria-controls="kt-offcanvas-bo-loc"
                >
                    <i class="ph-duotone ph-sliders-horizontal" aria-hidden="true"></i>
                    <span>Bộ lọc</span>
                    <span class="filter-count-pill so-lieu" id="kt-dem-bo-loc" @if($soTieuChiDangLoc <= 0) hidden @endif>{{ $soTieuChiDangLoc }}</span>
                </button>

                {{-- Nút lọc nhanh phổ biến ngay trên thanh công cụ --}}
                <div class="filter-quick-pills" role="group" aria-label="Lọc nhanh theo mức giá và nhu cầu">
                    @foreach(array_slice($boLoc['muc_gia'], 0, 4) as $mg)
                        @php
                            $activeGiaQuick = ((string) ($thamSo['gia_tu'] ?? '') === (string) $mg['gia_tu'])
                                && ((string) ($thamSo['gia_den'] ?? '') === (string) ($mg['gia_den'] ?? ''));
                        @endphp
                        <button
                            type="button"
                            class="filter-quick-pill {{ $activeGiaQuick ? 'dang-chon' : '' }}"
                            data-quick-price-tu="{{ $mg['gia_tu'] }}"
                            data-quick-price-den="{{ $mg['gia_den'] ?? '' }}"
                        >{{ $mg['nhan'] }}</button>
                    @endforeach
                    @foreach($boLoc['nhu_cau']->take(2) as $nc)
                        <button
                            type="button"
                            class="filter-quick-pill {{ in_array($nc->slug, $chonTinhNang, true) ? 'dang-chon' : '' }}"
                            data-quick-feature="{{ $nc->slug }}"
                        >{{ $nc->name }}</button>
                    @endforeach
                </div>
            </div>

            <div class="filter-toolbar-right">
                <span class="filter-result-text">
                    <strong id="kt-tong-ket-qua" class="so-lieu">{{ $sanPham->total() }}</strong> điện thoại
                </span>
                <label for="kt-sap-xep" class="visually-hidden">Sắp xếp sản phẩm</label>
                <select id="kt-sap-xep" class="form-select form-select-sm filter-sort-select">
                    <option value="noi_bat" @selected(($thamSo['sap_xep'] ?? 'noi_bat') === 'noi_bat')>Sắp xếp: Nổi bật nhất</option>
                    <option value="ban_chay" @selected(($thamSo['sap_xep'] ?? '') === 'ban_chay')>Bán chạy nhất</option>
                    <option value="giam_sau" @selected(($thamSo['sap_xep'] ?? '') === 'giam_sau')>Giảm giá sâu</option>
                    <option value="gia_tang" @selected(($thamSo['sap_xep'] ?? '') === 'gia_tang')>Giá thấp đến cao</option>
                    <option value="gia_giam" @selected(($thamSo['sap_xep'] ?? '') === 'gia_giam')>Giá cao đến thấp</option>
                    <option value="danh_gia_cao" @selected(($thamSo['sap_xep'] ?? '') === 'danh_gia_cao')>Đánh giá cao nhất</option>
                    <option value="moi_nhat" @selected(($thamSo['sap_xep'] ?? '') === 'moi_nhat')>Mới ra mắt</option>
                </select>
            </div>
        </div>

        {{-- HÀNG CHIP "ĐANG LỌC THEO" CÓ NÚT × XÓA NHANH TỪNG TIÊU CHÍ --}}
        <div class="filter-active-bar" id="kt-chip-dang-loc" @if($soTieuChiDangLoc <= 0) hidden @endif>
            <span class="filter-active-label">Đang lọc theo:</span>
            <div class="filter-active-list" id="kt-chip-dang-loc-list"></div>
            <button type="button" class="filter-clear-all-link" id="kt-xoa-bo-loc-inline">Bỏ chọn tất cả</button>
        </div>
    </div>

    {{-- LƯỚI SẢN PHẨM FULL-WIDTH KHÔNG BỊ CHẬT --}}
    <section aria-label="Danh sách sản phẩm">
        <div class="luoi-san-pham" id="kt-luoi-san-pham">
            @forelse($sanPham as $sp)
                @include('thanh_phan.the_san_pham', ['sp' => $sp])
            @empty
                <div class="trang-thai-rong" style="grid-column:1/-1">
                    <i class="ph-duotone ph-device-mobile" style="font-size:36px;color:var(--ss-chu-mo)" aria-hidden="true"></i>
                    <h3 class="mt-2 mb-1">Không tìm thấy điện thoại phù hợp</h3>
                    <p class="chu-phu mb-3">Thử bỏ bớt điều kiện lọc hoặc chọn khoảng giá rộng hơn.</p>
                    <a href="{{ url('/dien-thoai') }}" class="nut nut-xanh nut-nho">Xem toàn bộ điện thoại</a>
                </div>
            @endforelse
        </div>

        <div id="kt-phan-trang-ajax" class="mt-4">
            @if($sanPham->lastPage() > 1)
                <div class="d-flex justify-content-center gap-2 flex-wrap">
                    @for($p = 1; $p <= $sanPham->lastPage(); $p++)
                        <button type="button" class="nut nut-nho {{ $p === $sanPham->currentPage() ? 'nut-den' : 'nut-vien' }}" data-page="{{ $p }}">{{ $p }}</button>
                    @endfor
                </div>
            @endif
        </div>
    </section>
</div>

{{-- BOOTSTRAP 5.3 OFFCANVAS BỘ LỌC ĐA TIÊU CHÍ (RESPONSIVE DESKTOP 380px / TABLET & MOBILE SHEET) --}}
<div class="offcanvas offcanvas-start kt-filter-offcanvas" tabindex="-1" id="kt-offcanvas-bo-loc" aria-labelledby="kt-offcanvas-bo-loc-label">
    <div class="offcanvas-header kt-filter-offcanvas-head">
        <h2 class="offcanvas-title d-inline-flex align-items-center gap-2" id="kt-offcanvas-bo-loc-label" style="font-size:16px;font-weight:800;color:var(--ss-chu-chinh)">
            <i class="ph-duotone ph-sliders-horizontal" style="color:var(--sa-tuong-tac);font-size:20px" aria-hidden="true"></i>
            <span>Bộ lọc điện thoại</span>
        </h2>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Đóng bộ lọc"></button>
    </div>

    <div class="offcanvas-body kt-filter-offcanvas-body">
        <form id="kt-bo-loc-form" onsubmit="return false;">
            <input type="hidden" name="danh_muc" value="{{ $thamSo['danh_muc'] ?? '' }}">
            <input type="hidden" name="tu_khoa" value="{{ $thamSo['tu_khoa'] ?? '' }}">
            <input type="hidden" name="gia_tu" value="{{ $thamSo['gia_tu'] ?? '' }}">
            <input type="hidden" name="gia_den" value="{{ $thamSo['gia_den'] ?? '' }}">

            {{-- Hãng sản xuất --}}
            <div class="nhom-loc">
                <h4>Thương hiệu</h4>
                <div class="danh-sach-chip-loc">
                    @foreach($boLoc['thuong_hieu'] as $th)
                        <button type="button" class="chip-loc {{ in_array($th->slug, $chonThuongHieu, true) ? 'dang-chon' : '' }}" data-filter="thuong_hieu" data-value="{{ $th->slug }}" data-label="{{ $th->name }}">
                            {{ $th->name }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Mức giá --}}
            <div class="nhom-loc">
                <h4>Mức giá</h4>
                <div class="danh-sach-chip-loc">
                    @foreach($boLoc['muc_gia'] as $mg)
                        @php
                            $activeGia = ((string) ($thamSo['gia_tu'] ?? '') === (string) $mg['gia_tu'])
                                && ((string) ($thamSo['gia_den'] ?? '') === (string) ($mg['gia_den'] ?? ''));
                        @endphp
                        <button type="button" class="chip-loc chip-muc-gia {{ $activeGia ? 'dang-chon' : '' }}" data-tu="{{ $mg['gia_tu'] }}" data-den="{{ $mg['gia_den'] ?? '' }}" data-label="{{ $mg['nhan'] }}">
                            {{ $mg['nhan'] }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- RAM --}}
            <div class="nhom-loc">
                <h4>Dung lượng RAM</h4>
                <div class="danh-sach-chip-loc">
                    @foreach($boLoc['ram_gb'] as $ram)
                        <button type="button" class="chip-loc {{ in_array((string) $ram, $chonRam, true) ? 'dang-chon' : '' }}" data-filter="ram_gb" data-value="{{ $ram }}" data-label="RAM {{ $ram }}GB">
                            {{ $ram }} GB
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- ROM --}}
            <div class="nhom-loc">
                <h4>Bộ nhớ trong</h4>
                <div class="danh-sach-chip-loc">
                    @foreach($boLoc['storage_gb'] as $rom)
                        @php $nhanRom = $rom >= 1024 ? ($rom / 1024).' TB' : $rom.' GB'; @endphp
                        <button type="button" class="chip-loc {{ in_array((string) $rom, $chonRom, true) ? 'dang-chon' : '' }}" data-filter="storage_gb" data-value="{{ $rom }}" data-label="ROM {{ $nhanRom }}">
                            {{ $nhanRom }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Màu sắc dạng ô tròn màu + nhãn --}}
            <div class="nhom-loc">
                <h4>Màu sắc</h4>
                <div class="danh-sach-chip-loc">
                    @foreach($boLoc['nhom_mau'] as $mau)
                        <button type="button" class="chip-loc chip-mau-loc {{ in_array($mau, $chonMau, true) ? 'dang-chon' : '' }}" data-filter="nhom_mau" data-value="{{ $mau }}" data-label="Màu {{ $mau }}">
                            <span class="chip-mau-dot" style="background:{{ $mauSwatchMap($mau) }}"></span>
                            <span>{{ $mau }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Pin, Sạc, Màn hình & Hệ điều hành --}}
            <div class="nhom-loc">
                <h4>Pin, Sạc &amp; Màn hình</h4>
                <div class="d-flex flex-column gap-2">
                    <select name="pin_tu" class="form-select form-select-sm" data-select-label="Pin">
                        <option value="">Dung lượng pin: Tất cả</option>
                        <option value="4500" @selected(($thamSo['pin_tu'] ?? '') == '4500')>Pin từ 4.500 mAh trở lên</option>
                        <option value="5000" @selected(($thamSo['pin_tu'] ?? '') == '5000')>Pin từ 5.000 mAh trở lên</option>
                        <option value="5500" @selected(($thamSo['pin_tu'] ?? '') == '5500')>Siêu pin từ 5.500 mAh</option>
                    </select>
                    <select name="sac_nhanh_tu" class="form-select form-select-sm" data-select-label="Sạc nhanh">
                        <option value="">Công suất sạc: Tất cả</option>
                        <option value="45" @selected(($thamSo['sac_nhanh_tu'] ?? '') == '45')>Sạc nhanh từ 45W+</option>
                        <option value="65" @selected(($thamSo['sac_nhanh_tu'] ?? '') == '65')>Siêu nhanh từ 65W+</option>
                        <option value="80" @selected(($thamSo['sac_nhanh_tu'] ?? '') == '80')>Sạc cực nhanh từ 80W+</option>
                    </select>
                    <select name="tan_so_quet_tu" class="form-select form-select-sm" data-select-label="Màn hình">
                        <option value="">Tần số quét: Tất cả</option>
                        <option value="120" @selected(($thamSo['tan_so_quet_tu'] ?? '') == '120')>Màn hình 120Hz trở lên</option>
                        <option value="144" @selected(($thamSo['tan_so_quet_tu'] ?? '') == '144')>Màn hình gaming 144Hz+</option>
                    </select>
                    <select name="he_dieu_hanh" class="form-select form-select-sm" data-select-label="HĐH">
                        <option value="">Hệ điều hành: Tất cả</option>
                        <option value="iOS" @selected(($thamSo['he_dieu_hanh'] ?? '') === 'iOS')>iOS (iPhone)</option>
                        <option value="Android" @selected(($thamSo['he_dieu_hanh'] ?? '') === 'Android')>Android</option>
                    </select>
                </div>
            </div>

            {{-- Nhu cầu sử dụng --}}
            <div class="nhom-loc">
                <h4>Nhu cầu sử dụng</h4>
                <div class="danh-sach-chip-loc">
                    @foreach($boLoc['nhu_cau'] as $f)
                        <button type="button" class="chip-loc {{ in_array($f->slug, $chonTinhNang, true) ? 'dang-chon' : '' }}" data-filter="tinh_nang" data-value="{{ $f->slug }}" data-label="{{ $f->name }}">
                            {{ $f->name }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Tính năng đặc biệt --}}
            <div class="nhom-loc">
                <h4>Tính năng đặc biệt</h4>
                <div class="danh-sach-chip-loc">
                    @foreach($boLoc['tinh_nang_dac_biet'] as $f)
                        <button type="button" class="chip-loc {{ in_array($f->slug, $chonTinhNang, true) ? 'dang-chon' : '' }}" data-filter="tinh_nang" data-value="{{ $f->slug }}" data-label="{{ $f->name }}">
                            {{ $f->name }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Trạng thái hàng & khuyến mãi --}}
            <div class="nhom-loc border-0 pb-0">
                <div class="form-check mb-2">
                    <input id="loc-con-hang" type="checkbox" name="con_hang" value="1" class="form-check-input" @checked(!empty($thamSo['con_hang']))>
                    <label for="loc-con-hang" class="form-check-label small">Chỉ hiện máy còn hàng sẵn</label>
                </div>
                <div class="form-check">
                    <input id="loc-giam-gia" type="checkbox" name="giam_gia" value="1" class="form-check-input" @checked(!empty($thamSo['giam_gia']))>
                    <label for="loc-giam-gia" class="form-check-label small">Đang giảm giá sốc</label>
                </div>
            </div>
        </form>
    </div>

    {{-- CHÂN PANEL GHIM CỐ ĐỊNH --}}
    <div class="kt-filter-offcanvas-foot">
        <button type="button" id="kt-xoa-bo-loc" class="nut nut-vien flex-fill">Bỏ chọn tất cả</button>
        <button type="button" id="kt-ap-dung-bo-loc" class="nut nut-xanh flex-fill" data-bs-dismiss="offcanvas">
            Xem <span id="kt-btn-so-may" class="so-lieu">{{ $sanPham->total() }}</span> điện thoại
        </button>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/bo_loc_san_pham.js') }}"></script>
@endpush
