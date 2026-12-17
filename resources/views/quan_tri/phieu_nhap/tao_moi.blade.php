@extends('bo_cuc.quan_tri')

@section('tieu_de', 'Lập phiếu nhập kho hàng loạt IMEI | KT Shop Admin')
@section('tieu_de_trang', 'Lập Phiếu nhập kho hàng loạt IMEI (Kiểm tra trùng tức thì)')

@section('noi_dung')
<div style="margin-bottom:12px">
    <a href="{{ url('/quan-tri/phieu-nhap') }}" class="nut nut-vien nut-nho">← Danh sách phiếu nhập</a>
</div>

<div class="qt-card" style="max-width:880px">
    <form id="qt-form-nhap-kho">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
            <div class="nhom-truong">
                <label>Nhà cung cấp *</label>
                <select name="supplier_id" class="o-nhap" required>
                    @foreach($nhaCungCap as $ncc)
                        <option value="{{ $ncc->id }}">{{ $ncc->code }} — {{ $ncc->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="nhom-truong">
                <label>Kho nhập hàng *</label>
                <select name="warehouse_id" class="o-nhap" required>
                    @foreach($khoHang as $k)
                        <option value="{{ $k->id }}">{{ $k->code }} — {{ $k->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:2fr 1fr;gap:14px">
            <div class="nhom-truong">
                <label>Chọn biến thể điện thoại *</label>
                <select name="variant_id" class="o-nhap" required>
                    @foreach($bienThe as $v)
                        <option value="{{ $v->id }}">
                            {{ $v->product?->name }} — {{ $v->variant_name }} ({{ $v->sku }}) | Tồn hiện tại: {{ $v->stock_quantity }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="nhom-truong">
                <label>Giá vốn đơn vị (VNĐ) *</label>
                <input type="number" name="unit_cost" class="o-nhap" required min="0" value="25000000">
            </div>
        </div>

        <div class="nhom-truong">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;flex-wrap:wrap;gap:8px">
                <label style="margin:0">Dán danh sách IMEI (mỗi dòng 1 mã IMEI hoặc <code>IMEI,SERIAL</code>) *</label>
                <div style="display:flex;gap:8px">
                    <button type="button" id="qt-btn-sinh-imei-mau" class="nut nut-vien nut-nho d-inline-flex align-items-center gap-1"><i class="ph ph-shuffle" aria-hidden="true"></i><span>Sinh 5 IMEI mẫu</span></button>
                    <button type="button" id="qt-btn-kiem-tra-imei" class="nut nut-den nut-nho d-inline-flex align-items-center gap-1"><i class="ph ph-magnifying-glass" aria-hidden="true"></i><span>Kiểm tra trùng lặp ngay</span></button>
                </div>
            </div>
            <textarea id="qt-textarea-imeis" name="imeis" rows="7" class="o-nhap" style="font-family:Consolas,monospace" required placeholder="358694202900001,SNKT900001&#10;358694202900002,SNKT900002"></textarea>
        </div>

        <div id="qt-ket-qua-kiem-tra-imei" style="margin-bottom:14px"></div>

        <div class="nhom-truong">
            <label>Ghi chú phiếu nhập</label>
            <input type="text" name="note" class="o-nhap" placeholder="VD: Nhập bổ sung lô hàng nguyên seal tháng 12">
        </div>

        <button type="submit" class="nut nut-xanh d-inline-flex align-items-center gap-2" style="padding:13px 22px"><i class="ph ph-check-circle" aria-hidden="true"></i><span>Hoàn tất nhập kho &amp; Cộng tồn IMEI</span></button>
    </form>
</div>
@endsection
