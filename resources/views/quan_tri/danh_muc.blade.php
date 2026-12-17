@extends('bo_cuc.quan_tri')

@section('tieu_de', 'Quản lý Danh mục | KT Shop Admin')
@section('tieu_de_trang', 'Quản lý Danh mục sản phẩm')

@section('noi_dung')
<div style="display:grid;grid-template-columns:340px 1fr;gap:18px;align-items:start" class="chi-tiet-hai-cot">
    <div class="qt-card">
        <h2 style="margin:0 0 14px;font-size:16px" class="d-flex align-items-center gap-2"><i class="ph-duotone ph-plus-circle" style="color:var(--sa-tuong-tac)" aria-hidden="true"></i><span>Thêm danh mục mới</span></h2>
        <form action="{{ url('/quan-tri/danh-muc') }}" method="POST">
            @csrf
            <div class="nhom-truong">
                <label>Tên danh mục *</label>
                <input type="text" name="name" class="o-nhap" required placeholder="VD: Điện thoại Pin trâu">
            </div>
            <div class="nhom-truong">
                <label>Danh mục cha</label>
                <select name="parent_id" class="o-nhap">
                    <option value="">-- Danh mục gốc --</option>
                    @foreach($danhMuc as $dm)
                        <option value="{{ $dm->id }}">{{ $dm->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="nhom-truong">
                <label>Thứ tự hiển thị</label>
                <input type="number" name="sort_order" class="o-nhap" value="0" min="0">
            </div>
            <div class="nhom-truong">
                <label>Mô tả ngắn</label>
                <textarea name="description" rows="2" class="o-nhap"></textarea>
            </div>
            <button type="submit" class="nut nut-xanh" style="width:100%">Lưu danh mục</button>
        </form>
    </div>

    <div class="qt-card">
        <div class="qt-card-head"><h2>Danh sách danh mục ({{ $danhMuc->count() }})</h2></div>
        <div class="qt-table-wrap">
            <table class="qt-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tên danh mục &amp; Slug</th>
                        <th>Số SP</th>
                        <th>Thứ tự</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($danhMuc as $dm)
                        <tr>
                            <td>#{{ $dm->id }}</td>
                            <td>
                                <form action="{{ url('/quan-tri/danh-muc/'.$dm->id) }}" method="POST" style="display:flex;gap:6px;align-items:center">
                                    @csrf
                                    <input type="text" name="name" value="{{ $dm->name }}" class="o-nhap" style="padding:5px 8px;width:190px">
                                    <input type="number" name="sort_order" value="{{ $dm->sort_order }}" class="o-nhap" style="padding:5px 6px;width:62px">
                                    <label style="font-size:12px;white-space:nowrap"><input type="checkbox" name="is_active" value="1" @checked($dm->is_active)> Hiện</label>
                                    <button type="submit" class="nut nut-xanh nut-nho" style="padding:5px 10px">Lưu</button>
                                </form>
                                <small style="color:var(--kt-ink-secondary)">/{{ $dm->slug }}</small>
                            </td>
                            <td><strong>{{ $dm->products_count }}</strong></td>
                            <td>{{ $dm->sort_order }}</td>
                            <td><span class="huy-hieu {{ $dm->is_active ? 'huy-hieu-xanh-la' : 'huy-hieu-xam' }}">{{ $dm->is_active ? 'Hiển thị' : 'Đã ẩn' }}</span></td>
                            <td>
                                <form action="{{ url('/quan-tri/danh-muc/'.$dm->id) }}" method="POST" onsubmit="return confirm('Xóa danh mục này?')">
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
