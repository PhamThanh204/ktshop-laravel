@extends('bo_cuc.khach_hang')

@section('tieu_de', 'Chi tiết đơn hàng #'.$order->order_code.' | KT Shop')

@php
    $ttDon = \App\Helpers\DinhDangHelper::trangThaiDonHang($order->order_status);
    $ttPay = \App\Helpers\DinhDangHelper::trangThaiThanhToan($order->payment_status);
@endphp

@section('noi_dung')
<div class="khung-chinh" style="margin-top:16px">
    <div style="margin-bottom:12px">
        <a href="{{ url('/don-hang') }}" style="color:#2563eb;font-weight:700">← Quay lại danh sách đơn hàng</a>
    </div>

    <div class="khoi-noi-dung">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;padding-bottom:14px;border-bottom:1px solid #e5e7eb">
            <div>
                <h1 style="margin:0;font-size:22px;font-weight:900">Đơn hàng #{{ $order->order_code }}</h1>
                <div style="color:#6b7280;font-size:13px;margin-top:4px">
                    Đặt lúc {{ $order->ordered_at?->format('d/m/Y H:i') }} • {{ \App\Helpers\DinhDangHelper::phuongThucThanhToan($order->payment_method) }}
                </div>
            </div>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                <span class="huy-hieu {{ $ttDon['lop'] }}">{{ $ttDon['nhan'] }}</span>
                <span class="huy-hieu {{ $ttPay['lop'] }}">{{ $ttPay['nhan'] }}</span>
                @if($order->payment_method === 'payos' && $order->payment_status !== 'paid' && $order->order_status !== 'cancelled')
                    <a href="{{ url('/thanh-toan/payos/'.$order->order_code) }}" class="nut nut-xanh nut-nho">Thanh toán QR ngay</a>
                @endif
                @if(in_array($order->order_status, ['pending', 'confirmed'], true))
                    <button type="button" id="kt-btn-huy-don" data-order-id="{{ $order->id }}" class="nut nut-vien nut-nho" style="color:#dc2626;border-color:#fca5a5">Hủy đơn hàng</button>
                @endif
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;margin:16px 0" class="chi-tiet-hai-cot">
            <div style="background:#f8fafc;padding:14px;border-radius:12px;border:1px solid #e2e8f0">
                <strong style="display:flex;align-items:center;gap:6px;margin-bottom:6px"><i class="ph-duotone ph-map-pin" style="color:var(--sa-tuong-tac)" aria-hidden="true"></i><span>Thông tin nhận hàng</span></strong>
                <div><strong>{{ $order->recipient_name }}</strong> — {{ $order->recipient_phone }}</div>
                <div style="color:#4b5563;margin-top:4px">{{ $order->shipping_address }}</div>
                @if($order->note)
                    <div style="color:#6b7280;font-size:12px;margin-top:6px">Ghi chú: {{ $order->note }}</div>
                @endif
            </div>

            <div style="background:#f8fafc;padding:14px;border-radius:12px;border:1px solid #e2e8f0">
                <strong style="display:flex;align-items:center;gap:6px;margin-bottom:6px"><i class="ph-duotone ph-credit-card" style="color:var(--sa-tuong-tac)" aria-hidden="true"></i><span>Chi tiết thanh toán</span></strong>
                <div style="display:flex;justify-content:space-between"><span>Tạm tính:</span><span>{{ \App\Helpers\DinhDangHelper::tienVnd($order->subtotal) }}</span></div>
                <div style="display:flex;justify-content:space-between"><span>Giảm giá:</span><span style="color:#16a34a">-{{ \App\Helpers\DinhDangHelper::tienVnd($order->discount_amount) }}</span></div>
                <div style="display:flex;justify-content:space-between"><span>Phí vận chuyển:</span><span>{{ \App\Helpers\DinhDangHelper::tienVnd($order->shipping_fee) }}</span></div>
                <div style="display:flex;justify-content:space-between;margin-top:6px;padding-top:6px;border-top:1px solid #cbd5e1">
                    <strong>Tổng cộng:</strong>
                    <strong style="color:#d70018;font-size:17px">{{ \App\Helpers\DinhDangHelper::tienVnd($order->total_amount) }}</strong>
                </div>
            </div>
        </div>

        {{-- DANH SÁCH SẢN PHẨM & MÃ IMEI ĐÃ GẮN --}}
        <h3 style="margin:18px 0 10px;display:flex;align-items:center;gap:6px"><i class="ph-duotone ph-device-mobile" style="color:var(--sa-tuong-tac)" aria-hidden="true"></i><span>Sản phẩm &amp; Mã IMEI bảo hành điện tử</span></h3>
        <table class="bang-thong-so">
            <thead>
                <tr style="background:#f8fafc">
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
                            <strong>{{ $item->product_name }}</strong>
                            <div style="font-size:12px;color:#6b7280">{{ $item->variant_name }}</div>
                        </td>
                        <td><code>{{ $item->sku }}</code></td>
                        <td>{{ $item->quantity }}</td>
                        <td>{{ \App\Helpers\DinhDangHelper::tienVnd($item->unit_price) }}</td>
                        <td><strong>{{ \App\Helpers\DinhDangHelper::tienVnd($item->line_total) }}</strong></td>
                        <td>
                            @forelse($imeis as $im)
                                <div style="font-size:12px;margin-bottom:4px">
                                    <a href="{{ url('/bao-hanh?tu_khoa='.$im->imei) }}" style="color:#2563eb;font-weight:700">IMEI: {{ $im->imei }}</a>
                                    @if($im->warranty_end_date)
                                        <span class="huy-hieu huy-hieu-xanh-la" style="font-size:11px">BH đến {{ $im->warranty_end_date->format('d/m/Y') }}</span>
                                    @endif
                                </div>
                            @empty
                                <span style="color:#9ca3af;font-size:12px">Chờ xuất kho gắn IMEI</span>
                            @endforelse
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{-- LỊCH SỬ TRẠNG THÁI --}}
        <h3 style="margin:22px 0 10px;display:flex;align-items:center;gap:6px"><i class="ph-duotone ph-clock-counter-clockwise" style="color:var(--sa-tuong-tac)" aria-hidden="true"></i><span>Hành trình đơn hàng</span></h3>
        <div style="border-left:2px solid #cbd5e1;padding-left:16px;margin-left:8px">
            @foreach($order->statusHistory as $hist)
                <div style="margin-bottom:12px;position:relative">
                    <span style="position:absolute;left:-23px;top:4px;width:12px;height:12px;border-radius:50%;background:#2563eb;border:2px solid #fff"></span>
                    <strong>{{ \App\Helpers\DinhDangHelper::trangThaiDonHang($hist->new_status)['nhan'] }}</strong>
                    <span style="color:#6b7280;font-size:12px;margin-left:8px">{{ $hist->created_at?->format('d/m/Y H:i') }}</span>
                    @if($hist->note)
                        <div style="font-size:13px;color:#4b5563">{{ $hist->note }}</div>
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
