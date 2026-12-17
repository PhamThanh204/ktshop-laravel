@extends('bo_cuc.quan_tri')

@section('tieu_de', 'Phiếu xuất kho IMEI | KT Shop Admin')
@section('tieu_de_trang', 'Lịch sử Phiếu xuất kho gắn IMEI')

@section('noi_dung')
<div class="qt-card">
    <div class="qt-card-head">
        <h2>Danh sách phiếu xuất kho</h2>
        <a href="{{ url('/quan-tri/phieu-xuat/tao-moi') }}" class="nut nut-vang nut-nho">+ Lập phiếu xuất kho gắn IMEI</a>
    </div>

    <div class="qt-table-wrap">
        <table class="qt-table">
            <thead>
                <tr><th>Mã phiếu</th><th>Loại xuất</th><th>Đơn hàng liên kết</th><th>Kho xuất</th><th>Ngày xuất</th><th>SL</th><th>Tổng tiền</th><th>Xem</th></tr>
            </thead>
            <tbody>
                @foreach($phieuXuat as $px)
                    <tr>
                        <td><strong>{{ $px->receipt_code }}</strong></td>
                        <td>{{ \App\Helpers\DinhDangHelper::loaiXuatKho($px->export_type) }}</td>
                        <td>
                            @if($px->order)
                                <a href="{{ url('/quan-tri/don-hang/'.$px->order->id) }}" style="color:var(--kt-accent);font-weight:700">{{ $px->order->order_code }}</a>
                            @else
                                —
                            @endif
                        </td>
                        <td>{{ $px->warehouse?->name }}</td>
                        <td>{{ $px->export_date?->format('d/m/Y H:i') }}</td>
                        <td><strong>{{ $px->total_quantity }}</strong></td>
                        <td><strong>{{ \App\Helpers\DinhDangHelper::tienVnd($px->total_amount) }}</strong></td>
                        <td><a href="{{ url('/quan-tri/phieu-xuat/'.$px->id) }}" class="nut nut-vien nut-nho">Chi tiết</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div style="margin-top:14px">{{ $phieuXuat->links() }}</div>
</div>
@endsection
