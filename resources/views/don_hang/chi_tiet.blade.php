@extends('bo_cuc.khach_hang')

@section('tieu_de', 'Chi tiết đơn hàng #'.$order->order_code.' | KT Shop')

@php
    $ttDon = \App\Helpers\DinhDangHelper::trangThaiDonHang($order->order_status);
    $ttPay = \App\Helpers\DinhDangHelper::trangThaiThanhToan($order->payment_status);
@endphp

@section('noi_dung')
<div class="khung-chinh" style="margin-top:20px;margin-bottom:32px">
    <div class="mb-3">
        <a href="{{ url('/don-hang') }}" class="kt-text-accent fw-bold d-inline-flex align-items-center gap-1">
            <i class="ph ph-arrow-left" aria-hidden="true"></i>
            <span>Quay lại danh sách đơn hàng</span>
        </a>
    </div>

    <div class="khoi-noi-dung">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 pb-3" style="border-bottom:1px solid var(--kt-border)">
            <div>
                <h1 class="h4 fw-bold mb-1 kt-text-ink">Đơn hàng <span class="so-lieu">#{{ $order->order_code }}</span></h1>
                <div class="kt-text-muted" style="font-size:13px">
                    Đặt lúc <span class="so-lieu">{{ $order->ordered_at?->format('d/m/Y H:i') }}</span> · {{ \App\Helpers\DinhDangHelper::phuongThucThanhToan($order->payment_method) }}
                </div>
            </div>
            <div class="d-flex gap-2 align-items-center flex-wrap">
                <span class="huy-hieu {{ $ttDon['lop'] }}">{{ $ttDon['nhan'] }}</span>
                <span class="huy-hieu {{ $ttPay['lop'] }}">{{ $ttPay['nhan'] }}</span>
                @if($order->payment_method === 'payos' && $order->payment_status !== 'paid' && $order->order_status !== 'cancelled')
                    <a href="{{ url('/thanh-toan/payos/'.$order->order_code) }}" class="nut nut-xanh nut-nho">Thanh toán QR ngay</a>
                @endif
                @if(in_array($order->order_status, ['pending', 'confirmed'], true))
                    <button type="button" id="kt-btn-huy-don" data-order-id="{{ $order->id }}" class="nut nut-vien nut-nho kt-text-price" style="border-color:var(--kt-accent-border)">Hủy đơn hàng</button>
                @endif
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin:16px 0" class="chi-tiet-hai-cot">
            <div class="kt-recessed-box">
                <strong class="d-flex align-items-center gap-2 mb-2 kt-text-ink">
                    <i class="ph-duotone ph-map-pin" style="color:var(--kt-accent)" aria-hidden="true"></i>
                    <span>Thông tin nhận hàng</span>
                </strong>
                <div class="kt-text-ink"><strong>{{ $order->recipient_name }}</strong> — <span class="so-lieu">{{ $order->recipient_phone }}</span></div>
                <div class="kt-text-muted mt-1">{{ $order->shipping_address }}</div>
                @if($order->note)
                    <div class="kt-text-muted mt-2" style="font-size:12.5px">Ghi chú: {{ $order->note }}</div>
                @endif
            </div>

            <div class="kt-recessed-box">
                <strong class="d-flex align-items-center gap-2 mb-2 kt-text-ink">
                    <i class="ph-duotone ph-credit-card" style="color:var(--kt-accent)" aria-hidden="true"></i>
                    <span>Chi tiết thanh toán</span>
                </strong>
                <div class="d-flex justify-content-between kt-text-muted"><span>Tạm tính:</span><span class="so-lieu kt-text-ink">{{ \App\Helpers\DinhDangHelper::tienVnd($order->subtotal) }}</span></div>
                <div class="d-flex justify-content-between kt-text-muted"><span>Giảm giá:</span><span class="kt-text-emerald so-lieu">-{{ \App\Helpers\DinhDangHelper::tienVnd($order->discount_amount) }}</span></div>
                <div class="d-flex justify-content-between kt-text-muted"><span>Phí vận chuyển:</span><span class="so-lieu kt-text-ink">{{ \App\Helpers\DinhDangHelper::tienVnd($order->shipping_fee) }}</span></div>
                <div class="d-flex justify-content-between mt-2 pt-2" style="border-top:1px solid var(--kt-border-strong)">
                    <strong class="kt-text-ink">Tổng cộng:</strong>
                    <strong class="kt-text-price so-lieu" style="font-size:17px">{{ \App\Helpers\DinhDangHelper::tienVnd($order->total_amount) }}</strong>
                </div>
            </div>
        </div>

        <h2 class="h6 fw-bold mt-4 mb-2 d-flex align-items-center gap-2 kt-text-ink">
            <i class="ph-duotone ph-device-mobile" style="color:var(--kt-accent)" aria-hidden="true"></i>
            <span>Sản phẩm &amp; Mã IMEI bảo hành điện tử</span>
        </h2>
        <div class="bang-so-sanh-wrap">
            <table class="bang-thong-so">
                <thead>
                    <tr>
                        <th>Sản phẩm</th>
                        <th>SKU</th>
                        <th>SL</th>
                        <th>Đơn giá</th>
                        <th>Thành tiền</th>
                        <th>Mã IMEI &amp; Bảo hành</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $item)
                        @php
                            $imeis = $item->exportReceiptItems->flatMap(fn ($eri) => $eri->exportImeis->pluck('imei'))->filter();
                        @endphp
                        <tr>
                            <td>
                                <strong class="kt-text-ink">{{ $item->product_name }}</strong>
                                <div class="kt-text-muted" style="font-size:12px">{{ $item->variant_name }}</div>
                            </td>
                            <td><code>{{ $item->sku }}</code></td>
                            <td class="so-lieu">{{ $item->quantity }}</td>
                            <td class="so-lieu">{{ \App\Helpers\DinhDangHelper::tienVnd($item->unit_price) }}</td>
                            <td class="so-lieu"><strong>{{ \App\Helpers\DinhDangHelper::tienVnd($item->line_total) }}</strong></td>
                            <td>
                                @forelse($imeis as $im)
                                    <div style="font-size:12px;margin-bottom:4px">
                                        <a href="{{ url('/bao-hanh?tu_khoa='.$im->imei) }}" class="kt-text-accent fw-bold so-lieu">IMEI: {{ $im->imei }}</a>
                                        @if($im->warranty_end_date)
                                            <span class="huy-hieu huy-hieu-xanh-la" style="font-size:11px">BH đến {{ $im->warranty_end_date->format('d/m/Y') }}</span>
                                        @endif
                                    </div>
                                @empty
                                    <span class="kt-text-muted" style="font-size:12px">Chờ xuất kho gắn IMEI</span>
                                @endforelse
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h2 class="h6 fw-bold mt-4 mb-2 d-flex align-items-center gap-2 kt-text-ink">
            <i class="ph-duotone ph-clock-counter-clockwise" style="color:var(--kt-accent)" aria-hidden="true"></i>
            <span>Hành trình đơn hàng</span>
        </h2>
        <div class="hanh-trinh-don">
            @foreach($order->statusHistory as $hist)
                <div class="hanh-trinh-buoc">
                    <span class="hanh-trinh-cham"></span>
                    <strong class="kt-text-ink">{{ \App\Helpers\DinhDangHelper::trangThaiDonHang($hist->new_status)['nhan'] }}</strong>
                    <span class="kt-text-muted so-lieu ms-2" style="font-size:12px">{{ $hist->created_at?->format('d/m/Y H:i') }}</span>
                    @if($hist->note)
                        <div class="kt-text-muted" style="font-size:13px">{{ $hist->note }}</div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('kt-btn-huy-don')?.addEventListener('click', async function () {
    const lyDo = prompt('Vui lòng nhập lý do hủy đơn hàng:', 'Đổi ý / Muốn đổi mẫu khác');
    if (lyDo === null) return;
    const id = this.getAttribute('data-order-id');
    try {
        const res = await window.KTApi.post(`/api/v1/don-hang/${id}/huy`, { reason: lyDo });
        window.KTTienIch.hienToast(res.thong_bao, 'canh-bao');
        setTimeout(() => window.location.reload(), 700);
    } catch (_) {}
});
</script>
@endpush
