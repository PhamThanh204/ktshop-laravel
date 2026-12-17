@extends('bo_cuc.quan_tri')

@section('tieu_de', 'Quản lý Đơn hàng | KT Shop Admin')
@section('tieu_de_trang', 'Quản lý Đơn hàng & Cập nhật trạng thái tức thì')

@section('noi_dung')
<div class="qt-card">
    <form action="{{ url('/quan-tri/don-hang') }}" method="GET" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px">
        <input type="text" name="tu_khoa" value="{{ $boLoc['tu_khoa'] ?? '' }}" class="o-nhap" style="width:240px" placeholder="Mã đơn, tên hoặc SĐT khách...">
        <select name="order_status" class="o-nhap" style="width:180px">
            <option value="">-- Trạng thái đơn --</option>
            @foreach(['pending','confirmed','packing','shipping','delivered','cancelled','returned'] as $st)
                <option value="{{ $st }}" @selected(($boLoc['order_status'] ?? '') === $st)>{{ \App\Helpers\DinhDangHelper::trangThaiDonHang($st)['nhan'] }}</option>
            @endforeach
        </select>
        <select name="payment_status" class="o-nhap" style="width:180px">
            <option value="">-- Thanh toán --</option>
            @foreach(['unpaid','pending','paid','failed','cancelled','refunded'] as $ps)
                <option value="{{ $ps }}" @selected(($boLoc['payment_status'] ?? '') === $ps)>{{ \App\Helpers\DinhDangHelper::trangThaiThanhToan($ps)['nhan'] }}</option>
            @endforeach
        </select>
        <button type="submit" class="nut nut-den nut-nho">Lọc đơn hàng</button>
    </form>

    <div class="qt-table-wrap">
        <table class="qt-table">
            <thead>
                <tr>
                    <th>Mã đơn</th>
                    <th>Khách nhận hàng</th>
                    <th>Tổng tiền</th>
                    <th>Thanh toán</th>
                    <th>Trạng thái đơn</th>
                    <th>Đổi trạng thái nhanh</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @foreach($donHang as $don)
                    @php
                        $ttDon = \App\Helpers\DinhDangHelper::trangThaiDonHang($don->order_status);
                        $ttPay = \App\Helpers\DinhDangHelper::trangThaiThanhToan($don->payment_status);
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ url('/quan-tri/don-hang/'.$don->id) }}" style="color:var(--kt-accent);font-weight:800">{{ $don->order_code }}</a>
                            <div style="font-size:11px;color:var(--kt-ink-secondary)">{{ $don->ordered_at?->format('d/m/Y H:i') }}</div>
                        </td>
                        <td>
                            <strong>{{ $don->recipient_name }}</strong>
                            <div style="font-size:12px;color:var(--kt-ink-secondary)">{{ $don->recipient_phone }}</div>
                        </td>
                        <td><strong style="color:var(--kt-crimson)">{{ \App\Helpers\DinhDangHelper::tienVnd($don->total_amount) }}</strong></td>
                        <td>
                            <span class="huy-hieu {{ $ttPay['lop'] }}">{{ $ttPay['nhan'] }}</span>
                            <div style="font-size:11px;color:var(--kt-ink-secondary);margin-top:3px">{{ strtoupper($don->payment_method) }}</div>
                        </td>
                        <td><span data-order-badge="{{ $don->id }}" class="huy-hieu {{ $ttDon['lop'] }}">{{ $ttDon['nhan'] }}</span></td>
                        <td>
                            <select class="o-nhap qt-select-trang-thai-don" data-order-id="{{ $don->id }}" style="padding:5px 8px;font-size:12px;width:155px">
                                @foreach(['pending','confirmed','packing','shipping','delivered','cancelled','returned'] as $st)
                                    <option value="{{ $st }}" @selected($don->order_status === $st)>{{ \App\Helpers\DinhDangHelper::trangThaiDonHang($st)['nhan'] }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <div style="display:flex;gap:6px">
                                <a href="{{ url('/quan-tri/don-hang/'.$don->id) }}" class="nut nut-vien nut-nho">Chi tiết</a>
                                @if(in_array($don->order_status, ['confirmed', 'packing'], true))
                                    <a href="{{ url('/quan-tri/phieu-xuat/tao-moi?order_id='.$don->id) }}" class="nut nut-vang nut-nho">Xuất IMEI</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div style="margin-top:14px">{{ $donHang->links() }}</div>
</div>
@endsection
