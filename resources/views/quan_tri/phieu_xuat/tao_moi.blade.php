@extends('bo_cuc.quan_tri')

@section('tieu_de', 'Lập phiếu xuất kho gắn IMEI | KT Shop Admin')
@section('tieu_de_trang', 'Lập Phiếu xuất kho gắn IMEI & Kích hoạt bảo hành điện tử')

@section('noi_dung')
<div style="margin-bottom:12px">
    <a href="{{ url('/quan-tri/phieu-xuat') }}" class="nut nut-vien nut-nho">← Danh sách phiếu xuất</a>
</div>

<div class="qt-card">
    <form id="qt-form-xuat-kho">
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px">
            <div class="nhom-truong">
                <label>Kho xuất hàng *</label>
                <select id="qt-xuat-warehouse-id" name="warehouse_id" class="o-nhap" required>
                    @foreach($khoHang as $k)
                        <option value="{{ $k->id }}">{{ $k->code }} — {{ $k->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="nhom-truong">
                <label>Loại xuất kho *</label>
                <select name="export_type" class="o-nhap" required>
                    <option value="sale">Xuất bán theo đơn hàng (Kích hoạt bảo hành)</option>
                    <option value="warranty">Xuất đổi bảo hành</option>
                    <option value="return_supplier">Xuất trả nhà cung cấp</option>
                    <option value="transfer">Điều chuyển kho</option>
                    <option value="damaged">Xuất hủy / Hư hỏng</option>
                </select>
            </div>
            <div class="nhom-truong">
                <label>Chọn đơn hàng cần xuất (tự nạp IMEI)</label>
                <select id="qt-xuat-order-id" name="order_id" class="o-nhap">
                    <option value="">-- Không gắn đơn / Xuất lẻ --</option>
                    @foreach($donCanXuat as $d)
                        <option value="{{ $d->id }}" @selected($orderIdMacDinh === $d->id)>
                            #{{ $d->order_code }} — {{ $d->recipient_name }} ({{ \App\Helpers\DinhDangHelper::trangThaiDonHang($d->order_status)['nhan'] }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="nhom-truong">
            <label>Hoặc chọn nhanh biến thể để xuất lẻ (không theo đơn hàng)</label>
            <select id="qt-xuat-variant-le" class="o-nhap">
                <option value="">-- Chọn biến thể --</option>
                @foreach($bienThe as $v)
                    <option value="{{ $v->id }}">{{ $v->product?->name }} — {{ $v->variant_name }} ({{ $v->sku }}) | Còn {{ $v->stock_quantity }}</option>
                @endforeach
            </select>
        </div>

        <div id="qt-vung-dong-xuat" style="margin:14px 0">
            <div style="padding:18px;border:1.5px dashed var(--kt-border-strong);border-radius:12px;text-align:center;color:var(--kt-ink-secondary)">
                Hãy chọn <strong>Đơn hàng</strong> hoặc <strong>Biến thể</strong> ở trên — hệ thống sẽ tự động tải danh sách mã IMEI <code>in_stock</code> sẵn sàng để tích chọn.
            </div>
        </div>

        <div class="nhom-truong">
            <label>Ghi chú phiếu xuất</label>
            <input type="text" name="note" class="o-nhap" placeholder="VD: Đã kiểm tra ngoại quan nguyên seal trước khi bàn giao shipper">
        </div>

        <button type="submit" class="nut nut-xanh d-inline-flex align-items-center gap-2" style="padding:13px 22px"><i class="ph ph-check-circle" aria-hidden="true"></i><span>Hoàn tất xuất kho &amp; Kích hoạt bảo hành IMEI</span></button>
    </form>
</div>
@endsection
