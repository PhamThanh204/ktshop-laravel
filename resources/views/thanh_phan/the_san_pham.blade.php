@php
    $bienThe = $sp->defaultVariant ?? $sp->variants->first();
    $giaGoc = (float) ($bienThe?->original_price ?? 0);
    $giaBan = (float) ($bienThe?->sale_price ?? 0);
    $giamPct = \App\Helpers\DinhDangHelper::phanTramGiam($giaGoc, $giaBan);
    $anh = $sp->primaryImage?->image_url ?? '/hinh_anh/san_pham/placeholder-phone.png';
    $bienTheTheoRom = $sp->variants->filter(fn ($v) => !empty($v->storage))->unique('storage')->take(3)->values();
    $bienTheTheoMau = $sp->variants->filter(fn ($v) => !empty($v->color))->unique('color')->take(5)->values();
    $anhTheoBienThe = $sp->relationLoaded('images')
        ? $sp->images->whereNotNull('variant_id')->keyBy('variant_id')
        : collect();

    $thongSoNhanh = $sp->specifications
        ->filter(fn ($s) => in_array($s->attribute?->name, ['Kích thước màn hình', 'Tần số quét', 'Dung lượng pin'], true))
        ->take(3);
    $dsYeuThich = $yeuThichIds ?? session('kt_yeu_thich_ids', []);
    $daYeuThich = is_array($dsYeuThich) && in_array((int) $sp->id, array_map('intval', $dsYeuThich), true);
    $dsSoSanhIds = array_map(static fn (array $item): int => (int) ($item['product_id'] ?? 0), $soSanhHeader['san_pham'] ?? []);
    $dangSoSanh = in_array((int) $sp->id, $dsSoSanhIds, true);
    $conHang = $bienThe && (int) $bienThe->stock_quantity > 0;
    $hienLuotXem = (bool) ($hienLuotXem ?? false);
    $luotXem = $hienLuotXem
        ? (int) ($sp->tong_luot_xem ?? ($sp->relationLoaded('viewCounter') ? $sp->viewCounter?->view_count : 0) ?? 0)
        : 0;
    $laFlashSale = (bool) ($laFlashSale ?? false);

    $diemSao = (float) ($sp->avg_rating ?? 0);
    $soSaoDay = (int) round($diemSao);

    $daBan = (int) ($sp->sold_count ?? 0);
    $tongTon = (int) $sp->variants->sum('stock_quantity');
    $tongSuat = max(1, $daBan + $tongTon);
    $pctFlash = max(20, min(94, (int) round(($daBan / $tongSuat) * 100)));

    $mapHexMau = static function (?string $tenMau): string {
        $m = mb_strtolower(trim((string) $tenMau));
        return match (true) {
            str_contains($m, 'sa mạc') || str_contains($m, 'đồng') => '#C5A07D',
            str_contains($m, 'titan tự nhiên') || str_contains($m, 'xám titan') || str_contains($m, 'titan xám') => '#A8A39B',
            str_contains($m, 'titan trắng') || str_contains($m, 'trắng') || str_contains($m, 'bạch kim') => '#F1F5F9',
            str_contains($m, 'titan đen') || str_contains($m, 'đen') => '#1E242B',
            str_contains($m, 'bạc') => '#CBD5E1',
            str_contains($m, 'xám') => '#64748B',
            str_contains($m, 'mòng két') => '#3D8C89',
            str_contains($m, 'lưu ly') || str_contains($m, 'ultramarine') => '#5D6FE8',
            str_contains($m, 'xanh lá') || str_contains($m, 'xanh rêu') || str_contains($m, 'xanh lục') => '#2E6F52',
            str_contains($m, 'xanh nhạt') || str_contains($m, 'xanh băng') => '#93C5FD',
            str_contains($m, 'xanh') => '#2A4E8C',
            str_contains($m, 'vàng') || str_contains($m, 'kem') => '#E8C988',
            str_contains($m, 'cam') => '#EB7F31',
            str_contains($m, 'hồng') => '#F0A6C4',
            str_contains($m, 'tím') => '#9B87D4',
            str_contains($m, 'đỏ') => '#972828',
            default => '#7C8594',
        };
    };
