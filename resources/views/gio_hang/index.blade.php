@extends('bo_cuc.khach_hang')

@section('tieu_de', 'Giỏ hàng của bạn | KT Shop')

@section('noi_dung')
<div class="khung-chinh" style="margin-top:16px" id="kt-gio-hang-wrap">
    <h1 style="margin:0 0 14px;font-size:24px;font-weight:800;display:flex;align-items:center;gap:8px"><i class="ph-duotone ph-shopping-cart-simple" style="color:var(--sa-tuong-tac)" aria-hidden="true"></i><span>Giỏ hàng của bạn</span></h1>

    @guest
        <div class="khoi-noi-dung" style="text-align:center;padding:40px 16px">
            <img src="{{ asset('hinh_anh/bieu_tuong/empty-cart.png') }}" alt="Giỏ hàng" style="width:150px;margin:0 auto 14px">
            <h3 style="margin:0 0 8px">Đăng nhập để xem và đồng bộ giỏ hàng KT Shop</h3>
            <p style="color:#6b7280;margin:0 0 18px">Tài khoản khách hàng hỗ trợ lưu giỏ hàng, áp mã giảm giá và theo dõi bảo hành IMEI tự động.</p>
            <a href="{{ url('/dang-nhap') }}" class="nut nut-vang">Đăng nhập ngay</a>
        </div>
    @else
        @if($gioHang['items']->isEmpty())
            <div class="khoi-noi-dung" style="text-align:center;padding:40px 16px">
                <img src="{{ asset('hinh_anh/bieu_tuong/empty-cart.png') }}" alt="Giỏ hàng trống" style="width:150px;margin:0 auto 14px">
                <h3 style="margin:0 0 8px">Giỏ hàng của bạn đang trống</h3>
                <p style="color:#6b7280;margin:0 0 18px">Khám phá ngay hàng chục mẫu điện thoại 5G chính hãng giá cực tốt hôm nay!</p>
                <a href="{{ url('/dien-thoai') }}" class="nut nut-vang">Tiếp tục mua sắm →</a>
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
                        <div data-cart-row style="display:flex;gap:14px;padding:14px 0;border-bottom:1px solid #f1f5f9;align-items:center;flex-wrap:wrap">
                            <img src="{{ asset(ltrim($anh, '/')) }}" alt="{{ $p?->name }}" style="width:76px;height:76px;object-fit:contain;background:#f8fafc;border-radius:10px;padding:6px">
                            <div style="flex:1;min-width:190px">
                                <a href="{{ url('/san-pham/'.($p?->slug ?? '')) }}" style="font-weight:800;font-size:15px">{{ $p?->name }}</a>
                                <div style="font-size:13px;color:#4b5563;margin:3px 0">{{ $v?->variant_name }} • SKU: {{ $v?->sku }}</div>
                                <div style="color:#d70018;font-weight:800">{{ \App\Helpers\DinhDangHelper::tienVnd($v?->sale_price ?? 0) }}</div>
                            </div>
                            <div style="display:flex;align-items:center;gap:6px">
                                <button type="button" class="nut nut-vien nut-nho" data-qty-minus="{{ $item->id }}" style="width:32px;height:32px;padding:0">−</button>
                                <input type="number" readonly data-qty-input="{{ $item->id }}" value="{{ $item->quantity }}" min="1" max="{{ $v?->stock_quantity ?? 1 }}" class="o-nhap" style="width:52px;text-align:center;padding:5px">
                                <button type="button" class="nut nut-vien nut-nho" data-qty-plus="{{ $item->id }}" style="width:32px;height:32px;padding:0">+</button>
                            </div>
                            <div style="min-width:115px;text-align:right">
                                <div data-line-total="{{ $item->id }}" style="font-weight:900;color:#111827">{{ \App\Helpers\DinhDangHelper::tienVnd(((float) ($v?->sale_price ?? 0)) * $item->quantity) }}</div>
                                <button type="button" data-cart-remove="{{ $item->id }}" style="border:0;background:transparent;color:#dc2626;font-size:12px;font-weight:700;margin-top:4px">Xóa</button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <aside class="khoi-noi-dung">
                    <h3 style="margin:0 0 14px;font-size:18px;font-weight:800">Tóm tắt đơn hàng</h3>
                    <div style="display:flex;justify-content:space-between;margin-bottom:8px">
                        <span style="color:#4b5563">Tạm tính ({{ $gioHang['tong_so_luong'] }} sản phẩm):</span>
                        <strong id="kt-cart-subtotal">{{ \App\Helpers\DinhDangHelper::tienVnd($gioHang['tam_tinh']) }}</strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;margin-bottom:8px">
                        <span style="color:#4b5563">Phí vận chuyển:</span>
                        <strong id="kt-cart-ship" style="color:#16a34a">{{ $gioHang['phi_van_chuyen'] > 0 ? \App\Helpers\DinhDangHelper::tienVnd($gioHang['phi_van_chuyen']) : 'Miễn phí' }}</strong>
                    </div>
                    <hr style="border:0;border-top:1px solid #e5e7eb;margin:12px 0">
                    <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:16px">
                        <strong style="font-size:16px">Tổng thanh toán:</strong>
                        <strong id="kt-cart-total" style="font-size:22px;color:#d70018">{{ \App\Helpers\DinhDangHelper::tienVnd($gioHang['tong_thanh_toan']) }}</strong>
                    </div>

                    <a href="{{ url('/thanh-toan') }}" class="nut nut-do" style="width:100%;padding:14px">TIẾN HÀNH ĐẶT HÀNG →</a>

                    @if($maGiamGiaGoiY->isNotEmpty())
                        <div style="margin-top:16px;padding-top:14px;border-top:1px dashed #d1d5db">
                            <div style="font-weight:700;font-size:13px;margin-bottom:8px;display:flex;align-items:center;gap:6px"><i class="ph-duotone ph-ticket" style="color:var(--sa-chinh)" aria-hidden="true"></i><span>Mã ưu đãi hiện có (áp ở bước thanh toán)</span></div>
                            @foreach($maGiamGiaGoiY as $km)
                                <div style="background:#fefce8;border:1px solid #fde047;border-radius:8px;padding:7px 10px;margin-bottom:6px;font-size:12px">
                                    <strong>{{ $km->code }}</strong> — {{ $km->name }}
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
