@extends('bo_cuc.quan_tri')

@section('tieu_de', 'Phiếu xuất '.$phieu->receipt_code.' | KT Shop Admin')
@section('tieu_de_trang', 'Chi tiết Phiếu xuất kho '.$phieu->receipt_code)

@section('noi_dung')
<div style="margin-bottom:12px">
    <a href="{{ url('/quan-tri/phieu-xuat') }}" class="nut nut-vien nut-nho">← Danh sách phiếu xuất</a>
</div>
<div class="qt-card">
    <p><strong>Kho xuất:</strong> {{ $phieu->warehouse?->name }} | <strong>Loại:</strong> {{ \App\Helpers\DinhDangHelper::loaiXuatKho($phieu->export_type) }} | <strong>Đơn hàng:</strong> {{ $phieu->order?->order_code ?? 'Xuất lẻ' }}</p>
    <p><strong>Ngày xuất:</strong> {{ $phieu->export_date?->format('d/m/Y H:i') }} | <strong>Tổng SL:</strong> {{ $phieu->total_quantity }} máy | <strong>Tổng giá trị:</strong> <strong style="color:var(--kt-crimson)">{{ \App\Helpers\DinhDangHelper::tienVnd($phieu->total_amount) }}</strong></p>

    <table class="qt-table" style="margin-top:14px">
        <thead>
            <tr><th>Sản phẩm / Biến thể</th><th>SL</th><th>Đơn giá</th><th>IMEI đã xuất &amp; Hạn bảo hành</th></tr>
        </thead>
        <tbody>
            @foreach($phieu->items as $it)
                <tr>
                    <td><strong>{{ $it->variant?->product?->name }}</strong><br><small>{{ $it->variant?->variant_name }}</small></td>
                    <td>{{ $it->quantity }}</td>
                    <td>{{ \App\Helpers\DinhDangHelper::tienVnd($it->unit_price) }}</td>
                    <td>
                        @foreach($it->exportImeis as $ei)
                            <div style="margin-bottom:4px">
                                <code>{{ $ei->imei?->imei }}</code>
                                @if($ei->imei?->warranty_end_date)
                                    <span class="huy-hieu huy-hieu-xanh-la" style="font-size:11px">BH đến {{ $ei->imei->warranty_end_date->format('d/m/Y') }}</span>
                                @endif
                            </div>
                        @endforeach
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
