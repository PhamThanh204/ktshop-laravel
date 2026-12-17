@extends('bo_cuc.quan_tri')

@section('tieu_de', ($sanPham ? 'Sửa: '.$sanPham->name : 'Thêm sản phẩm mới').' | KT Shop Admin')
@section('tieu_de_trang', $sanPham ? "Chỉnh sửa sản phẩm: {$sanPham->name}" : 'Thêm điện thoại mới')

@section('noi_dung')
<div style="margin-bottom:12px">
    <a href="{{ url('/quan-tri/san-pham') }}" class="nut nut-vien nut-nho">← Quay lại danh sách sản phẩm</a>
</div>

<form action="{{ $sanPham ? url('/quan-tri/san-pham/'.$sanPham->id) : url('/quan-tri/san-pham') }}" method="POST">
    @csrf
    <div class="qt-card">
        <h2 style="margin:0 0 14px;font-size:16px">1. Thông tin chung &amp; SEO</h2>
        <div style="display:grid;grid-template-columns:2fr 1fr 1fr;gap:12px">
            <div class="nhom-truong">
                <label>Tên điện thoại *</label>
                <input type="text" name="name" class="o-nhap" required value="{{ old('name', $sanPham?->name) }}">
            </div>
            <div class="nhom-truong">
                <label>Danh mục *</label>
                <select name="category_id" class="o-nhap" required>
                    @foreach($danhMuc as $dm)
                        <option value="{{ $dm->id }}" @selected(old('category_id', $sanPham?->category_id) == $dm->id)>{{ $dm->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="nhom-truong">
                <label>Thương hiệu *</label>
                <select name="brand_id" class="o-nhap" required>
                    @foreach($thuongHieu as $th)
                        <option value="{{ $th->id }}" @selected(old('brand_id', $sanPham?->brand_id) == $th->id)>{{ $th->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px">
            <div class="nhom-truong">
                <label>Bảo hành (tháng) *</label>
                <input type="number" name="warranty_months" class="o-nhap" value="{{ old('warranty_months', $sanPham?->warranty_months ?? 12) }}" min="0">
            </div>
            <div class="nhom-truong">
                <label>Trạng thái *</label>
                <select name="status" class="o-nhap">
                    <option value="active" @selected(old('status', $sanPham?->status ?? 'active') === 'active')>Đang kinh doanh</option>
                    <option value="draft" @selected(old('status', $sanPham?->status) === 'draft')>Bản nháp</option>
                    <option value="discontinued" @selected(old('status', $sanPham?->status) === 'discontinued')>Ngừng kinh doanh</option>
                </select>
            </div>
            <div class="nhom-truong" style="display:flex;align-items:flex-end;padding-bottom:8px">
                <label style="display:flex;align-items:center;gap:8px;margin:0">
                    <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $sanPham?->is_featured))>
                    <span>Hiển thị ở mục Nổi bật trang chủ</span>
                </label>
            </div>
        </div>

        <div class="nhom-truong">
            <label>Mô tả ngắn</label>
            <input type="text" name="short_description" class="o-nhap" value="{{ old('short_description', $sanPham?->short_description) }}">
        </div>
        <div class="nhom-truong">
            <label>Bài viết mô tả chi tiết</label>
            <textarea name="description" rows="4" class="o-nhap">{{ old('description', $sanPham?->description) }}</textarea>
        </div>
    </div>

    @if(! $sanPham)
        <div class="qt-card">
            <h2 style="margin:0 0 14px;font-size:16px">2. Biến thể mặc định ban đầu</h2>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px">
                <div class="nhom-truong"><label>Mã SKU *</label><input type="text" name="sku" class="o-nhap" required placeholder="VD: IP17-256-DEN"></div>
                <div class="nhom-truong"><label>Tên biến thể *</label><input type="text" name="variant_name" class="o-nhap" required placeholder="8GB/256GB - Đen"></div>
                <div class="nhom-truong"><label>Màu chi tiết</label><input type="text" name="color" class="o-nhap" value="Đen"></div>
                <div class="nhom-truong"><label>Nhóm màu lọc</label><input type="text" name="color_group" class="o-nhap" value="Đen"></div>
                <div class="nhom-truong"><label>RAM (GB)</label><input type="number" name="ram_gb" class="o-nhap" value="8"></div>
                <div class="nhom-truong"><label>ROM (GB)</label><input type="number" name="storage_gb" class="o-nhap" value="256"></div>
                <div class="nhom-truong"><label>Giá niêm yết *</label><input type="number" name="original_price" class="o-nhap" required value="22990000"></div>
                <div class="nhom-truong"><label>Giá bán ưu đãi *</label><input type="number" name="sale_price" class="o-nhap" required value="20990000"></div>
                <div class="nhom-truong"><label>Giá vốn *</label><input type="number" name="cost_price" class="o-nhap" required value="18500000"></div>
                <div class="nhom-truong" style="grid-column:1/-1"><label>Đường dẫn ảnh sản phẩm</label><input type="text" name="image_url" class="o-nhap" value="/hinh_anh/san_pham/placeholder-phone.png" placeholder="/hinh_anh/san_pham/..."></div>
            </div>
        </div>
    @endif

    <div class="qt-card">
        <h2 style="margin:0 0 14px;font-size:16px">3. Thông số kỹ thuật &amp; Tính năng lọc</h2>
        @php
            $specMap = $sanPham ? $sanPham->specifications->keyBy('attribute_id') : collect();
            $selectedFeatures = $sanPham ? $sanPham->features->pluck('id')->all() : [];
        @endphp
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px">
            @foreach($thongSoAttr as $attr)
                @php $cur = $specMap->get($attr->id); @endphp
                <div style="display:grid;grid-template-columns:1.2fr 1.2fr 0.8fr;gap:6px;align-items:center">
                    <label style="font-size:12px;font-weight:700;margin:0">{{ $attr->name }} {{ $attr->unit ? '('.$attr->unit.')' : '' }}</label>
                    <input type="text" name="specs[{{ $attr->id }}][spec_value]" value="{{ $cur?->spec_value }}" class="o-nhap" style="padding:6px 8px" placeholder="Giá trị hiển thị">
                    <input type="number" step="0.01" name="specs[{{ $attr->id }}][numeric_value]" value="{{ $cur?->numeric_value }}" class="o-nhap" style="padding:6px 8px" placeholder="Số lọc">
                </div>
            @endforeach
        </div>

        <strong style="display:block;margin-bottom:8px;font-size:13px">Tính năng &amp; Nhu cầu:</strong>
        <div style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:16px">
            @foreach($tinhNang as $f)
                <label style="display:inline-flex;align-items:center;gap:6px;background:var(--kt-surface-recessed);padding:6px 10px;border-radius:8px;border:1px solid var(--kt-border-strong);font-size:12px">
                    <input type="checkbox" name="features[]" value="{{ $f->id }}" @checked(in_array($f->id, $selectedFeatures, true))>
                    <span>{{ $f->name }}</span>
                </label>
            @endforeach
        </div>

        <button type="submit" class="nut nut-xanh d-inline-flex align-items-center gap-2"><i class="ph ph-floppy-disk" aria-hidden="true"></i><span>Lưu thông tin sản phẩm</span></button>
    </div>
</form>

@if($sanPham)
    <div class="qt-card">
        <h2 style="margin:0 0 12px;font-size:16px" class="d-flex align-items-center gap-2"><i class="ph-duotone ph-package" style="color:var(--sa-tuong-tac)" aria-hidden="true"></i><span>Các biến thể hiện có ({{ $sanPham->variants->count() }})</span></h2>
        <div class="qt-table-wrap" style="margin-bottom:18px">
            <table class="qt-table">
                <thead>
                    <tr><th>SKU</th><th>Tên phiên bản</th><th>RAM/ROM</th><th>Giá bán</th><th>Giá vốn</th><th>Tồn kho IMEI</th></tr>
                </thead>
                <tbody>
                    @foreach($sanPham->variants as $v)
                        <tr>
                            <td><code>{{ $v->sku }}</code></td>
                            <td><strong>{{ $v->variant_name }}</strong></td>
                            <td>{{ $v->ram }} / {{ $v->storage }}</td>
                            <td style="color:var(--kt-crimson);font-weight:700">{{ \App\Helpers\DinhDangHelper::tienVnd($v->sale_price) }}</td>
                            <td>{{ \App\Helpers\DinhDangHelper::tienVnd($v->cost_price) }}</td>
                            <td><strong>{{ $v->stock_quantity }}</strong> máy</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h3 style="margin:0 0 10px;font-size:14px" class="d-flex align-items-center gap-2"><i class="ph-duotone ph-plus-circle" style="color:var(--sa-tuong-tac)" aria-hidden="true"></i><span>Thêm biến thể mới cho {{ $sanPham->name }}</span></h3>
        <form action="{{ url('/quan-tri/san-pham/'.$sanPham->id.'/bien-the') }}" method="POST" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:10px;align-items:end">
            @csrf
            <div><label style="font-size:12px;font-weight:700">SKU *</label><input type="text" name="sku" class="o-nhap" required></div>
            <div><label style="font-size:12px;font-weight:700">Tên biến thể *</label><input type="text" name="variant_name" class="o-nhap" required></div>
            <div><label style="font-size:12px;font-weight:700">Màu sắc</label><input type="text" name="color" class="o-nhap"></div>
            <div><label style="font-size:12px;font-weight:700">Nhóm màu</label><input type="text" name="color_group" class="o-nhap"></div>
            <div><label style="font-size:12px;font-weight:700">RAM (GB)</label><input type="number" name="ram_gb" class="o-nhap" value="12"></div>
            <div><label style="font-size:12px;font-weight:700">ROM (GB)</label><input type="number" name="storage_gb" class="o-nhap" value="256"></div>
            <div><label style="font-size:12px;font-weight:700">Giá niêm yết *</label><input type="number" name="original_price" class="o-nhap" required></div>
            <div><label style="font-size:12px;font-weight:700">Giá bán *</label><input type="number" name="sale_price" class="o-nhap" required></div>
            <div><label style="font-size:12px;font-weight:700">Giá vốn *</label><input type="number" name="cost_price" class="o-nhap" required></div>
            <button type="submit" class="nut nut-vang nut-nho">Thêm biến thể</button>
        </form>
    </div>
@endif
@endsection
