@extends('bo_cuc.khach_hang')

@section('tieu_de', $sanPham->name.' chính hãng giá tốt | KT Shop')
@section('mo_ta', $sanPham->short_description ?? ($sanPham->name.' chính hãng VN/A bảo hành điện tử IMEI tại KT Shop'))

@section('noi_dung')
@php
    $bienTheHienTai = $bienTheMacDinh ?? $sanPham->variants->first();
    $giaGoc = (float) ($bienTheHienTai?->original_price ?? 0);
    $giaBan = (float) ($bienTheHienTai?->sale_price ?? 0);
    $giamPct = \App\Helpers\DinhDangHelper::phanTramGiam($giaGoc, $giaBan);

    $anhMacDinhRaw = $sanPham->images->firstWhere('variant_id', $bienTheHienTai?->id)?->image_url
        ?? $sanPham->primaryImage?->image_url
        ?? $sanPham->images->first()?->image_url
        ?? '/hinh_anh/san_pham/placeholder-phone.png';
    $anhMacDinh = asset(ltrim($anhMacDinhRaw, '/'));
    $anhDuPhong = asset('hinh_anh/san_pham/placeholder-phone.png');

    $dsDungLuong = $sanPham->variants->pluck('storage')->filter()->unique()->values();
    $dsMauSac = $sanPham->variants->unique('color')->values();

    $dsYeuThich = $yeuThichIds ?? session('kt_yeu_thich_ids', []);
    $daYeuThich = is_array($dsYeuThich) && in_array((int) $sanPham->id, array_map('intval', $dsYeuThich), true);

    $dsSoSanhIds = collect($soSanhHeader['san_pham'] ?? [])->pluck('product_id')->map(fn ($id) => (int) $id)->all();
    $dangSoSanh = in_array((int) $sanPham->id, $dsSoSanhIds, true);

    $bangMaMau = static function (?string $tenMau, ?string $nhomMau = null): string {
        $m = mb_strtolower(trim((string) $tenMau));
        $map = [
            'titan sa mạc' => '#C6B098',
            'titan tự nhiên' => '#B9B4AA',
            'titan đen' => '#26272B',
            'đen titan' => '#26272B',
            'xám titan' => '#8E8E93',
            'bạc titan' => '#D1D5DB',
            'xanh lưu ly' => '#6D83F2',
            'hồng phấn' => '#F4B8D0',
            'xanh navy' => '#273A5C',
            'xanh băng' => '#B8D4E8',
            'tím lilac' => '#C7B6E6',
            'tím oải hương' => '#B8A9D9',
            'trắng sứ' => '#F3F4F6',
            'trắng ngọc trai' => '#F1F2F6',
            'xám metal' => '#6E737B',
            'bạc vũ trụ' => '#C9CFD6',
            'bạc gương' => '#D6DBE0',
            'xanh bạc' => '#A5C0D1',
            'xanh đại dương' => '#2563A8',
            'xanh dương' => '#3B82F6',
            'xanh rêu' => '#4A6352',
            'nâu cà phê' => '#6B4F3B',
            'đỏ đô' => '#8E2430',
            'vàng' => '#E5C67E',
        ];
        foreach ($map as $key => $hex) {
            if (str_contains($m, $key)) {
                return $hex;
            }
        }
        $g = mb_strtolower(trim((string) $nhomMau));
        return match (true) {
            str_contains($m, 'đen') || $g === 'đen' => '#1F2937',
            str_contains($m, 'trắng') || $g === 'trắng' => '#F3F4F6',
            str_contains($m, 'xám') || str_contains($m, 'bạc') || $g === 'xám' => '#9CA3AF',
            str_contains($m, 'xanh lá') || str_contains($m, 'rêu') => '#4B6B58',
            str_contains($m, 'xanh') || $g === 'xanh' => '#5C7FA3',
            str_contains($m, 'hồng') || $g === 'hồng' => '#F3B7C8',
            str_contains($m, 'tím') || $g === 'tím' => '#A78BFA',
            str_contains($m, 'vàng') || str_contains($m, 'kem') || str_contains($m, 'titan') => '#C8B8A2',
            default => '#64748B',
        };
    };

    $bienTheJson = $sanPham->variants->map(static function ($v): array {
        $goc = (float) $v->original_price;
        $ban = (float) $v->sale_price;
        return [
            'id' => (int) $v->id,
            'sku' => (string) $v->sku,
            'bo_nho' => (string) ($v->storage ?? ''),
            'mau_sac' => (string) ($v->color ?? ''),
            'ram' => (string) ($v->ram ?? ''),
            'gia_ban_hien_thi' => \App\Helpers\DinhDangHelper::tienVnd($ban),
            'gia_goc_hien_thi' => \App\Helpers\DinhDangHelper::tienVnd($goc),
            'phan_tram_giam' => \App\Helpers\DinhDangHelper::phanTramGiam($goc, $ban),
            'ton_kho' => (int) $v->stock_quantity,
            'con_hang' => (int) $v->stock_quantity > 0 && $v->status === 'active',
        ];
    })->values();

    $hinhAnhJson = $sanPham->images->map(static fn ($img): array => [
        'id' => (int) $img->id,
        'variant_id' => $img->variant_id ? (int) $img->variant_id : null,
        'url' => asset(ltrim((string) $img->image_url, '/')),
        'chinh' => (bool) $img->is_primary,
    ])->values();
