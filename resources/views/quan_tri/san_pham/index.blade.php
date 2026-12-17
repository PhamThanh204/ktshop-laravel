@extends('bo_cuc.quan_tri')

@section('tieu_de', 'Quản lý Sản phẩm & Biến thể | KT Shop Admin')
@section('tieu_de_trang', 'Quản lý Sản phẩm & Biến thể')

@section('noi_dung')
<div class="qt-card">
    <div class="qt-card-head">
        <form action="{{ url('/quan-tri/san-pham') }}" method="GET" style="display:flex;gap:8px">
            <input type="text" name="tu_khoa" value="{{ $tuKhoa }}" class="o-nhap" placeholder="Tìm tên điện thoại..." style="width:260px">
            <button type="submit" class="nut nut-den nut-nho">Tìm kiếm</button>
        </form>
        <a href="{{ url('/quan-tri/san-pham/tao-moi') }}" class="nut nut-vang nut-nho">+ Thêm điện thoại mới</a>
    </div>

    <div class="qt-table-wrap">
        <table class="qt-table">
            <thead>
                <tr>
                    <th>Ảnh</th>
                    <th>Tên sản phẩm</th>
                    <th>Danh mục / Hãng</th>
                    <th>Biến thể</th>
                    <th>Tổng tồn kho</th>
                    <th>Đã bán / Đánh giá</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sanPham as $sp)
                    @php $tt = \App\Helpers\DinhDangHelper::trangThaiSanPham($sp->status); @endphp
                    <tr>
                        <td>
                            <img src="{{ asset(ltrim($sp->primaryImage?->image_url ?? 'hinh_anh/san_pham/placeholder-phone.png', '/')) }}" alt="{{ $sp->name }}" style="width:48px;height:48px;object-fit:contain;background:var(--kt-surface-recessed);border-radius:8px;padding:3px">
                        </td>
                        <td>
                            <strong>{{ $sp->name }}</strong>
                            @if($sp->is_featured) <span class="huy-hieu huy-hieu-vang" style="font-size:10px">Nổi bật</span> @endif
                            <div style="font-size:12px;color:var(--kt-ink-secondary)">/{{ $sp->slug }}</div>
                        </td>
                        <td>{{ $sp->category?->name }}<br><small style="color:var(--kt-ink-secondary)">{{ $sp->brand?->name }}</small></td>
                        <td><strong>{{ $sp->variants_count }}</strong> phiên bản</td>
                        <td><strong style="color:{{ ($sp->variants_sum_stock_quantity ?? 0) <= 5 ? 'var(--kt-crimson)' : 'var(--kt-emerald-text)' }}">{{ (int) ($sp->variants_sum_stock_quantity ?? 0) }} máy</strong></td>
                        <td><span class="so-lieu">{{ $sp->sold_count }}</span> bán · <i class="ph-fill ph-star" style="color:var(--kt-gold)" aria-hidden="true"></i> <span class="so-lieu">{{ number_format((float) $sp->avg_rating, 1) }}</span></td>
                        <td><span class="huy-hieu {{ $tt['lop'] }}">{{ $tt['nhan'] }}</span></td>
                        <td>
                            <a href="{{ url('/quan-tri/san-pham/'.$sp->id.'/sua') }}" class="nut nut-xanh nut-nho">Sửa &amp; Biến thể</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div style="margin-top:14px">{{ $sanPham->links() }}</div>
</div>
@endsection
