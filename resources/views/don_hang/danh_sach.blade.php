@extends('bo_cuc.khach_hang')

@section('tieu_de', 'Đơn hàng của tôi | KT Shop')

@section('noi_dung')
<div class="khung-chinh" style="margin-top:16px">
    <div class="khoi-noi-dung">
        <h1 style="margin:0 0 14px;font-size:22px;font-weight:800;display:flex;align-items:center;gap:8px"><i class="ph-duotone ph-package" style="color:var(--sa-tuong-tac)" aria-hidden="true"></i><span>Lịch sử đơn hàng của tôi</span></h1>

        @php
            $tabs = [
                '' => 'Tất cả',
                'pending' => 'Chờ xác nhận',
                'confirmed' => 'Đã xác nhận',
                'packing' => 'Đang đóng gói',
                'shipping' => 'Đang giao',
                'delivered' => 'Đã giao',
                'cancelled' => 'Đã hủy',
            ];
        @endphp

        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px">
            @foreach($tabs as $key => $label)
                <a href="{{ url('/don-hang'.($key ? '?trang_thai='.$key : '')) }}" class="nut nut-nho {{ ($trangThaiHienTai ?? '') === $key ? 'nut-den' : 'nut-vien' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        @forelse($donHang as $don)
            @php
                $ttDon = \App\Helpers\DinhDangHelper::trangThaiDonHang($don->order_status);
                $ttPay = \App\Helpers\DinhDangHelper::trangThaiThanhToan($don->payment_status);
            @endphp
            <div style="border:1px solid #e5e7eb;border-radius:14px;padding:16px;margin-bottom:14px">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;padding-bottom:10px;border-bottom:1px solid #f1f5f9">
                    <div>
                        <strong style="font-size:15px">Mã đơn: #{{ $don->order_code }}</strong>
                        <span style="color:#6b7280;font-size:12px;margin-left:10px">Đặt lúc {{ $don->ordered_at?->format('d/m/Y H:i') }}</span>
                    </div>
                    <div style="display:flex;gap:6px;flex-wrap:wrap">
                        <span class="huy-hieu {{ $ttDon['lop'] }}">{{ $ttDon['nhan'] }}</span>
                        <span class="huy-hieu {{ $ttPay['lop'] }}">{{ $ttPay['nhan'] }}</span>
                    </div>
                </div>

                @foreach($don->items as $it)
                    <div style="display:flex;justify-content:space-between;padding:8px 0;font-size:13px">
                        <span><strong>{{ $it->product_name }}</strong> ({{ $it->variant_name }}) × {{ $it->quantity }}</span>
                        <strong>{{ \App\Helpers\DinhDangHelper::tienVnd($it->line_total) }}</strong>
                    </div>
                @endforeach

                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;padding-top:10px;border-top:1px solid #f1f5f9">
                    <div>Tổng thanh toán: <strong style="font-size:17px;color:#d70018">{{ \App\Helpers\DinhDangHelper::tienVnd($don->total_amount) }}</strong></div>
                    <div style="display:flex;gap:8px">
                        @if($don->payment_method === 'payos' && $don->payment_status !== 'paid' && $don->order_status !== 'cancelled')
                            <a href="{{ url('/thanh-toan/payos/'.$don->order_code) }}" class="nut nut-xanh nut-nho">Quét QR payOS</a>
                        @endif
                        <a href="{{ url('/don-hang/'.$don->order_code) }}" class="nut nut-vang nut-nho">Xem chi tiết &amp; IMEI</a>
                    </div>
                </div>
            </div>
        @empty
            <div style="text-align:center;padding:36px 16px;color:#6b7280">
                Chưa có đơn hàng nào trong mục này. <a href="{{ url('/dien-thoai') }}" style="color:#2563eb;font-weight:700">Mua sắm ngay →</a>
            </div>
        @endforelse

        <div style="margin-top:16px">{{ $donHang->links() }}</div>
    </div>
</div>
@endsection
