@extends('bo_cuc.quan_tri')

@section('tieu_de', 'Quản lý Đánh giá khách hàng | KT Shop Admin')
@section('tieu_de_trang', '⭐ Quản lý & Phản hồi đánh giá khách hàng')

@section('noi_dung')
<div class="qt-card">
    <div style="display:flex;gap:8px;margin-bottom:14px">
        <a href="{{ url('/quan-tri/danh-gia') }}" class="nut nut-nho {{ !$trangThaiLoc ? 'nut-den' : 'nut-vien' }}">Tất cả</a>
        <a href="{{ url('/quan-tri/danh-gia?status=approved') }}" class="nut nut-nho {{ $trangThaiLoc === 'approved' ? 'nut-den' : 'nut-vien' }}">Đang hiển thị</a>
        <a href="{{ url('/quan-tri/danh-gia?status=pending') }}" class="nut nut-nho {{ $trangThaiLoc === 'pending' ? 'nut-den' : 'nut-vien' }}">Chờ duyệt</a>
        <a href="{{ url('/quan-tri/danh-gia?status=hidden') }}" class="nut nut-nho {{ $trangThaiLoc === 'hidden' ? 'nut-den' : 'nut-vien' }}">Đã ẩn</a>
    </div>

    @foreach($danhGia as $dg)
        <div style="border:1px solid #e2e8f0;border-radius:12px;padding:14px;margin-bottom:12px">
            <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px">
                <div>
                    <strong>{{ $dg->user?->full_name }}</strong> đánh giá
                    <a href="{{ url('/san-pham/'.($dg->product?->slug ?? '')) }}" style="color:var(--kt-cobalt);font-weight:700">{{ $dg->product?->name }}</a>
                    <span style="color:var(--kt-gold);margin-left:8px;display:inline-flex;gap:2px">@for($i = 1; $i <= (int) $dg->rating; $i++)<i class="ph-fill ph-star" aria-hidden="true"></i>@endfor</span>
                </div>
                <span style="font-size:12px;color:#64748b">{{ $dg->created_at?->format('d/m/Y H:i') }}</span>
            </div>
            <p style="margin:8px 0"><strong>{{ $dg->title }}</strong> — {{ $dg->comment }}</p>

            <form class="qt-form-phan-hoi-dg" data-review-id="{{ $dg->id }}" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                <input type="text" name="admin_reply" value="{{ $dg->admin_reply }}" class="o-nhap" style="flex:1;min-width:240px" placeholder="Nhập câu trả lời từ KT Shop...">
                <select name="status" class="o-nhap" style="width:150px">
                    <option value="approved" @selected($dg->status === 'approved')>Hiển thị</option>
                    <option value="pending" @selected($dg->status === 'pending')>Chờ duyệt</option>
                    <option value="hidden" @selected($dg->status === 'hidden')>Ẩn đánh giá</option>
                </select>
                <button type="submit" class="nut nut-xanh nut-nho">Lưu phản hồi</button>
            </form>
        </div>
    @endforeach
    <div>{{ $danhGia->links() }}</div>
</div>
@endsection