@endphp

<div
    class="khung-chinh"
    id="kt-chi-tiet-sp"
    data-product-id="{{ $sanPham->id }}"
    data-default-variant="{{ $bienTheHienTai?->id }}"
    data-fallback-image="{{ $anhMacDinh }}"
    data-variants='@json($bienTheJson)'
    data-images='@json($hinhAnhJson)'
>
    <div class="breadcrumb">
        <a href="{{ url('/') }}">Trang chủ</a> /
        <a href="{{ url('/dien-thoai') }}">Điện thoại</a> /
        @if($sanPham->brand)
            <a href="{{ url('/dien-thoai?thuong_hieu='.$sanPham->brand->slug) }}">{{ $sanPham->brand->name }}</a> /
        @endif
        <span>{{ $sanPham->name }}</span>
    </div>

    {{-- KHUNG CHÍNH CHUẨN BỐ CỤC MẪU --}}
    <section class="ct-card-chinh">
        <div class="row g-4 g-lg-5 align-items-start">
            {{-- CỘT TRÁI: GALLERY ẢNH STICKY --}}
            <div class="col-lg-6">
                <div class="ct-gallery-sticky">
                <div class="ct-gallery-chinh">
                    <img
                        id="kt-anh-chinh"
                        src="{{ $anhMacDinh }}"
                        alt="{{ $sanPham->name }}"
                        onerror="this.onerror=null;this.src='{{ $anhDuPhong }}';"
                    >
                </div>

                @if($sanPham->images->isNotEmpty())
                    <div class="ct-gallery-thumbs" role="list" aria-label="Ảnh sản phẩm">
                        @foreach($sanPham->images as $idx => $img)
                            @php
                                $thumbUrl = asset(ltrim((string) $img->image_url, '/'));
                                $laAnhChinh = $thumbUrl === $anhMacDinh || ($idx === 0 && !$sanPham->images->contains(fn ($i) => asset(ltrim((string) $i->image_url, '/')) === $anhMacDinh));
                            @endphp
                            <button
                                type="button"
                                class="ct-thumb gallery-thumb {{ $laAnhChinh ? 'active' : '' }}"
                                data-src="{{ $thumbUrl }}"
                                data-variant-id="{{ $img->variant_id ?? '' }}"
                                aria-label="Xem ảnh {{ $idx + 1 }} của {{ $sanPham->name }}"
                            >
                                <img
                                    src="{{ $thumbUrl }}"
                                    alt="{{ $img->alt_text ?? $sanPham->name }}"
                                    loading="lazy"
                                    onerror="this.onerror=null;this.src='{{ $anhDuPhong }}';"
                                >
                            </button>
                        @endforeach
                    </div>
                @endif
                </div>
            </div>

            {{-- CỘT PHẢI: THÔNG TIN, CHỌN DUNG LƯỢNG, CHỌN MÀU SẮC, CAM KẾT & HÀNH ĐỘNG --}}
            <div class="col-lg-6">
                <div class="ct-meta-row">
                    @if($sanPham->brand)
                        <a href="{{ url('/dien-thoai?thuong_hieu='.$sanPham->brand->slug) }}" class="ct-brand-pill">
                            {{ $sanPham->brand->name }}
                        </a>
                    @endif
                    <a href="#kt-khu-danh-gia" class="ct-rating-link">
                        <i class="ph-fill ph-star" aria-hidden="true"></i>
                        <strong>{{ number_format((float) $sanPham->avg_rating, 1) }}</strong>
                        <span>({{ $sanPham->review_count }} đánh giá)</span>
                    </a>
                </div>

                <h1 class="ct-title">{{ $sanPham->name }}</h1>
                <p class="ct-subtitle">
                    <span>Chính hãng VN/A · Bảo hành {{ $sanPham->warranty_months }} tháng</span>
                    @if($bienTheHienTai?->sku)
                        <span class="ct-sku-inline">SKU: <span id="kt-sku">{{ $bienTheHienTai->sku }}</span></span>
                    @endif
                </p>

                <div class="ct-price-row">
                    <span id="kt-gia-ban" class="ct-price-main">{{ \App\Helpers\DinhDangHelper::tienVnd($giaBan) }}</span>
                    <span id="kt-gia-goc" class="ct-price-old" @if($giamPct <= 0) style="display:none" @endif>{{ $giamPct > 0 ? \App\Helpers\DinhDangHelper::tienVnd($giaGoc) : '' }}</span>
                    <span id="kt-giam-pct" class="ct-discount-pill" @if($giamPct <= 0) style="display:none" @endif>-{{ $giamPct }}%</span>
                </div>

                {{-- DUNG LƯỢNG --}}
                @if($dsDungLuong->isNotEmpty())
                    <div class="ct-option-group">
                        <div class="ct-option-label">Dung lượng</div>
                        <div class="ct-rom-list" role="group" aria-label="Chọn dung lượng">
                            @foreach($dsDungLuong as $rom)
                                <button
                                    type="button"
                                    class="ct-rom-btn {{ $rom === $bienTheHienTai?->storage ? 'active' : '' }}"
                                    data-ct-storage="{{ $rom }}"
                                >{{ $rom }}</button>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- MÀU SẮC --}}
                @if($dsMauSac->isNotEmpty())
                    <div class="ct-option-group">
                        <div class="ct-option-label">
                            Màu sắc · <span id="kt-ten-mau-chon">{{ $bienTheHienTai?->color ?? $dsMauSac->first()?->color }}</span>
                        </div>
                        <div class="ct-color-list" role="group" aria-label="Chọn màu sắc">
                            @foreach($dsMauSac as $btMau)
                                @php
                                    $tenMau = (string) ($btMau->color ?? 'Mặc định');
                                    $hexMau = $bangMaMau($tenMau, $btMau->color_group);
                                    $dangChonMau = $tenMau === ($bienTheHienTai?->color ?? '');
                                @endphp
                                <button
                                    type="button"
                                    class="ct-color-swatch {{ $dangChonMau ? 'active' : '' }}"
                                    data-ct-color="{{ $tenMau }}"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="{{ $tenMau }}"
                                    aria-label="Màu {{ $tenMau }}"
                                >
                                    <span class="ct-color-dot" style="background: {{ $hexMau }};"></span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- TRẠNG THÁI TỒN KHO --}}
                <div id="kt-ton-kho" class="ct-stock-row">
                    @if($bienTheHienTai && $bienTheHienTai->stock_quantity > 0)
                        <span class="huy-hieu huy-hieu-xanh-la">Còn hàng ({{ $bienTheHienTai->stock_quantity }} máy IMEI sẵn sàng)</span>
                    @else
                        <span class="huy-hieu huy-hieu-do">Tạm hết hàng</span>
                    @endif
                </div>

                {{-- HỘP CAM KẾT CHÍNH HÃNG --}}
                <div class="ct-cam-ket-box">
                    <div class="ct-cam-ket-title">
                        <i class="ph ph-check" aria-hidden="true"></i>
                        <span>Hàng chính hãng — Miễn phí giao hàng</span>
                    </div>
                    <p class="ct-cam-ket-desc">
                        Bảo hành {{ $sanPham->warranty_months }} tháng · Đổi mới trong 30 ngày nếu lỗi nhà sản xuất
                    </p>
                </div>

                {{-- THANH NÚT HÀNH ĐỘNG CHÍNH --}}
                <div class="ct-action-bar">
                    <button
                        type="button"
                        id="kt-them-gio"
                        class="ct-btn-gio"
                        @if(!$bienTheHienTai || $bienTheHienTai->stock_quantity <= 0) disabled @endif
                    >
                        <i class="ph ph-shopping-cart-simple" aria-hidden="true"></i>
                        <span>Thêm vào giỏ hàng</span>
                    </button>
                    <button
                        type="button"
                        id="kt-mua-ngay"
                        class="ct-btn-mua"
                        @if(!$bienTheHienTai || $bienTheHienTai->stock_quantity <= 0) disabled @endif
                    >
                        <span>Mua ngay</span>
                    </button>
                    <button
                        type="button"
                        id="kt-btn-so-sanh-ct"
                        class="ct-btn-icon {{ $dangSoSanh ? 'dang-so-sanh' : '' }}"
                        data-them-so-sanh="{{ $sanPham->id }}"
                        data-variant-id="{{ $bienTheHienTai?->id }}"
                        data-bs-toggle="tooltip"
                        data-bs-placement="top"
                        title="So sánh sản phẩm"
                        aria-label="So sánh sản phẩm"
                    >
                        <i class="{{ $dangSoSanh ? 'ph-fill' : 'ph' }} ph-scales" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="ct-btn-icon ct-btn-icon-heart {{ $daYeuThich ? 'da-thich' : '' }}"
                        data-toggle-yeu-thich="{{ $sanPham->id }}"
                        data-bs-toggle="tooltip"
                        data-bs-placement="top"
                        title="{{ $daYeuThich ? 'Bỏ yêu thích' : 'Yêu thích' }}"
                        aria-label="{{ $daYeuThich ? 'Bỏ yêu thích' : 'Yêu thích' }}"
                    >
                        <i class="{{ $daYeuThich ? 'ph-fill' : 'ph' }} ph-heart" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>
    </section>

    {{-- THÔNG SỐ KỸ THUẬT + MÔ TẢ & ĐÁNH GIÁ --}}
    <div class="row g-4 align-items-start mb-4">
        <div class="col-lg-7">
            {{-- ĐẶC ĐIỂM NỔI BẬT / MÔ TẢ --}}
            <section class="ct-section-card">
                <h2 class="ct-section-title">
                    <i class="ph-duotone ph-article" aria-hidden="true"></i>
                    <span>Đặc điểm nổi bật & Mô tả sản phẩm</span>
                </h2>
                @if($sanPham->short_description)
                    <p class="kt-text-ink" style="font-size:15px;font-weight:600;margin-bottom:10px">{{ $sanPham->short_description }}</p>
                @endif
                <div class="kt-text-muted" style="line-height:1.75;font-size:14.5px">
                    {!! nl2br(e($sanPham->description ?? 'Sản phẩm chính hãng nguyên seal, đầy đủ hóa đơn VAT và bảo hành điện tử theo IMEI tại hệ thống KT Shop.')) !!}
                </div>

                @if($sanPham->features->isNotEmpty())
                    <div class="mt-3 pt-3 border-top">
                        <div class="kt-text-ink" style="font-size:13px;font-weight:700;margin-bottom:8px">Tính năng nổi bật</div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($sanPham->features as $ft)
                                <span class="thong-so-chip">{{ $ft->name }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>

            {{-- ĐÁNH GIÁ TỪ KHÁCH HÀNG --}}
            <section class="ct-section-card" id="kt-khu-danh-gia">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
                    <div>
                        <h2 class="ct-section-title mb-1">
                            <i class="ph-fill ph-star" style="color:var(--kt-gold)" aria-hidden="true"></i>
                            <span>Đánh giá từ khách hàng</span>
                        </h2>
                        <div class="kt-text-muted" style="font-size:13.5px">
                            Trung bình <strong class="kt-text-ink so-lieu">{{ number_format((float) $sanPham->avg_rating, 1) }}/5</strong>
                            từ <span class="so-lieu">{{ $sanPham->review_count }}</span> lượt nhận xét
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="nut nut-den nut-nho" data-loc-sao="">Tất cả</button>
                        @for($s = 5; $s >= 1; $s--)
                            <button type="button" class="nut nut-vien nut-nho" data-loc-sao="{{ $s }}">
                                {{ $s }} sao ({{ $phanBoSao[$s] ?? 0 }})
                            </button>
                        @endfor
                    </div>
                </div>

                <div id="kt-danh-sach-danh-gia">
                    @forelse($danhGia as $dg)
                        <div style="border-bottom:1px solid var(--kt-border);padding:14px 0">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div class="d-flex align-items-center flex-wrap gap-2">
                                    <strong class="kt-text-ink">{{ $dg->user?->full_name ?? 'Khách hàng' }}</strong>
                                    @if($dg->is_verified_purchase)
                                        <span class="huy-hieu huy-hieu-xanh-la">
                                            <i class="ph ph-check" aria-hidden="true"></i> Đã mua tại KT Shop
                                        </span>
                                    @endif
                                </div>
                                <span class="kt-text-muted so-lieu" style="font-size:12px">{{ $dg->created_at?->format('d/m/Y H:i') }}</span>
                            </div>
                            <div class="d-flex align-items-center gap-1 my-1" style="color:var(--kt-gold);font-size:15px">
                                @for($i = 1; $i <= 5; $i++)
                                    <i class="{{ $i <= (int) $dg->rating ? 'ph-fill' : 'ph' }} ph-star" aria-hidden="true"></i>
                                @endfor
                                @if($dg->title)
                                    <strong class="kt-text-ink" style="font-size:14px;margin-left:6px">{{ $dg->title }}</strong>
                                @endif
                            </div>
                            <p class="kt-text-muted" style="margin:6px 0 0;font-size:14px">{{ $dg->comment }}</p>
                            @if($dg->admin_reply)
                                <div class="ct-review-reply">
                                    <strong>KT Shop phản hồi:</strong> {{ $dg->admin_reply }}
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-center py-4 mb-0 kt-text-muted">Chưa có đánh giá nào. Hãy là người đầu tiên nhận xét sản phẩm này.</p>
                    @endforelse
                </div>

                @auth
                    <form id="kt-form-danh-gia" class="mt-4 pt-4 border-top">
                        <h3 class="kt-text-ink" style="margin:0 0 12px;font-size:15.5px;font-weight:700">Gửi đánh giá của bạn</h3>
                        <div class="row g-3 mb-3">
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold" for="kt-dg-sao">Mức độ hài lòng</label>
                                <select id="kt-dg-sao" name="rating" class="form-select">
                                    <option value="5">5 sao — Rất hài lòng</option>
                                    <option value="4">4 sao — Hài lòng</option>
                                    <option value="3">3 sao — Bình thường</option>
                                    <option value="2">2 sao — Chưa tốt</option>
                                    <option value="1">1 sao — Không hài lòng</option>
                                </select>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label small fw-semibold" for="kt-dg-tieu-de">Tiêu đề ngắn</label>
                                <input id="kt-dg-tieu-de" type="text" name="title" class="form-control" placeholder="Ví dụ: Pin trâu, chụp ảnh sắc nét">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold" for="kt-dg-noi-dung">Nội dung đánh giá</label>
                            <textarea id="kt-dg-noi-dung" name="comment" rows="3" class="form-control" placeholder="Chia sẻ trải nghiệm thực tế sau khi sử dụng..." required></textarea>
                        </div>
                        <button type="submit" class="nut nut-xanh">Gửi đánh giá ngay</button>
                    </form>
                @else
                    <div class="mt-3 pt-3 border-top kt-text-muted" style="font-size:13.5px">
                        Vui lòng <a href="{{ url('/dang-nhap') }}" class="kt-text-accent" style="font-weight:700">đăng nhập</a> để gửi đánh giá cho sản phẩm này.
                    </div>
                @endauth
            </section>
        </div>

        {{-- CỘT PHẢI DƯỚI: THÔNG SỐ KỸ THUẬT CHI TIẾT --}}
        <div class="col-lg-5">
            <aside class="ct-section-card">
                <h2 class="ct-section-title">
                    <i class="ph-duotone ph-cpu" aria-hidden="true"></i>
                    <span>Thông số kỹ thuật chi tiết</span>
                </h2>
                @foreach($nhomThongSo as $tenNhom => $dsTs)
                    <div class="ct-spec-group-name">{{ $tenNhom }}</div>
                    <table class="ct-spec-table mb-2">
                        <tbody>
                            @foreach($dsTs as $ts)
                                <tr>
                                    <td>{{ $ts->attribute?->name }}</td>
                                    <td>{{ $ts->spec_value }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endforeach
            </aside>
        </div>
    </div>

    {{-- GỢI Ý CÙNG PHÂN KHÚC --}}
    @if(($goiYPhanKhuc ?? $lienQuan)->isNotEmpty())
        <section class="khoi-noi-dung">
            <div class="tieu-de-khoi">
                <h2>
                    <i class="ph-duotone ph-device-mobile" aria-hidden="true"></i>
                    <span>Gợi ý cùng phân khúc</span>
                </h2>
                <a href="{{ url('/dien-thoai') }}" class="xem-tat-ca">Xem tất cả</a>
            </div>
            <div class="luoi-san-pham">
                @foreach(($goiYPhanKhuc ?? $lienQuan) as $spLq)
                    @include('thanh_phan.the_san_pham', ['sp' => $spLq])
                @endforeach
            </div>
        </section>
    @endif

    {{-- BẠN VỪA XEM GẦN ĐÂY --}}
    @if(($daXemGanDay ?? collect())->isNotEmpty())
        <section class="khoi-noi-dung" id="kt-khoi-da-xem">
            <div class="tieu-de-khoi">
                <h2>
                    <i class="ph-duotone ph-clock-counter-clockwise" aria-hidden="true"></i>
                    <span>Bạn vừa xem gần đây</span>
                </h2>
                <button type="button" id="kt-xoa-lich-su-xem" class="nut nut-vien nut-nho d-inline-flex align-items-center gap-1">
                    <i class="ph ph-trash" aria-hidden="true"></i>
                    <span>Xóa lịch sử xem</span>
                </button>
            </div>
            <div class="luoi-san-pham">
                @foreach($daXemGanDay as $spDx)
                    @include('thanh_phan.the_san_pham', ['sp' => $spDx])
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/chi_tiet_san_pham.js') }}" defer></script>
@endpush
