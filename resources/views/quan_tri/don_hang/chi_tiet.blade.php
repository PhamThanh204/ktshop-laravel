@extends('bo_cuc.quan_tri')

@section('tieu_de', 'Đơn hàng #'.$order->order_code.' | KT Shop Admin')
@section('tieu_de_trang', 'Chi tiết đơn hàng #'.$order->order_code)

@section('noi_dung')
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;flex-wrap:wrap;gap:10px">
    <a href="{{ url('/quan-tri/don-hang') }}" class="nut nut-vien nut-nho d-inline-flex align-items-center gap-1"><i class="ph ph-arrow-left" aria-hidden="true"></i><span>Danh sách đơn hàng</span></a>
    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
        <form action="{{ url('/quan-tri/don-hang/'.$order->id.'/gui-lai-email') }}" method="POST" style="margin:0">
            @csrf
            <button type="submit" class="nut nut-vien nut-nho d-inline-flex align-items-center gap-1">
                <i class="ph-duotone ph-envelope-simple" aria-hidden="true"></i>
                <span>Gửi lại Email đơn hàng &amp; bảo hành</span>
            </button>
        </form>
        <a href="{{ url('/quan-tri/phieu-xuat/tao-moi?order_id='.$order->id) }}" class="nut nut-xanh nut-nho d-inline-flex align-items-center gap-1"><i class="ph-duotone ph-export" aria-hidden="true"></i><span>Lập phiếu xuất kho gắn IMEI cho đơn này</span></a>
    </div>
</div>

<div class="qt-card">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px" class="chi-tiet-hai-cot">
        <div>
            <h3 style="margin:0 0 8px">Thông tin khách hàng &amp; Giao nhận</h3>
            <p style="margin:4px 0"><strong>Người nhận:</strong> {{ $order->recipient_name }} — {{ $order->recipient_phone }}</p>
            <p style="margin:4px 0"><strong>Địa chỉ:</strong> {{ $order->shipping_address }}</p>
            <p style="margin:4px 0"><strong>Tài khoản:</strong> {{ $order->user?->email }}</p>
            @if($order->note)<p style="margin:4px 0"><strong>Ghi chú:</strong> {{ $order->note }}</p>@endif
        </div>
        <div>
            <h3 style="margin:0 0 8px">Thanh toán &amp; Trạng thái</h3>
            <p style="margin:4px 0"><strong>Phương thức:</strong> {{ \App\Helpers\DinhDangHelper::phuongThucThanhToan($order->payment_method) }}</p>
            <p style="margin:4px 0"><strong>Trạng thái TT:</strong> <span class="huy-hieu {{ \App\Helpers\DinhDangHelper::trangThaiThanhToan($order->payment_status)['lop'] }}">{{ \App\Helpers\DinhDangHelper::trangThaiThanhToan($order->payment_status)['nhan'] }}</span></p>
            <p style="margin:4px 0"><strong>Tổng tiền:</strong> <strong style="color:var(--kt-crimson);font-size:18px">{{ \App\Helpers\DinhDangHelper::tienVnd($order->total_amount) }}</strong> (Giảm: {{ \App\Helpers\DinhDangHelper::tienVnd($order->discount_amount) }})</p>
        </div>
    </div>
</div>

<div class="qt-card">
    <h2 style="margin:0 0 12px;font-size:16px">Chi tiết sản phẩm &amp; IMEI đã xuất</h2>
    <table class="qt-table">
        <thead>
            <tr><th>Sản phẩm</th><th>SKU</th><th>SL</th><th>Đơn giá</th><th>Giá vốn</th><th>IMEI gắn theo đơn</th></tr>
        </thead>
        <tbody>
            @foreach($order->items as $it)
                @php $imeis = $it->exportReceiptItems->flatMap(fn ($e) => $e->exportImeis->pluck('imei'))->filter(); @endphp
                <tr>
                    <td><strong>{{ $it->product_name }}</strong><br><small>{{ $it->variant_name }}</small></td>
                    <td><code>{{ $it->sku }}</code></td>
                    <td>{{ $it->quantity }}</td>
                    <td>{{ \App\Helpers\DinhDangHelper::tienVnd($it->unit_price) }}</td>
                    <td>{{ \App\Helpers\DinhDangHelper::tienVnd($it->unit_cost) }}</td>
                    <td>
                        @forelse($imeis as $im)
                            <div><code>{{ $im->imei }}</code> <small style="color:var(--kt-emerald-text)">(BH đến {{ $im->warranty_end_date?->format('d/m/Y') }})</small></div>
                        @empty
                            <span style="color:var(--kt-ink-secondary)">Chưa xuất kho IMEI</span>
                        @endforelse
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
