@extends('bo_cuc.quan_tri')

@section('tieu_de', 'Tra cứu Kho IMEI | KT Shop Admin')
@section('tieu_de_trang', 'Tra cứu & Quản lý từng mã IMEI trong kho')

@section('noi_dung')
<div class="qt-card">
    <form action="{{ url('/quan-tri/imei') }}" method="GET" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px">
        <input type="text" name="tu_khoa" value="{{ $boLoc['tu_khoa'] ?? '' }}" class="o-nhap" style="width:260px" placeholder="Nhập IMEI, Serial hoặc SKU...">
        <select name="warehouse_id" class="o-nhap" style="width:210px">
            <option value="">-- Tất cả kho hàng --</option>
            @foreach($khoHang as $k)
                <option value="{{ $k->id }}" @selected(($boLoc['warehouse_id'] ?? '') == $k->id)>{{ $k->name }}</option>
            @endforeach
        </select>
        <select name="status" class="o-nhap" style="width:190px">
            <option value="">-- Mọi trạng thái IMEI --</option>
            @foreach(['in_stock','reserved','sold','warranty','defective','returned_to_supplier'] as $st)
                <option value="{{ $st }}" @selected(($boLoc['status'] ?? '') === $st)>{{ \App\Helpers\DinhDangHelper::trangThaiImei($st)['nhan'] }}</option>
            @endforeach
        </select>
        <button type="submit" class="nut nut-den nut-nho">Tìm IMEI</button>
    </form>

    <div class="qt-table-wrap">
        <table class="qt-table">
            <thead>
                <tr><th>Số IMEI / Serial</th><th>Sản phẩm &amp; Biến thể</th><th>Kho</th><th>Giá vốn</th><th>Bảo hành</th><th>Trạng thái</th><th>Cập nhật</th></tr>
            </thead>
            <tbody>
                @foreach($danhSachImei as $im)
                    @php $tt = \App\Helpers\DinhDangHelper::trangThaiImei($im->status); @endphp
                    <tr>
                        <td><strong><code>{{ $im->imei }}</code></strong><br><small style="color:var(--kt-ink-secondary)">{{ $im->serial_number ?: '—' }}</small></td>
                        <td><strong>{{ $im->variant?->product?->name }}</strong><br><small>{{ $im->variant?->variant_name }} ({{ $im->variant?->sku }})</small></td>
                        <td>{{ $im->warehouse?->code }}</td>
                        <td>{{ \App\Helpers\DinhDangHelper::tienVnd($im->cost_price) }}</td>
                        <td style="font-size:12px">
                            {{ $im->warranty_start_date?->format('d/m/Y') ?? '—' }} → {{ $im->warranty_end_date?->format('d/m/Y') ?? '—' }}
                        </td>
                        <td><span class="huy-hieu {{ $tt['lop'] }}">{{ $tt['nhan'] }}</span></td>
                        <td>
                            <form action="{{ url('/quan-tri/imei/'.$im->id.'/trang-thai') }}" method="POST" style="display:flex;gap:5px">
                                @csrf
                                <select name="status" class="o-nhap" style="padding:4px 6px;font-size:12px;width:130px">
                                    @foreach(['in_stock','reserved','sold','warranty','defective','returned_to_supplier'] as $st)
                                        <option value="{{ $st }}" @selected($im->status === $st)>{{ \App\Helpers\DinhDangHelper::trangThaiImei($st)['nhan'] }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="nut nut-vien nut-nho" style="padding:4px 8px;font-size:11px">Lưu</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div style="margin-top:14px">{{ $danhSachImei->links() }}</div>
</div>
@endsection
