@extends('bo_cuc.quan_tri')

@section('tieu_de', 'Phiếu nhập '.$phieu->receipt_code.' | KT Shop Admin')
@section('tieu_de_trang', 'Chi tiết Phiếu nhập kho '.$phieu->receipt_code)

@section('noi_dung')
<div style="margin-bottom:12px">
    <a href="{{ url('/quan-tri/phieu-nhap') }}" class="nut nut-vien nut-nho">← Danh sách phiếu nhập</a>
</div>
<div class="qt-card">
    <p><strong>Nhà cung cấp:</strong> {{ $phieu->supplier?->name }} | <strong>Kho:</strong> {{ $phieu->warehouse?->name }} | <strong>Người lập:</strong> {{ $phieu->creator?->full_name }}</p>
    <p><strong>Ngày nhập:</strong> {{ $phieu->import_date?->format('d/m/Y H:i') }} | <strong>Tổng số lượng:</strong> {{ $phieu->total_quantity }} máy | <strong>Tổng giá trị:</strong> <strong style="color:var(--kt-crimson)">{{ \App\Helpers\DinhDangHelper::tienVnd($phieu->total_amount) }}</strong></p>

    <table class="qt-table" style="margin-top:14px">
        <thead>
            <tr><th>Sản phẩm / Biến thể</th><th>SL</th><th>Giá vốn</th><th>Danh sách IMEI đã nhập</th></tr>
        </thead>
        <tbody>
            @foreach($phieu->items as $it)
                <tr>
                    <td><strong>{{ $it->variant?->product?->name }}</strong><br><small>{{ $it->variant?->variant_name }} ({{ $it->variant?->sku }})</small></td>
                    <td>{{ $it->quantity }}</td>
                    <td>{{ \App\Helpers\DinhDangHelper::tienVnd($it->unit_cost) }}</td>
                    <td>
                        <div style="display:flex;flex-wrap:wrap;gap:6px">
                            @foreach($it->imeis as $im)
                                <code style="background:var(--kt-surface-recessed);padding:3px 7px;border-radius:5px;font-size:12px">{{ $im->imei }}</code>
                            @endforeach
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
