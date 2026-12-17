@extends('bo_cuc.khach_hang')

@section('tieu_de', 'KT Shop - Điện thoại chính hãng giá tốt • Kho IMEI điện tử')

@section('noi_dung')
<div class="khung-chinh">
    {{-- 1. HERO EDITORIAL SLIDER + 2 THẺ ƯU ĐÃI BÊN PHẢI --}}
    <section class="khu-hero" aria-label="Khuyến mãi nổi bật">
        <div class="slider-chinh">
            <div class="slider-track" id="kt-hero-track">
                @foreach($heroBanners as $banner)
                    <a href="{{ url($banner->link_url ?: '/dien-thoai') }}" class="slider-item">
                        <div class="hero-editorial-slide">
                            <div class="hero-editorial-copy">
                                @if($banner->badge_text)
                                    <span class="hero-editorial-badge">
                                        <i class="ph-duotone ph-sparkle" aria-hidden="true"></i>
                                        <span>{{ $banner->badge_text }}</span>
                                    </span>
                                @endif
                                <h2 class="hero-editorial-title">{{ $banner->title }}</h2>
                                @if($banner->subtitle)
                                    <p class="hero-editorial-sub">{{ $banner->subtitle }}</p>
                                @endif
                                <span class="btn btn-kt-cta btn-sm px-3 py-2 d-inline-flex align-items-center gap-2">
                                    <span>Khám phá ngay</span>
                                    <i class="ph-duotone ph-arrow-right" aria-hidden="true"></i>
                                </span>
                            </div>
                            <div class="hero-editorial-media">
                                <img src="{{ asset(ltrim($banner->image_url, '/')) }}" alt="{{ $banner->title }}" width="460" height="270">
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
            @if($heroBanners->count() > 1)
                <button type="button" class="slider-nut truoc" id="kt-hero-prev" aria-label="Slide trước">
                    <i class="ph-duotone ph-caret-left" aria-hidden="true"></i>
                </button>
                <button type="button" class="slider-nut sau" id="kt-hero-next" aria-label="Slide tiếp">
                    <i class="ph-duotone ph-caret-right" aria-hidden="true"></i>
                </button>
                <div class="slider-cham" id="kt-hero-dots">
                    @foreach($heroBanners as $idx => $banner)
                        <button type="button" class="{{ $idx === 0 ? 'active' : '' }}" aria-label="Chuyển tới slide {{ $idx + 1 }}"></button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="banner-ben-phai">
            @foreach($sideBanners->take(2) as $side)
                <a href="{{ url($side->link_url ?: '/dien-thoai') }}" class="side-promo-card">
                    <div class="side-promo-noi-dung">
                        @if($side->badge_text)
                            <span class="side-promo-badge">{{ $side->badge_text }}</span>
                        @endif
                        <h3 class="side-promo-tieu-de">{{ $side->title }}</h3>
                        @if($side->subtitle)
                            <p class="side-promo-mo-ta">{{ $side->subtitle }}</p>
                        @endif
                    </div>
                    <div class="side-promo-anh">
                        <img src="{{ asset(ltrim($side->image_url, '/')) }}" alt="{{ $side->title }}" width="80" height="80" loading="lazy">
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    {{-- 2. DẢI LOGO THƯƠNG HIỆU NHANH (VECTOR SVG SẮC NÉT) --}}
    <section class="dai-thuong-hieu" aria-label="Chọn theo thương hiệu">
        @foreach($thuongHieu as $th)
            <a href="{{ url('/thuong-hieu/'.$th->slug) }}" class="the-thuong-hieu" title="Điện thoại {{ $th->name }}">
                @include('thanh_phan.logo_thuong_hieu', ['slug' => $th->slug, 'ten' => $th->name])
            </a>
        @endforeach
    </section>

    {{-- 3. FLASH SALE 2027 AQUA SPLASH + CORAL + ĐỒNG HỒ ĐẾM NGƯỢC LIVE --}}
    <section class="khoi-noi-dung khoi-flash-sale">
        <div class="flash-sale-head">
            <div class="flash-sale-left">
                <h2 class="d-inline-flex align-items-center gap-2 mb-0" style="color:#FFFFFF;font-size:20px;font-weight:800">
                    <i class="ph-duotone ph-lightning" style="color:var(--color-accent-warm)" aria-hidden="true"></i>
                    <span>Ưu đãi giảm sốc hôm nay</span>
                </h2>
                <span class="flash-sale-pill">Giá tốt trong ngày</span>
                <div class="flash-sale-countdown" id="kt-flash-countdown" aria-label="Thời gian kết thúc ưu đãi hôm nay">
                    <span>Kết thúc sau</span>
                    <span class="flash-sale-boxes">
                        <span class="flash-sale-unit" id="kt-flash-h">00</span>
                        <span class="flash-sale-sep">:</span>
                        <span class="flash-sale-unit" id="kt-flash-m">00</span>
                        <span class="flash-sale-sep">:</span>
                        <span class="flash-sale-unit" id="kt-flash-s">00</span>
                    </span>
                </div>
            </div>
            <a href="{{ url('/dien-thoai?giam_gia=1&sap_xep=giam_sau') }}" class="xem-tat-ca d-inline-flex align-items-center gap-1">
                <span>Xem tất cả ưu đãi</span>
                <i class="ph-duotone ph-caret-right" aria-hidden="true"></i>
            </a>
        </div>
        <div class="luoi-san-pham">
            @foreach($giaSoc as $sp)
                @include('thanh_phan.the_san_pham', ['sp' => $sp])
            @endforeach
        </div>
    </section>

    {{-- 4. DẢI CAM KẾT KHO IMEI ĐIỆN TỬ --}}
    @if($stripBanners->isNotEmpty())
        @php $strip = $stripBanners->first(); @endphp
        <section class="dai-cam-ket-banner">
            <div class="d-flex align-items-center gap-3">
                <span class="the-cam-ket-ico" style="background:rgba(245,158,11,0.14);color:var(--kt-gold)">
                    <i class="ph-duotone ph-shield-check" aria-hidden="true"></i>
                </span>
                <div>
                    <h3>{{ $strip->title }}</h3>
                    <p>{{ $strip->subtitle }}</p>
                </div>
            </div>
            <a href="{{ url($strip->link_url ?: '/so-sanh') }}" class="btn btn-kt-cta btn-sm px-3 py-2 text-nowrap d-inline-flex align-items-center gap-2">
                <i class="ph-duotone ph-scales" aria-hidden="true"></i>
                <span>So sánh máy ngay</span>
            </a>
        </section>
    @endif

    {{-- 5. ĐIỆN THOẠI CAO CẤP NỔI BẬT --}}
    <section class="khoi-noi-dung">
        <div class="tieu-de-khoi">
            <h2 class="d-inline-flex align-items-center gap-2">
                <i class="ph-duotone ph-fire" style="color:var(--sa-chinh)" aria-hidden="true"></i>
                <span>Điện thoại cao cấp nổi bật</span>
            </h2>
            <a href="{{ url('/dien-thoai?sap_xep=noi_bat') }}" class="xem-tat-ca d-inline-flex align-items-center gap-1">
                <span>Xem tất cả</span>
                <i class="ph-duotone ph-caret-right" aria-hidden="true"></i>
            </a>
        </div>
        <div class="luoi-san-pham">
            @foreach($noiBat as $sp)
                @include('thanh_phan.the_san_pham', ['sp' => $sp])
            @endforeach
        </div>
    </section>

    {{-- 6. BÁN CHẠY NHẤT TẠI KT SHOP --}}
    <section class="khoi-noi-dung">
        <div class="tieu-de-khoi">
            <h2 class="d-inline-flex align-items-center gap-2">
                <i class="ph-duotone ph-trophy" style="color:var(--sa-bo-sung)" aria-hidden="true"></i>
                <span>Bán chạy nhất tại KT Shop</span>
            </h2>
            <a href="{{ url('/dien-thoai?sap_xep=ban_chay') }}" class="xem-tat-ca d-inline-flex align-items-center gap-1">
                <span>Xem bảng xếp hạng</span>
                <i class="ph-duotone ph-caret-right" aria-hidden="true"></i>
            </a>
        </div>
        <div class="luoi-san-pham">
            @foreach($banChay as $sp)
                @include('thanh_phan.the_san_pham', ['sp' => $sp])
            @endforeach
        </div>
    </section>

    {{-- 6B. ĐIỆN THOẠI XEM NHIỀU NHẤT --}}
    @if(($xemNhieu ?? collect())->isNotEmpty())
        <section class="khoi-noi-dung">
            <div class="tieu-de-khoi">
                <h2 class="d-inline-flex align-items-center gap-2">
                    <i class="ph-duotone ph-eye" style="color:var(--sa-tuong-tac)" aria-hidden="true"></i>
                    <span>Điện thoại xem nhiều nhất</span>
                </h2>
                <a href="{{ url('/dien-thoai?sap_xep=noi_bat') }}" class="xem-tat-ca d-inline-flex align-items-center gap-1">
                    <span>Xem tất cả</span>
                    <i class="ph-duotone ph-caret-right" aria-hidden="true"></i>
                </a>
            </div>
            <div class="luoi-san-pham">
                @foreach($xemNhieu as $sp)
                    @include('thanh_phan.the_san_pham', ['sp' => $sp, 'hienLuotXem' => true])
                @endforeach
            </div>
        </section>
    @endif

    {{-- 6C. SẢN PHẨM BẠN ĐÃ XEM (TỰ ẨN KHI CHƯA XEM MÁY NÀO) --}}
    @if(($daXem ?? collect())->isNotEmpty())
        <section class="khoi-noi-dung" id="kt-khoi-da-xem">
            <div class="tieu-de-khoi">
                <h2 class="d-inline-flex align-items-center gap-2">
                    <i class="ph-duotone ph-clock-counter-clockwise" style="color:var(--ss-xanh-dam)" aria-hidden="true"></i>
                    <span>Sản phẩm bạn đã xem</span>
                </h2>
                <button type="button" id="kt-xoa-lich-su-xem" class="nut nut-vien nut-nho d-inline-flex align-items-center gap-1">
                    <i class="ph ph-trash" aria-hidden="true"></i>
                    <span>Xóa lịch sử xem</span>
                </button>
            </div>
            <div class="luoi-san-pham">
                @foreach($daXem as $sp)
                    @include('thanh_phan.the_san_pham', ['sp' => $sp])
                @endforeach
            </div>
        </section>
    @endif

    {{-- 6D. ĐỀ XUẤT DÀNH RIÊNG CHO BẠN --}}
    @if(($deXuat ?? collect())->isNotEmpty())
        <section class="khoi-noi-dung">
            <div class="tieu-de-khoi">
                <h2 class="d-inline-flex align-items-center gap-2">
                    <i class="ph-duotone ph-sparkle" style="color:var(--sa-chinh)" aria-hidden="true"></i>
                    <span>Đề xuất dành riêng cho bạn</span>
                </h2>
                <a href="{{ url('/dien-thoai') }}" class="xem-tat-ca d-inline-flex align-items-center gap-1">
                    <span>Khám phá thêm</span>
                    <i class="ph-duotone ph-caret-right" aria-hidden="true"></i>
                </a>
            </div>
            <div class="luoi-san-pham">
                @foreach($deXuat as $sp)
                    @include('thanh_phan.the_san_pham', ['sp' => $sp])
                @endforeach
            </div>
        </section>
    @endif

    {{-- 7. CAM KẾT DỊCH VỤ (PHOSPHOR DUOTONE + 60-30-10) --}}
    <section class="mb-4" aria-label="Cam kết dịch vụ KT Shop">
        <div class="luoi-cam-ket-moi">
            <div class="the-cam-ket-moi">
                <span class="the-cam-ket-ico"><i class="ph-duotone ph-shield-check" aria-hidden="true"></i></span>
                <div>
                    <strong>Bảo hành IMEI điện tử</strong>
                    <span>Mọi máy bán ra gắn mã IMEI 15 số minh bạch, tra cứu trực tuyến 24/7.</span>
                </div>
            </div>
            <div class="the-cam-ket-moi">
                <span class="the-cam-ket-ico"><i class="ph-duotone ph-qr-code" aria-hidden="true"></i></span>
                <div>
                    <strong>Thanh toán VietQR payOS</strong>
                    <span>Quét mã xác nhận đơn hàng tức thì trong 3 giây, không lo sai nội dung.</span>
                </div>
            </div>
            <div class="the-cam-ket-moi">
                <span class="the-cam-ket-ico"><i class="ph-duotone ph-truck" aria-hidden="true"></i></span>
                <div>
                    <strong>Giao nhanh nội thành 2 giờ</strong>
                    <span>Miễn phí giao hàng toàn quốc cho mọi đơn điện thoại từ 2.000.000₫.</span>
                </div>
            </div>
            <div class="the-cam-ket-moi">
                <span class="the-cam-ket-ico"><i class="ph-duotone ph-arrows-clockwise" aria-hidden="true"></i></span>
                <div>
                    <strong>1 đổi 1 trong 30 ngày</strong>
                    <span>Lỗi phần cứng từ nhà sản xuất đổi máy mới nguyên hộp ngay lập tức.</span>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
