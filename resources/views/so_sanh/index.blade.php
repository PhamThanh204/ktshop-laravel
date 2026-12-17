@extends('bo_cuc.khach_hang')

@section('tieu_de', 'So sánh điện thoại trực quan | KT Shop')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/so_sanh_flagship.css') }}">
@endpush

@php
    $dsSp = $maTran['san_pham'] ?? [];
    $soLuongSp = count($dsSp);
    $tomTat = $maTran['tom_tat_noi_bat'] ?? null;
    $nhomThongSo = $maTran['nhom_thong_so'] ?? [];
    $coCotThem = $soLuongSp < 3;
    $soSlotDesktop = $coCotThem ? $soLuongSp + 1 : 3;
    $mobileHeaderCols = $soLuongSp === 1 ? 2 : max(1, $soLuongSp);
    $mobileSpecCols = max(1, $soLuongSp);
    $nhomIconMap = [
        'Giá bán & Cấu hình biến thể' => 'ph-duotone ph-tag',
        'Màn hình' => 'ph-duotone ph-device-mobile',
        'Hiệu năng' => 'ph-duotone ph-cpu',
        'Camera' => 'ph-duotone ph-camera',
        'Pin & Sạc' => 'ph-duotone ph-battery-charging',
    ];
    $dangSoSanhIds = array_column($dsSp, 'product_id');
@endphp

