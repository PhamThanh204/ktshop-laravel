@extends('bo_cuc.quan_tri')

@section('tieu_de', 'Nhà cung cấp | KT Shop Admin')
@section('tieu_de_trang', 'Quản lý Nhà cung cấp chính hãng')

@section('noi_dung')
<div style="display:grid;grid-template-columns:340px 1fr;gap:18px;align-items:start" class="chi-tiet-hai-cot">
    <div class="qt-card">
        <h2 style="margin:0 0 12px;font-size:16px" class="d-flex align-items-center gap-2"><i class="ph-duotone ph-plus-circle" style="color:var(--sa-tuong-tac)" aria-hidden="true"></i><span>Thêm nhà cung cấp</span></h2>
        <form action="{{ url('/quan-tri/nha-cung-cap') }}" method="POST">
            @csrf
            <div class="nhom-truong"><label>Mã NCC *</label><input type="text" name="code" class="o-nhap" required placeholder="NCC_APPLE_VN"></div>
            <div class="nhom-truong"><label>Tên công ty *</label><input type="text" name="name" class="o-nhap" required></div>
            <div class="nhom-truong"><label>Người liên hệ</label><input type="text" name="contact_person" class="o-nhap"></div>
            <div class="nhom-truong"><label>Điện thoại</label><input type="text" name="phone" class="o-nhap"></div>
            <div class="nhom-truong"><label>Email</label><input type="email" name="email" class="o-nhap"></div>
            <div class="nhom-truong"><label>Mã số thuế</label><input type="text" name="tax_code" class="o-nhap"></div>
            <div class="nhom-truong"><label>Địa chỉ</label><input type="text" name="address" class="o-nhap"></div>
            <button type="submit" class="nut nut-xanh" style="width:100%">Lưu nhà cung cấp</button>
        </form>
    </div>

    <div class="qt-card">
        <div class="qt-table-wrap">
            <table class="qt-table">
                <thead>
                    <tr><th>Mã</th><th>Tên nhà cung cấp</th><th>Liên hệ</th><th>MST</th><th>Phiếu nhập</th></tr>
                </thead>
                <tbody>
                    @foreach($nhaCungCap as $ncc)
                        <tr>
                            <td><code>{{ $ncc->code }}</code></td>
                            <td><strong>{{ $ncc->name }}</strong><br><small style="color:var(--kt-ink-secondary)">{{ $ncc->address }}</small></td>
                            <td>{{ $ncc->contact_person }}<br><small>{{ $ncc->phone }} • {{ $ncc->email }}</small></td>
                            <td>{{ $ncc->tax_code ?: '—' }}</td>
                            <td><strong>{{ $ncc->import_receipts_count }}</strong> phiếu</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
