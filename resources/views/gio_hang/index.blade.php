@extends('bo_cuc.khach_hang')

@section('tieu_de', 'Giỏ hàng của bạn | KT Shop')

@section('noi_dung')
<div class="khung-chinh" style="margin-top:20px;margin-bottom:32px" id="kt-gio-hang-wrap">
    <h1 class="tieu-de-trang mb-3">
        <i class="ph-duotone ph-shopping-cart-simple" style="color:var(--kt-accent)" aria-hidden="true"></i>
        <span>Giỏ hàng của bạn</span>
    </h1>

    @guest
        <div class="khoi-noi-dung text-center py-5 px-3">
            <img src="{{ asset('hinh_anh/bieu_tuong/empty-cart.png') }}" alt="Giỏ hàng" style="width:140px;margin:0 auto 14px">
            <h2 class="h5 fw-bold mb-2 kt-text-ink">Đăng nhập để xem và đồng bộ giỏ hàng</h2>
            <p class="kt-text-muted mb-3">Tài khoản KT Shop hỗ trợ lưu giỏ hàng, áp mã giảm giá và theo dõi bảo hành IMEI điện tử tự động.</p>
            <a href="{{ url('/dang-nhap') }}" class="nut nut-xanh">Đăng nhập ngay</a>
        </div>
    @else
        @if($gioHang['items']->isEmpty())
            <div class="khoi-noi-dung text-center py-5 px-3">
                <img src="{{ asset('hinh_anh/bieu_tuong/empty-cart.png') }}" alt="Giỏ hàng trống" style="width:140px;margin:0 auto 14px">
                <h2 class="h5 fw-bold mb-2 kt-text-ink">Giỏ hàng của bạn đang trống</h2>
                <p class="kt-text-muted mb-3">Khám phá ngay các mẫu điện thoại chính hãng nguyên seal đang có ưu đãi hôm nay.</p>
                <a href="{{ url('/dien-thoai') }}" class="nut nut-xanh d-inline-flex align-items-center gap-2">
                    <span>Tiếp tục mua sắm</span>
                    <i class="ph ph-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        @else
            <div style="display:grid;grid-template-columns:1.5fr 1fr;gap:18px;align-items:start" class="chi-tiet-hai-cot">
                <div class="khoi-noi-dung">
                    @foreach($gioHang['items'] as $item)
                        @php
                            $v = $item->variant;
                            $p = $v?->product;
                            $anh = $v?->images?->first()?->image_url ?? $p?->primaryImage?->image_url ?? '/hinh_anh/san_pham/placeholder-phone.png';
                        @endphp
                        <div data-cart-row style="display:flex;gap:14px;padding:14px 0;border-bottom:1px solid var(--kt-border);align-items:center;flex-wrap:wrap">
                            <img src="{{ asset(ltrim($anh, '/')) }}" alt="{{ $p?->name }}" class="gio-hang-anh" style="width:76px;height:76px;object-fit:contain;border-radius:10px;padding:6px">
                            <div style="flex:1;min-width:190px">
                                <a href="{{ url('/san-pham/'.($p?->slug ?? '')) }}" class="kt-text-ink" style="font-weight:700;font-size:15px">{{ $p?->name }}</a>
                                <div class="kt-text-muted" style="font-size:13px;margin:3px 0">{{ $v?->variant_name }} · SKU: <span class="so-lieu">{{ $v?->sku }}</span></div>
                                <div class="kt-text-price so-lieu" style="font-weight:800">{{ \App\Helpers\DinhDangHelper::tienVnd($v?->sale_price ?? 0) }}</div>
                            </div>
                            <div style="display:flex;align-items:center;gap:6px">
                                <button type="button" class="nut nut-vien nut-nho" data-qty-minus="{{ $item->id }}" style="width:32px;height:32px;padding:0" aria-label="Giảm số lượng">
                                    <i class="ph ph-minus" aria-hidden="true"></i>
                                </button>
                                <input type="number" readonly data-qty-input="{{ $item->id }}" value="{{ $item->quantity }}" min="1" max="{{ $v?->stock_quantity ?? 1 }}" class="o-nhap so-lieu" style="width:52px;text-align:center;padding:5px" aria-label="Số lượng">
                                <button type="button" class="nut nut-vien nut-nho" data-qty-plus="{{ $item->id }}" style="width:32px;height:32px;padding:0" aria-label="Tăng số lượng">
                                    <i class="ph ph-plus" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div style="min-width:120px;text-align:right">
                                <div data-line-total="{{ $item->id }}" class="kt-text-ink so-lieu" style="font-weight:800">{{ \App\Helpers\DinhDangHelper::tienVnd(((float) ($v?->sale_price ?? 0)) * $item->quantity) }}</div>
                                <button type="button" data-cart-remove="{{ $item->id }}" class="kt-text-price" style="border:0;background:transparent;font-size:12.5px;font-weight:700;margin-top:4px">Xóa</button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <aside class="khoi-noi-dung">
                    <h2 class="h5 fw-bold mb-3 kt-text-ink">Tóm tắt đơn hàng</h2>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="kt-text-muted">Tạm tính (<span class="so-lieu">{{ $gioHang['tong_so_luong'] }}</span> sản phẩm):</span>
                        <strong id="kt-cart-subtotal" class="so-lieu kt-text-ink">{{ \App\Helpers\DinhDangHelper::tienVnd($gioHang['tam_tinh']) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="kt-text-muted">Phí vận chuyển:</span>
                        <strong id="kt-cart-ship" class="kt-text-emerald so-lieu">{{ $gioHang['phi_van_chuyen'] > 0 ? \App\Helpers\DinhDangHelper::tienVnd($gioHang['phi_van_chuyen']) : 'Miễn phí' }}</strong>
                    </div>
                    <hr class="kt-divider">
                    <div class="d-flex justify-content-between align-items-baseline mb-3">
                        <strong class="kt-text-ink" style="font-size:15.5px">Tổng thanh toán:</strong>
                        <strong id="kt-cart-total" class="kt-text-price so-lieu" style="font-size:22px">{{ \App\Helpers\DinhDangHelper::tienVnd($gioHang['tong_thanh_toan']) }}</strong>
                    </div>

                    <a href="{{ url('/thanh-toan') }}" class="nut nut-do w-100 d-inline-flex align-items-center justify-content-center gap-2" style="padding:14px">
                        <span>Tiến hành đặt hàng</span>
                        <i class="ph ph-arrow-right" aria-hidden="true"></i>
                    </a>

                    @if($maGiamGiaGoiY->isNotEmpty())
                        <div class="mt-3 pt-3" style="border-top:1px dashed var(--kt-border-strong)">
                            <div class="fw-bold kt-text-ink mb-2 d-flex align-items-center gap-2" style="font-size:13px">
                                <i class="ph-duotone ph-ticket" style="color:var(--kt-ember-3)" aria-hidden="true"></i>
                                <span>Mã ưu đãi hiện có (áp ở bước thanh toán)</span>
                            </div>
                            @foreach($maGiamGiaGoiY as $km)
                                <div class="kt-warm-box mb-2" style="padding:8px 11px;font-size:12.5px">
                                    <strong class="so-lieu kt-text-ink">{{ $km->code }}</strong>
                                    <span class="kt-text-muted"> — {{ $km->name }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </aside>
            </div>
        @endif
    @endguest
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/gio_hang_thanh_toan.js') }}"></script>
@endpush