@endphp

<article class="the-san-pham" data-product-card="{{ $sp->id }}">
    <div class="the-san-pham-top">
        <div class="the-san-pham-badges">
            <span class="badge-tra-gop">Trả góp 0%</span>
            <span class="badge-giam-gia" data-card-discount @if($giamPct <= 0) style="display:none" @endif>-{{ $giamPct }}%</span>
            @if($hienLuotXem && $luotXem > 0)
                <span class="badge-luot-xem" title="{{ number_format($luotXem, 0, ',', '.') }} lượt xem">
                    <i class="ph ph-eye" aria-hidden="true"></i>
                    <span>{{ number_format($luotXem, 0, ',', '.') }}</span>
                </span>
            @endif
        </div>
        <button
            type="button"
            class="nut-yeu-thich {{ $daYeuThich ? 'da-thich' : '' }}"
            data-toggle-yeu-thich="{{ $sp->id }}"
            data-variant-id="{{ $bienThe?->id }}"
            data-bs-toggle="tooltip"
            data-bs-placement="top"
            aria-label="{{ $daYeuThich ? 'Bỏ yêu thích' : 'Lưu vào yêu thích' }}"
            title="{{ $daYeuThich ? 'Bỏ yêu thích' : 'Lưu vào yêu thích' }}"
        >
            <i class="{{ $daYeuThich ? 'ph-fill' : 'ph' }} ph-heart" aria-hidden="true"></i>
        </button>
    </div>

    <a href="{{ url('/san-pham/'.$sp->slug) }}" class="anh-san-pham-khung">
        <img src="{{ asset(ltrim($anh, '/')) }}" alt="{{ $sp->name }}" width="240" height="240" loading="lazy" decoding="async">
    </a>

    @if($bienTheTheoRom->isNotEmpty())
        <div class="nhan-bo-nho-nhom" role="group" aria-label="Chọn dung lượng">
            @foreach($bienTheTheoRom as $bt)
                @php
                    $btGoc = (float) $bt->original_price;
                    $btBan = (float) $bt->sale_price;
                    $btPct = \App\Helpers\DinhDangHelper::phanTramGiam($btGoc, $btBan);
                    $btImg = $anhTheoBienThe->get($bt->id)?->image_url;
                @endphp
                <button
                    type="button"
                    class="nut-rom-the {{ $bt->storage === $bienThe?->storage ? 'active' : '' }}"
                    data-card-variant-id="{{ $bt->id }}"
                    data-card-rom="{{ $bt->storage }}"
                    data-card-color="{{ $bt->color }}"
                    @if($btImg) data-card-img="{{ asset(ltrim($btImg, '/')) }}" @endif
                    data-card-sale="{{ \App\Helpers\DinhDangHelper::tienVnd($btBan) }}"
                    data-card-orig="{{ $btPct > 0 ? \App\Helpers\DinhDangHelper::tienVnd($btGoc) : '' }}"
                    data-card-pct="{{ $btPct }}"
                    data-card-stock="{{ (int) $bt->stock_quantity }}"
                >{{ $bt->storage }}</button>
            @endforeach
        </div>
    @endif

    @if($bienTheTheoMau->isNotEmpty())
        <div class="the-sp-colors" role="group" aria-label="Chọn màu sắc">
            @foreach($bienTheTheoMau as $btMau)
                @php
                    $mGoc = (float) $btMau->original_price;
                    $mBan = (float) $btMau->sale_price;
                    $mPct = \App\Helpers\DinhDangHelper::phanTramGiam($mGoc, $mBan);
                    $mImg = $anhTheoBienThe->get($btMau->id)?->image_url;
                    $mActive = $btMau->color === $bienThe?->color;
                @endphp
                <button
                    type="button"
                    class="the-sp-color-dot {{ $mActive ? 'active' : '' }}"
                    data-card-variant-id="{{ $btMau->id }}"
                    data-card-rom="{{ $btMau->storage }}"
                    data-card-color="{{ $btMau->color }}"
                    @if($mImg) data-card-img="{{ asset(ltrim($mImg, '/')) }}" @endif
                    data-card-sale="{{ \App\Helpers\DinhDangHelper::tienVnd($mBan) }}"
                    data-card-orig="{{ $mPct > 0 ? \App\Helpers\DinhDangHelper::tienVnd($mGoc) : '' }}"
                    data-card-pct="{{ $mPct }}"
                    data-card-stock="{{ (int) $btMau->stock_quantity }}"
                    aria-label="Màu {{ $btMau->color }}"
                    aria-pressed="{{ $mActive ? 'true' : 'false' }}"
                    title="{{ $btMau->color }}"
                >
                    <span style="background-color:{{ $mapHexMau($btMau->color) }}"></span>
                </button>
            @endforeach
        </div>
    @endif

    <h3 class="ten-san-pham">
        <a href="{{ url('/san-pham/'.$sp->slug) }}">{{ $sp->name }}</a>
    </h3>

    <div class="thong-so-chip-nhom">
        @foreach($thongSoNhanh as $ts)
            <span class="thong-so-chip">{{ $ts->spec_value }}</span>
        @endforeach
    </div>

    <div class="the-san-pham-day">
        <div class="gia-san-pham">
            <span class="gia-ban" data-card-price>{{ \App\Helpers\DinhDangHelper::tienVnd($giaBan) }}</span>
            <span class="gia-goc" data-card-orig-price @if($giamPct <= 0) style="display:none" @endif>{{ $giamPct > 0 ? \App\Helpers\DinhDangHelper::tienVnd($giaGoc) : '' }}</span>
        </div>

        @if($laFlashSale)
            <div class="kt-flash-progress" aria-label="Tiến độ ưu đãi">
                <div class="kt-flash-progress-track">
                    <div class="kt-flash-progress-fill" style="width:{{ $pctFlash }}%"></div>
                    <span class="kt-flash-progress-label {{ $pctFlash >= 52 ? 'is-light-text' : '' }}">
                        <i class="ph-fill ph-flame" aria-hidden="true"></i>
                        <span>{{ $daBan > 0 ? 'Đã bán '.$daBan : 'Còn '.$tongTon.' suất' }}</span>
                    </span>
                </div>
            </div>
        @endif

        <div class="danh-gia-va-so-sanh">
            @if($diemSao > 0)
                <span class="sao-danh-gia" aria-label="Đánh giá {{ number_format($diemSao, 1) }} trên 5 sao">
                    <span class="the-sp-stars" aria-hidden="true">
                        @for($s = 1; $s <= 5; $s++)
                            <i class="{{ $s <= $soSaoDay ? 'ph-fill ph-star' : 'ph ph-star is-empty' }}"></i>
                        @endfor
                    </span>
                    <strong class="so-lieu">{{ number_format($diemSao, 1) }}</strong>
                    <small>({{ $sp->review_count }})</small>
                </span>
            @else
                <span class="chu-mo">Chính hãng VN</span>
            @endif
            <button
                type="button"
                class="nut-so-sanh-icon {{ $dangSoSanh ? 'dang-so-sanh' : '' }}"
                data-them-so-sanh="{{ $sp->id }}"
                data-variant-id="{{ $bienThe?->id }}"
                data-bs-toggle="tooltip"
                data-bs-placement="top"
                title="So sánh sản phẩm"
                aria-label="So sánh sản phẩm"
            >
                <i class="{{ $dangSoSanh ? 'ph-fill' : 'ph' }} ph-scales" aria-hidden="true"></i>
            </button>
        </div>

        <div class="the-san-pham-hanh-dong">
            <button
                type="button"
                class="nut-them-gio-the"
                data-card-add-cart
                data-variant-id="{{ $bienThe?->id }}"
                @if(!$conHang) disabled @endif
            >
                <i class="ph ph-shopping-cart-simple" aria-hidden="true"></i>
                <span>Thêm giỏ</span>
            </button>
            <button
                type="button"
                class="nut-mua-ngay-the"
                data-card-buy-now
                data-variant-id="{{ $bienThe?->id }}"
                @if(!$conHang) disabled @endif
            >
                <span>{{ $conHang ? 'Mua ngay' : 'Hết hàng' }}</span>
            </button>
        </div>
    </div>
</article>
