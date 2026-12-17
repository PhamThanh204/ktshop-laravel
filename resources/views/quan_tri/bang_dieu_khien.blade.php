@extends('bo_cuc.quan_tri')

@section('tieu_de', 'Bảng điều khiển | Quản trị KT Shop')
@section('tieu_de_trang', 'Bảng điều khiển tổng quan')

@section('noi_dung')
<div class="qt-kpi-grid">
    <div class="qt-kpi-card" style="border-left:4px solid #2563eb">
        <div class="qt-kpi-label">Tổng doanh thu (Đã giao)</div>
        <div class="qt-kpi-val" style="color:#2563eb">{{ \App\Helpers\DinhDangHelper::tienVnd($tongQuan['tong_doanh_thu']) }}</div>
    </div>
    <div class="qt-kpi-card" style="border-left:4px solid #16a34a">
        <div class="qt-kpi-label">Lợi nhuận gộp thực tế</div>
        <div class="qt-kpi-val" style="color:#16a34a">{{ \App\Helpers\DinhDangHelper::tienVnd($tongQuan['loi_nhuan_gop']) }}</div>
    </div>
    <div class="qt-kpi-card" style="border-left:4px solid #f59e0b">
        <div class="qt-kpi-label">Đơn hàng / Chờ duyệt</div>
        <div class="qt-kpi-val">{{ $tongQuan['tong_don_hang'] }} <small style="font-size:14px;color:#d97706">({{ $tongQuan['don_cho_xac_nhan'] }} chờ)</small></div>
    </div>
    <div class="qt-kpi-card" style="border-left:4px solid #0f172a">
        <div class="qt-kpi-label">IMEI sẵn sàng trong kho</div>
        <div class="qt-kpi-val">{{ $tongQuan['tong_imei_trong_kho'] }} máy</div>
    </div>
    <div class="qt-kpi-card">
        <div class="qt-kpi-label">Sản phẩm đang bán</div>
        <div class="qt-kpi-val">{{ $tongQuan['san_pham_dang_ban'] }}</div>
    </div>
    <div class="qt-kpi-card">
        <div class="qt-kpi-label">Khách hàng thành viên</div>
        <div class="qt-kpi-val">{{ $tongQuan['tong_khach_hang'] }}</div>
    </div>
</div>

{{-- BIỂU ĐỒ CHART.JS TỪ API /api/v1/quan-tri/thong-ke --}}
<div style="display:grid;grid-template-columns:1.3fr 1fr;gap:18px" class="chi-tiet-hai-cot">
    <div class="qt-card">
        <div class="qt-card-head">
            <h2 class="d-flex align-items-center gap-2"><i class="ph-duotone ph-trend-up" style="color:var(--sa-tuong-tac)" aria-hidden="true"></i><span>Doanh thu theo ngày</span></h2>
        </div>
        <canvas id="qt-chart-doanh-thu" height="120"></canvas>
    </div>

    <div class="qt-card">
        <div class="qt-card-head">
            <h2 class="d-flex align-items-center gap-2"><i class="ph-duotone ph-trophy" style="color:var(--sa-bo-sung)" aria-hidden="true"></i><span>Top sản phẩm bán chạy</span></h2>
        </div>
        <canvas id="qt-chart-ban-chay" height="145"></canvas>
    </div>
</div>

<div style="display:grid;grid-template-columns:1.3fr 1fr;gap:18px" class="chi-tiet-hai-cot">
    {{-- ĐƠN HÀNG MỚI NHẤT --}}
    <div class="qt-card">
        <div class="qt-card-head">
            <h2 class="d-flex align-items-center gap-2"><i class="ph-duotone ph-shopping-bag" style="color:var(--sa-tuong-tac)" aria-hidden="true"></i><span>Đơn hàng mới nhất</span></h2>
            <a href="{{ url('/quan-tri/don-hang') }}" class="nut nut-vien nut-nho">Xem tất cả</a>
        </div>
        <div class="qt-table-wrap">
            <table class="qt-table">
                <thead>
                    <tr>
                        <th>Mã đơn</th>
                        <th>Khách hàng</th>
                        <th>Tổng tiền</th>
                        <th>Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($donMoiNhat as $don)
                        @php $tt = \App\Helpers\DinhDangHelper::trangThaiDonHang($don->order_status); @endphp
                        <tr>
                            <td><a href="{{ url('/quan-tri/don-hang/'.$don->id) }}" style="color:#2563eb;font-weight:700">{{ $don->order_code }}</a></td>
                            <td>{{ $don->recipient_name }}</td>
                            <td><strong>{{ \App\Helpers\DinhDangHelper::tienVnd($don->total_amount) }}</strong></td>
                            <td><span class="huy-hieu {{ $tt['lop'] }}">{{ $tt['nhan'] }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- CẢNH BÁO TỒN KHO THẤP TỪ VIEW v_low_stock_variants --}}
    <div class="qt-card">
        <div class="qt-card-head">
            <h2 class="d-flex align-items-center gap-2"><i class="ph-duotone ph-warning" style="color:var(--tt-canh-bao)" aria-hidden="true"></i><span>Cảnh báo tồn kho thấp (≤ 5 máy)</span></h2>
            <a href="{{ url('/quan-tri/phieu-nhap/tao-moi') }}" class="nut nut-vang nut-nho">+ Nhập kho IMEI</a>
        </div>
        <div class="qt-table-wrap">
            <table class="qt-table">
                <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Sản phẩm / Biến thể</th>
                        <th>Tồn</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tonThap as $v)
                        <tr>
                            <td><code>{{ $v['sku'] }}</code></td>
                            <td>
                                <strong>{{ $v['ten_san_pham'] }}</strong>
                                <div style="font-size:12px;color:#64748b">{{ $v['ten_bien_the'] }}</div>
                            </td>
                            <td><span class="huy-hieu huy-hieu-do">{{ $v['ton_kho'] }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" style="text-align:center;color:#64748b">Tất cả biến thể đều đủ tồn kho an toàn.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
@endpush
