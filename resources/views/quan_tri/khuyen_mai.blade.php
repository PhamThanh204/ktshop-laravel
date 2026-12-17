@extends('bo_cuc.quan_tri')

@section('tieu_de', 'Quản lý Mã khuyến mãi | KT Shop Admin')
@section('tieu_de_trang', 'Quản lý Mã khuyến mãi')

@section('noi_dung')
<div class="qt-card">
    <h2 style="margin:0 0 12px;font-size:16px" class="d-flex align-items-center gap-2"><i class="ph-duotone ph-plus-circle" style="color:var(--sa-tuong-tac)" aria-hidden="true"></i><span>Tạo mã khuyến mãi mới</span></h2>
    <form action="{{ url('/quan-tri/khuyen-mai') }}" method="POST" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px;align-items:end">
        @csrf
        <div><label style="font-size:12px;font-weight:700">Mã Code *</label><input type="text" name="code" class="o-nhap" required placeholder="SALE2026"></div>
        <div><label style="font-size:12px;font-weight:700">Tên chương trình *</label><input type="text" name="name" class="o-nhap" required placeholder="Giảm 500K"></div>
        <div>
            <label style="font-size:12px;font-weight:700">Loại giảm *</label>
            <select name="discount_type" class="o-nhap">
                <option value="fixed_amount">Số tiền cố định (VNĐ)</option>
                <option value="percentage">Phần trăm (%)</option>
            </select>
        </div>
        <div><label style="font-size:12px;font-weight:700">Giá trị giảm *</label><input type="number" name="discount_value" class="o-nhap" required value="500000"></div>
        <div><label style="font-size:12px;font-weight:700">Đơn tối thiểu *</label><input type="number" name="min_order_amount" class="o-nhap" required value="5000000"></div>
        <div><label style="font-size:12px;font-weight:700">Giảm tối đa (nếu %)</label><input type="number" name="max_discount_amount" class="o-nhap" placeholder="1500000"></div>
        <div><label style="font-size:12px;font-weight:700">Tổng lượt</label><input type="number" name="usage_limit" class="o-nhap" value="100"></div>
        <div><label style="font-size:12px;font-weight:700">Lượt / khách *</label><input type="number" name="usage_limit_per_user" class="o-nhap" required value="1"></div>
        <div><label style="font-size:12px;font-weight:700">Bắt đầu *</label><input type="datetime-local" name="start_at" class="o-nhap" required value="{{ now()->format('Y-m-d\TH:i') }}"></div>
        <div><label style="font-size:12px;font-weight:700">Kết thúc *</label><input type="datetime-local" name="end_at" class="o-nhap" required value="{{ now()->addDays(30)->format('Y-m-d\TH:i') }}"></div>
        <button type="submit" class="nut nut-xanh nut-nho">Tạo mã KM</button>
    </form>
</div>

<div class="qt-card">
    <div class="qt-table-wrap">
        <table class="qt-table">
            <thead>
                <tr><th>Mã Code</th><th>Chương trình</th><th>Mức giảm</th><th>Đơn tối thiểu</th><th>Đã dùng</th><th>Hiệu lực</th><th>Trạng thái</th></tr>
            </thead>
            <tbody>
                @foreach($khuyenMai as $km)
                    <tr>
                        <td><strong style="color:var(--kt-accent)">{{ $km->code }}</strong></td>
                        <td>{{ $km->name }}</td>
                        <td><strong>{{ $km->discount_type === 'percentage' ? $km->discount_value.'%' : \App\Helpers\DinhDangHelper::tienVnd($km->discount_value) }}</strong></td>
                        <td>{{ \App\Helpers\DinhDangHelper::tienVnd($km->min_order_amount) }}</td>
                        <td>{{ $km->used_count }} / {{ $km->usage_limit ?? '∞' }}</td>
                        <td style="font-size:12px">{{ $km->start_at?->format('d/m/Y') }} – {{ $km->end_at?->format('d/m/Y') }}</td>
                        <td>
                            <form action="{{ url('/quan-tri/khuyen-mai/'.$km->id.'/trang-thai') }}" method="POST">
                                @csrf
                                <button type="submit" class="huy-hieu {{ $km->is_active ? 'huy-hieu-xanh-la' : 'huy-hieu-xam' }}" style="border:0;cursor:pointer">
                                    {{ $km->is_active ? 'Đang bật (Bấm tắt)' : 'Đang tắt (Bấm bật)' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
