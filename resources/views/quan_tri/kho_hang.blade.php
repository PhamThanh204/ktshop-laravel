@extends('bo_cuc.quan_tri')

@section('tieu_de', 'Kho hàng | KT Shop Admin')
@section('tieu_de_trang', 'Hệ thống Kho hàng KT Shop')

@section('noi_dung')
<div style="display:grid;grid-template-columns:340px 1fr;gap:18px;align-items:start" class="chi-tiet-hai-cot">
    <div class="qt-card">
        <h2 style="margin:0 0 12px;font-size:16px" class="d-flex align-items-center gap-2"><i class="ph-duotone ph-plus-circle" style="color:var(--sa-tuong-tac)" aria-hidden="true"></i><span>Thêm kho hàng mới</span></h2>
        <form action="{{ url('/quan-tri/kho-hang') }}" method="POST">
            @csrf
            <div class="nhom-truong"><label>Mã kho *</label><input type="text" name="code" class="o-nhap" required placeholder="KHO_DANANG"></div>
            <div class="nhom-truong"><label>Tên kho *</label><input type="text" name="name" class="o-nhap" required placeholder="Kho Miền Trung Đà Nẵng"></div>
            <div class="nhom-truong"><label>Địa chỉ</label><input type="text" name="address" class="o-nhap"></div>
            <div class="nhom-truong"><label>Số điện thoại</label><input type="text" name="phone" class="o-nhap"></div>
            <button type="submit" class="nut nut-xanh" style="width:100%">Lưu kho hàng</button>
        </form>
    </div>

    <div class="qt-card">
        <div class="qt-table-wrap">
            <table class="qt-table">
                <thead>
                    <tr><th>Mã kho</th><th>Tên kho &amp; Địa chỉ</th><th>Quản lý</th><th>IMEI sẵn có</th><th>IMEI đã bán</th></tr>
                </thead>
                <tbody>
                    @foreach($khoHang as $k)
                        <tr>
                            <td><code>{{ $k->code }}</code></td>
                            <td><strong>{{ $k->name }}</strong><br><small style="color:var(--kt-ink-secondary)">{{ $k->address }} • {{ $k->phone }}</small></td>
                            <td>{{ $k->manager?->full_name ?? '—' }}</td>
                            <td><span class="huy-hieu huy-hieu-xanh-la">{{ $k->imei_ton_kho }} máy</span></td>
                            <td><span class="huy-hieu huy-hieu-xanh-duong">{{ $k->imei_da_ban }} máy</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
