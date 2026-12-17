@extends('bo_cuc.khach_hang')

@section('tieu_de', 'Đơn hàng của tôi | KT Shop')

@section('noi_dung')
<div class="khung-chinh" style="margin-top:20px;margin-bottom:32px">
    <div class="khoi-noi-dung">
        <h1 class="tieu-de-trang mb-3">
            <i class="ph-duotone ph-package" style="color:var(--kt-accent)" aria-hidden="true"></i>
            <span>Lịch sử đơn hàng của tôi</span>
        </h1>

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

        <div class="d-flex gap-2 flex-wrap mb-3">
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
            <article class="the-don-hang">
                <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap pb-2" style="border-bottom:1px solid var(--kt-border)">
                    <div>
                        <strong class="kt-text-ink so-lieu" style="font-size:15px">Mã đơn: #{{ $don->order_code }}</strong>
                        <span class="kt-text-muted so-lieu ms-2" style="font-size:12px">Đặt lúc {{ $don->ordered_at?->format('d/m/Y H:i') }}</span>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <span class="huy-hieu {{ $ttDon['lop'] }}">{{ $ttDon['nhan'] }}</span>
                        <span class="huy-hieu {{ $ttPay['lop'] }}">{{ $ttPay['nhan'] }}</span>
                    </div>
                </div>

                @foreach($don->items as $it)
                    <div class="d-flex justify-content-between py-2 kt-text-ink" style="font-size:13.5px">
                        <span><strong>{{ $it->product_name }}</strong> <span class="kt-text-muted">({{ $it->variant_name }}) × {{ $it->quantity }}</span></span>
                        <strong class="so-lieu">{{ \App\Helpers\DinhDangHelper::tienVnd($it->line_total) }}</strong>
                    </div>
                @endforeach

                <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap pt-2" style="border-top:1px solid var(--kt-border)">
                    <div class="kt-text-muted">Tổng thanh toán: <strong class="kt-text-price so-lieu" style="font-size:17px">{{ \App\Helpers\DinhDangHelper::tienVnd($don->total_amount) }}</strong></div>
                    <div class="d-flex gap-2">
                        @if($don->payment_method === 'payos' && $don->payment_status !== 'paid' && $don->order_status !== 'cancelled')
                            <a href="{{ url('/thanh-toan/payos/'.$don->order_code) }}" class="nut nut-xanh nut-nho">Quét QR PayOS</a>
                        @endif
                        <a href="{{ url('/don-hang/'.$don->order_code) }}" class="nut nut-vien nut-nho">Xem chi tiết &amp; IMEI</a>
                    </div>
                </div>
            </article>
        @empty
            <div class="text-center py-5 kt-text-muted">
                Chưa có đơn hàng nào trong mục này.
                <a href="{{ url('/dien-thoai') }}" class="kt-text-accent fw-bold ms-1">Mua sắm ngay</a>
            </div>
        @endforelse

        <div class="mt-3">{{ $donHang->links() }}</div>
    </div>
</div>
@endsection
