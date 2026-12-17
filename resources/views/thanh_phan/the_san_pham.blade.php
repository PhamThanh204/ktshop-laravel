@php
    $bienThe = $sp->defaultVariant ?? $sp->variants->first();
    $giaGoc = (float) ($bienThe?->original_price ?? 0);
    $giaBan = (float) ($bienThe?->sale_price ?? 0);
    $giamPct = \App\Helpers\DinhDangHelper::phanTramGiam($giaGoc, $giaBan);
    $anh = $sp->primaryImage?->image_url ?? '/hinh_anh/san_pham/placeholder-phone.png';
    $bienTheTheoRom = $sp->variants->unique('storage')->take(3)->values();
    $thongSoNhanh = $sp->specifications
        ->filter(fn ($s) => in_array($s->attribute?->name, ['Kích thước màn hình', 'Tần số quét', 'Dung lượng pin'], true))
        ->take(3);
    $dsYeuThich = $yeuThichIds ?? session('kt_yeu_thich_ids', []);
    $daYeuThich = is_array($dsYeuThich) && in_array((int) $sp->id, array_map('intval', $dsYeuThich), true);
    $dsSoSanhIds = collect($soSanhHeader['san_pham'] ?? [])->pluck('product_id')->map(fn ($id) => (int) $id)->all();
    $dangSoSanh = in_array((int) $sp->id, $dsSoSanhIds, true);
    $conHang = $bienThe && (int) $bienThe->stock_quantity > 0;
    $luotXem = (int) ($sp->tong_luot_xem ?? $sp->viewCounter?->view_count ?? 0);
    $hienLuotXem = (bool) ($hienLuotXem ?? false);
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
        <img src="{{ asset(ltrim($anh, '/')) }}" alt="{{ $sp->name }}" width="240" height="240" loading="lazy">
    </a>

    @if($bienTheTheoRom->isNotEmpty())
        <div class="nhan-bo-nho-nhom" role="group" aria-label="Chọn dung lượng">
            @foreach($bienTheTheoRom as $bt)
                @php
                    $btGoc = (float) $bt->original_price;
                    $btBan = (float) $bt->sale_price;
                    $btPct = \App\Helpers\DinhDangHelper::phanTramGiam($btGoc, $btBan);
                @endphp
                <button
                    type="button"
                    class="nut-rom-the {{ $bt->id === $bienThe?->id ? 'active' : '' }}"
                    data-card-variant-id="{{ $bt->id }}"
                    data-card-sale="{{ \App\Helpers\DinhDangHelper::tienVnd($btBan) }}"
                    data-card-orig="{{ $btPct > 0 ? \App\Helpers\DinhDangHelper::tienVnd($btGoc) : '' }}"
                    data-card-pct="{{ $btPct }}"
                    data-card-stock="{{ (int) $bt->stock_quantity }}"
                >{{ $bt->storage }}</button>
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

        <div class="danh-gia-va-so-sanh">
            @if((float) $sp->avg_rating > 0)
                <span class="sao-danh-gia">
                    <i class="ph-fill ph-star" aria-hidden="true"></i>
                    <strong>{{ number_format((float) $sp->avg_rating, 1) }}</strong>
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