@section('noi_dung')
<div class="khung-chinh cmp-page" id="kt-compare-root">
    {{-- 1. Thanh tiêu đề & Công tắc lọc điểm khác biệt --}}
    <div class="cmp-header-card">
        <div class="cmp-header-copy">
            <h1 class="cmp-title">
                <i class="ph-duotone ph-scales" aria-hidden="true"></i>
                <span>So sánh điện thoại</span>
                <span class="cmp-count-tag so-lieu" id="kt-cmp-count-tag">{{ $soLuongSp }}/3 máy</span>
            </h1>
            <p class="cmp-subtitle">Đối chiếu trực quan giá bán, cấu hình và thông số kỹ thuật; tự động đánh dấu mục vượt trội khi đổi phiên bản.</p>
        </div>

        <div class="cmp-toolbar-actions">
            <label class="cmp-diff-toggle" for="kt-chi-hien-khac-biet">
                <input type="checkbox" id="kt-chi-hien-khac-biet">
                <span class="cmp-switch-track" aria-hidden="true"><span class="cmp-switch-thumb"></span></span>
                <span class="cmp-diff-label">Chỉ hiển thị điểm khác biệt</span>
            </label>

            <button
                type="button"
                id="kt-cmp-open-modal-top"
                class="cmp-btn-add-top"
                data-cmp-open-modal="1"
                @if($soLuongSp >= 3) hidden @endif
            >
                <i class="ph ph-plus" aria-hidden="true"></i>
                <span>Thêm máy</span>
            </button>
        </div>
    </div>

    {{-- 2. Thanh So sánh nhanh nổi bật (Giá tốt nhất / Pin lớn nhất / Hiệu năng & RAM cao nhất) --}}
    <div id="kt-compare-highlights" @if($soLuongSp === 0 || !$tomTat) hidden @endif>
        @if($soLuongSp > 0 && $tomTat)
            @php
                $gia = $tomTat['gia_tot_nhat'] ?? null;
                $pin = $tomTat['pin_lon_nhat'] ?? null;
                $hieuNang = $tomTat['hieu_nang_cao_nhat'] ?? null;
            @endphp
            <div class="cmp-highlights-grid" aria-label="So sánh nhanh nổi bật">
                <div class="cmp-highlight-card">
                    <span class="cmp-highlight-icon la-gia" aria-hidden="true"><i class="ph-duotone ph-tag"></i></span>
                    <div class="cmp-highlight-body">
                        <div class="cmp-highlight-kicker">Giá tốt nhất</div>
                        <div class="cmp-highlight-phone" title="{{ $gia['ten'] ?? 'Đang cập nhật' }}">{{ $gia['ten'] ?? 'Đang cập nhật' }}</div>
                        <div class="cmp-highlight-value la-gia-so so-lieu">{{ $gia['gia_hien_thi'] ?? '—' }}</div>
                        <div class="cmp-highlight-sub">{{ $gia['mo_ta_phu'] ?? '' }}</div>
                    </div>
                </div>

                <div class="cmp-highlight-card">
                    <span class="cmp-highlight-icon la-pin" aria-hidden="true"><i class="ph-duotone ph-battery-charging"></i></span>
                    <div class="cmp-highlight-body">
                        <div class="cmp-highlight-kicker">Pin lớn nhất</div>
                        <div class="cmp-highlight-phone" title="{{ $pin['ten'] ?? 'Đang cập nhật' }}">{{ $pin['ten'] ?? 'Đang cập nhật' }}</div>
                        <div class="cmp-highlight-value so-lieu">{{ $pin['dung_luong_pin'] ?? '—' }}</div>
                        <div class="cmp-highlight-sub">{{ $pin['mo_ta_phu'] ?? '' }}</div>
                    </div>
                </div>

                <div class="cmp-highlight-card">
                    <span class="cmp-highlight-icon la-hieu-nang" aria-hidden="true"><i class="ph-duotone ph-cpu"></i></span>
                    <div class="cmp-highlight-body">
                        <div class="cmp-highlight-kicker">Hiệu năng và RAM cao nhất</div>
                        <div class="cmp-highlight-phone" title="{{ $hieuNang['ten'] ?? 'Đang cập nhật' }}">{{ $hieuNang['ten'] ?? 'Đang cập nhật' }}</div>
                        <div class="cmp-highlight-value">{{ $hieuNang['thong_so_noi_bat'] ?? '—' }}</div>
                        <div class="cmp-highlight-sub">
                            @if($soLuongSp >= 2 && ($hieuNang['so_tieu_chi_vuot_troi'] ?? 0) > 0)
                                Dẫn đầu {{ $hieuNang['so_tieu_chi_vuot_troi'] }} tiêu chí kỹ thuật
                            @else
                                Cấu hình dẫn đầu bảng chọn
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- 3. Bảng Ma trận So sánh Flagship + Sticky Compare Header --}}
    <div id="kt-compare-board-host">
        @if($soLuongSp === 0)
            <div class="cmp-board-wrap">
                <div class="cmp-empty-state">
                    <div class="cmp-empty-icon"><i class="ph-duotone ph-scales" aria-hidden="true"></i></div>
                    <h2>Chưa có điện thoại nào trong bảng so sánh</h2>
                    <p>Chọn từ 2 đến 3 mẫu máy để đối chiếu trực quan cấu hình, giá bán, pin và tự động đánh dấu thông số vượt trội.</p>
                    <button type="button" class="cmp-btn-add-top" data-cmp-open-modal="1">
                        <i class="ph ph-plus" aria-hidden="true"></i>
                        <span>Thêm điện thoại so sánh</span>
                    </button>
                </div>
            </div>
        @else
            <div
                class="cmp-board-wrap"
                style="--cmp-slots:{{ $soSlotDesktop }};--cmp-mobile-header-cols:{{ $mobileHeaderCols }};--cmp-mobile-spec-cols:{{ $mobileSpecCols }}"
            >
                {{-- Sticky Compare Header (Desktop: top 108px, Mobile: top 56px, z-index 20) --}}
                <div id="kt-cmp-sticky-bar" class="cmp-sticky-bar" aria-label="Thanh sản phẩm đang so sánh">
                    <div class="cmp-sticky-lead">
                        <span class="cmp-sticky-lead-title">Đang so sánh {{ $soLuongSp }}/3</span>
                        <span class="cmp-sticky-lead-sub">Cập nhật theo phiên bản đã chọn</span>
                    </div>
                    @foreach($dsSp as $sp)
                        @php
                            $btChon = $sp['bien_the_dang_chon'] ?? [];
                            $conHangSticky = (int) ($btChon['ton_kho'] ?? 1) > 0;
                        @endphp
                        <div class="cmp-sticky-col">
                            <div class="cmp-sticky-top-row">
                                <a href="{{ url('/san-pham/'.$sp['slug']) }}" class="cmp-sticky-thumb">
                                    <img src="{{ asset(ltrim($sp['anh_dai_dien'], '/')) }}" alt="{{ $sp['ten'] }}" width="44" height="44">
                                </a>
                                <div class="cmp-sticky-info">
                                    <a href="{{ url('/san-pham/'.$sp['slug']) }}" class="cmp-sticky-name" title="{{ $sp['ten'] }}">{{ $sp['ten'] }}</a>
                                    <div class="cmp-sticky-price so-lieu">{{ $btChon['gia_ban_hien_thi'] ?? \App\Helpers\DinhDangHelper::tienVnd($btChon['gia_ban'] ?? 0) }}</div>
                                </div>
                            </div>
                            <button
                                type="button"
                                class="cmp-sticky-buy"
                                data-cmp-buy-now
                                data-variant-id="{{ $btChon['id'] ?? '' }}"
                                @disabled(!$conHangSticky)
                            >
                                {{ $conHangSticky ? 'Mua ngay' : 'Hết hàng' }}
                            </button>
                        </div>
                    @endforeach
                    @if($coCotThem)
                        <div class="cmp-sticky-col is-add-slot">
                            <button type="button" class="cmp-sticky-add-btn" data-cmp-open-modal="1">
                                <i class="ph ph-plus-circle" aria-hidden="true"></i>
                                <span>Thêm điện thoại</span>
                            </button>
                        </div>
                    @endif
                </div>

                {{-- Hàng đầu bảng đầy đủ --}}
                <div id="kt-cmp-full-header" class="cmp-full-header">
                    <div class="cmp-full-lead">
                        <div>
                            <h2 class="cmp-full-lead-title">Đang so sánh {{ $soLuongSp }}/3 máy</h2>
                            <p class="cmp-full-lead-note">Đổi dung lượng hoặc màu sắc ngay trên từng cột để cập nhật giá và thông số tức thì.</p>
                        </div>
                        <div class="cmp-legend-box">
                            <div class="cmp-legend-title">
                                <i class="ph-fill ph-crown-simple" aria-hidden="true"></i>
                                <span>Huy hiệu Vượt trội</span>
                            </div>
                            <div>Tự động đánh dấu giá tốt hơn hoặc phần cứng cao hơn khi đối chiếu từ 2 máy.</div>
                        </div>
                    </div>

                    @foreach($dsSp as $sp)
                        @php
                            $btChon = $sp['bien_the_dang_chon'] ?? [];
                            $conHangCol = (int) ($btChon['ton_kho'] ?? 1) > 0;
                            $pctGiam = (int) ($btChon['phan_tram_giam'] ?? 0);
                        @endphp
                        <div class="cmp-prod-col" data-cmp-product-id="{{ $sp['product_id'] }}">
                            <button
                                type="button"
                                class="cmp-col-remove"
                                data-cmp-remove="{{ $sp['item_id'] }}"
                                title="Xóa khỏi bảng so sánh"
                                aria-label="Xóa {{ $sp['ten'] }} khỏi bảng so sánh"
                            >
                                <i class="ph ph-x" aria-hidden="true"></i>
                            </button>

                            <a href="{{ url('/san-pham/'.$sp['slug']) }}" class="cmp-prod-stage">
                                <img src="{{ asset(ltrim($sp['anh_dai_dien'], '/')) }}" alt="{{ $sp['ten'] }}" loading="lazy">
                            </a>

                            <div class="cmp-prod-brand">{{ $sp['thuong_hieu'] ?? '' }}</div>
                            <a href="{{ url('/san-pham/'.$sp['slug']) }}" class="cmp-prod-name">{{ $sp['ten'] }}</a>

                            <div class="cmp-prod-price-row">
                                <span class="cmp-prod-price so-lieu">{{ $btChon['gia_ban_hien_thi'] ?? \App\Helpers\DinhDangHelper::tienVnd($btChon['gia_ban'] ?? 0) }}</span>
                                @if($pctGiam > 0)
                                    <span class="cmp-prod-orig so-lieu">{{ $btChon['gia_goc_hien_thi'] ?? \App\Helpers\DinhDangHelper::tienVnd($btChon['gia_goc'] ?? 0) }}</span>
                                    <span class="cmp-prod-pct so-lieu">-{{ $pctGiam }}%</span>
                                @endif
                            </div>

                            <div class="cmp-variant-wrap">
                                <label class="cmp-variant-label" for="cmp-variant-{{ $sp['item_id'] }}">Phiên bản cấu hình</label>
                                <select
                                    id="cmp-variant-{{ $sp['item_id'] }}"
                                    class="form-select cmp-variant-select"
                                    data-cmp-variant-select="{{ $sp['item_id'] }}"
                                >
                                    @foreach($sp['danh_sach_bien_the'] as $bt)
                                        <option value="{{ $bt['id'] }}" @selected((int) $bt['id'] === (int) ($btChon['id'] ?? 0))>
                                            {{ $bt['ten'] }} — {{ $bt['gia_ban_hien_thi'] ?? \App\Helpers\DinhDangHelper::tienVnd($bt['gia_ban']) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="cmp-prod-actions">
                                <button
                                    type="button"
                                    class="cmp-btn-buy-now"
                                    data-cmp-buy-now
                                    data-variant-id="{{ $btChon['id'] ?? '' }}"
                                    @disabled(!$conHangCol)
                                >
                                    <i class="ph ph-shopping-bag" aria-hidden="true"></i>
                                    <span>{{ $conHangCol ? 'Mua ngay' : 'Tạm hết' }}</span>
                                </button>
                                <a href="{{ url('/san-pham/'.$sp['slug']) }}" class="cmp-btn-detail">Chi tiết</a>
                            </div>
                        </div>
                    @endforeach

                    @if($coCotThem)
                        <div class="cmp-add-slot-col {{ $soLuongSp === 2 ? 'hide-on-mobile-pair' : '' }}">
                            <button type="button" class="cmp-add-slot-btn" data-cmp-open-modal="1">
                                <span class="cmp-add-slot-icon"><i class="ph ph-plus" aria-hidden="true"></i></span>
                                <span class="cmp-add-slot-title">Thêm điện thoại so sánh</span>
                                <span class="cmp-add-slot-desc">Chọn thêm tối đa {{ 3 - $soLuongSp }} máy nữa để đối chiếu</span>
                            </button>
                        </div>
                    @endif
                </div>

                @if($soLuongSp === 2)
                    <div class="cmp-mobile-add-strip">
                        <button type="button" data-cmp-open-modal="1">
                            <i class="ph ph-plus-circle" aria-hidden="true"></i>
                            <span>Thêm điện thoại thứ 3 để so sánh</span>
                        </button>
                    </div>
                @endif

                {{-- Thân bảng nhóm thông số kỹ thuật --}}
                <div class="cmp-spec-body">
                    @foreach($nhomThongSo as $nhom)
                        <section class="cmp-spec-group">
                            <div class="cmp-spec-group-bar">
                                <i class="{{ $nhomIconMap[$nhom['nhom']] ?? 'ph-duotone ph-sliders-horizontal' }}" aria-hidden="true"></i>
                                <span>{{ $nhom['nhom'] }}</span>
                            </div>

                            @foreach($nhom['hang'] as $hang)
                                @php
                                    $noiBatList = $hang['noi_bat_index'] ?? [];
                                    $laSoLieu = ! empty($hang['la_so_lieu']);
                                @endphp
                                <div class="cmp-spec-row {{ $hang['co_khac_biet'] ? 'hang-khac-nhau' : 'hang-giong-nhau' }}">
                                    <div class="cmp-spec-label">{{ $hang['ten'] }}</div>
                                    @foreach($hang['gia_tri'] as $colIdx => $gt)
                                        @php $laThang = in_array($colIdx, $noiBatList, true); @endphp
                                        <div class="cmp-spec-val {{ $laThang ? 'is-winner' : '' }} {{ $colIdx === $soLuongSp - 1 ? 'is-mobile-last' : '' }}">
                                            <span class="{{ $laSoLieu ? 'so-lieu' : '' }}">{{ $gt }}</span>
                                            @if($laThang)
                                                <span class="cmp-winner-badge">
                                                    <i class="ph-fill ph-crown-simple" aria-hidden="true"></i>
                                                    <span>Vượt trội</span>
                                                </span>
                                            @endif
                                        </div>
                                    @endforeach
                                    @if($coCotThem)
                                        <div class="cmp-spec-val is-empty-placeholder" aria-hidden="true">—</div>
                                    @endif
                                </div>
                            @endforeach
                        </section>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    {{-- 4. Gợi ý thêm nhanh điện thoại vào bảng so sánh --}}
    <section class="cmp-suggest-card">
        <div class="tieu-de-khoi">
            <h2>
                <i class="ph-duotone ph-plus-circle" style="color:var(--kt-cobalt)" aria-hidden="true"></i>
                <span>Thêm nhanh điện thoại vào bảng so sánh</span>
            </h2>
            <a href="{{ url('/dien-thoai') }}" class="xem-tat-ca">Xem toàn bộ danh mục</a>
        </div>
        <div class="cmp-suggest-grid">
            @foreach($goiY as $spGoiY)
                @php
                    $btGoiY = $spGoiY->defaultVariant ?? $spGoiY->variants->first();
                    $daCo = in_array((int) $spGoiY->id, $dangSoSanhIds, true);
                @endphp
                <article class="cmp-suggest-item">
                    <a href="{{ url('/san-pham/'.$spGoiY->slug) }}" class="cmp-suggest-thumb">
                        <img src="{{ asset(ltrim($spGoiY->primaryImage?->image_url ?? 'hinh_anh/san_pham/placeholder-phone.png', '/')) }}" alt="{{ $spGoiY->name }}" loading="lazy">
                    </a>
                    <a href="{{ url('/san-pham/'.$spGoiY->slug) }}" class="cmp-suggest-name">{{ $spGoiY->name }}</a>
                    <div class="cmp-suggest-price so-lieu">{{ \App\Helpers\DinhDangHelper::tienVnd($btGoiY?->sale_price ?? 0) }}</div>
                    <button
                        type="button"
                        class="cmp-suggest-btn"
                        data-cmp-suggest-add="{{ $spGoiY->id }}"
                        data-variant-id="{{ $btGoiY?->id }}"
                        @disabled($daCo || $soLuongSp >= 3)
                    >
                        <i class="ph {{ $daCo ? 'ph-check-circle' : 'ph-plus' }}" aria-hidden="true"></i>
                        <span>{{ $daCo ? 'Đang so sánh' : ($soLuongSp >= 3 ? 'Đã đủ 3 máy' : 'Đưa vào so sánh') }}</span>
                    </button>
                </article>
            @endforeach
        </div>
    </section>
</div>

{{-- Modal Tìm kiếm nhanh thêm điện thoại vào bảng so sánh --}}
<div class="modal fade" id="kt-compare-add-modal" tabindex="-1" aria-labelledby="kt-compare-add-modal-label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content cmp-modal-content">
            <div class="modal-header cmp-modal-header">
                <h2 class="modal-title cmp-modal-title" id="kt-compare-add-modal-label">
                    <i class="ph-duotone ph-magnifying-glass" aria-hidden="true"></i>
                    <span>Tìm điện thoại để so sánh</span>
                </h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng cửa sổ"></button>
            </div>
            <div class="modal-body cmp-modal-body">
                <div class="cmp-modal-search-box">
                    <i class="ph ph-magnifying-glass" aria-hidden="true"></i>
                    <input
                        type="search"
                        id="kt-compare-modal-search"
                        placeholder="Nhập tên điện thoại (iPhone 16, S25 Ultra, Xiaomi...)"
                        autocomplete="off"
                        aria-label="Tìm điện thoại để thêm vào bảng so sánh"
                    >
                </div>
                <div id="kt-compare-modal-status" class="cmp-modal-status">Gợi ý điện thoại nổi bật phù hợp để so sánh</div>
                <div id="kt-compare-modal-results" class="cmp-modal-results"></div>
            </div>
        </div>
    </div>
</div>

<script type="application/json" id="kt-compare-initial-data">{!! json_encode($maTran, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endsection

@push('scripts')
    <script src="{{ asset('js/so_sanh_flagship.js') }}"></script>
@endpush
