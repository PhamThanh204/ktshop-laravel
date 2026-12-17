@extends('bo_cuc.quan_tri')

@section('tieu_de', 'Phiếu nhập kho IMEI | KT Shop Admin')
@section('tieu_de_trang', 'Lịch sử Phiếu nhập kho IMEI')

@section('noi_dung')
<div class="qt-card">
    <div class="qt-card-head">
        <h2>Danh sách phiếu nhập kho</h2>
        <a href="{{ url('/quan-tri/phieu-nhap/tao-moi') }}" class="nut nut-vang nut-nho">+ Lập phiếu nhập kho hàng loạt IMEI</a>
    </div>

    <div class="qt-table-wrap">
        <table class="qt-table">
            <thead>
                <tr><th>Mã phiếu</th><th>Nhà cung cấp</th><th>Kho nhập</th><th>Ngày nhập</th><th>Tổng SL</th><th>Tổng giá trị</th><th>Trạng thái</th><th>Xem</th></tr>
            </thead>
            <tbody>
                @foreach($phieuNhap as $pn)
                    @php $tt = \App\Helpers\DinhDangHelper::trangThaiPhieuKho($pn->status); @endphp
                    <tr>
                        <td><strong>{{ $pn->receipt_code }}</strong></td>
                        <td>{{ $pn->supplier?->name }}</td>
                        <td>{{ $pn->warehouse?->name }}</td>
                        <td>{{ $pn->import_date?->format('d/m/Y H:i') }}</td>
                        <td><strong>{{ $pn->total_quantity }}</strong> máy</td>
                        <td><strong>{{ \App\Helpers\DinhDangHelper::tienVnd($pn->total_amount) }}</strong></td>
                        <td><span class="huy-hieu {{ $tt['lop'] }}">{{ $tt['nhan'] }}</span></td>
                        <td><a href="{{ url('/quan-tri/phieu-nhap/'.$pn->id) }}" class="nut nut-vien nut-nho">Chi tiết</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div style="margin-top:14px">{{ $phieuNhap->links() }}</div>
</div>
@endsection
