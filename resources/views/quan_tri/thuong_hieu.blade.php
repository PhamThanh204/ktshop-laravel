@extends('bo_cuc.quan_tri')

@section('tieu_de', 'Quản lý Thương hiệu | KT Shop Admin')
@section('tieu_de_trang', 'Quản lý Thương hiệu điện thoại')

@section('noi_dung')
<div style="display:grid;grid-template-columns:340px 1fr;gap:18px;align-items:start" class="chi-tiet-hai-cot">
    <div class="qt-card">
        <h2 style="margin:0 0 14px;font-size:16px" class="d-flex align-items-center gap-2"><i class="ph-duotone ph-plus-circle" style="color:var(--sa-tuong-tac)" aria-hidden="true"></i><span>Thêm thương hiệu</span></h2>
        <form action="{{ url('/quan-tri/thuong-hieu') }}" method="POST">
            @csrf
            <div class="nhom-truong">
                <label>Tên thương hiệu *</label>
                <input type="text" name="name" class="o-nhap" required placeholder="VD: Sony, Nothing...">
            </div>
            <div class="nhom-truong">
                <label>Quốc gia</label>
                <input type="text" name="country" class="o-nhap" placeholder="Nhật Bản / Hoa Kỳ...">
            </div>
            <div class="nhom-truong">
                <label>Đường dẫn Logo SVG</label>
                <input type="text" name="logo_url" class="o-nhap" placeholder="/hinh_anh/thuong_hieu/apple.png">
            </div>
            <button type="submit" class="nut nut-xanh" style="width:100%">Lưu thương hiệu</button>
        </form>
    </div>

    <div class="qt-card">
        <div class="qt-card-head"><h2>Danh sách thương hiệu ({{ $thuongHieu->count() }})</h2></div>
        <div class="qt-table-wrap">
            <table class="qt-table">
                <thead>
                    <tr>
                        <th>Logo</th>
                        <th>Thương hiệu &amp; Quốc gia</th>
                        <th>Số SP</th>
                        <th>Trạng thái</th>
                        <th>Xóa</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($thuongHieu as $th)
                        <tr>
                            <td><img src="{{ asset(ltrim($th->logo_url ?: 'hinh_anh/thuong_hieu/apple.png', '/')) }}" alt="{{ $th->name }}" style="height:30px"></td>
                            <td>
                                <form action="{{ url('/quan-tri/thuong-hieu/'.$th->id) }}" method="POST" style="display:flex;gap:6px;align-items:center">
                                    @csrf
                                    <input type="text" name="name" value="{{ $th->name }}" class="o-nhap" style="padding:5px 8px;width:140px">
                                    <input type="text" name="country" value="{{ $th->country }}" class="o-nhap" style="padding:5px 8px;width:120px">
                                    <label style="font-size:12px"><input type="checkbox" name="is_active" value="1" @checked($th->is_active)> Hiện</label>
                                    <button type="submit" class="nut nut-xanh nut-nho" style="padding:5px 10px">Lưu</button>
                                </form>
                            </td>
                            <td><strong>{{ $th->products_count }}</strong></td>
                            <td><span class="huy-hieu {{ $th->is_active ? 'huy-hieu-xanh-la' : 'huy-hieu-xam' }}">{{ $th->is_active ? 'Hoạt động' : 'Ẩn' }}</span></td>
                            <td>
                                <form action="{{ url('/quan-tri/thuong-hieu/'.$th->id) }}" method="POST" onsubmit="return confirm('Xóa thương hiệu này?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="nut nut-vien nut-nho" style="color:var(--kt-crimson)">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
