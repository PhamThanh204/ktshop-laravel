@extends('bo_cuc.quan_tri')

@section('tieu_de', 'Banner & Nhật ký Email | KT Shop Admin')
@section('tieu_de_trang', 'Quản lý Banner quảng cáo & Nhật ký Email hệ thống')

@section('noi_dung')
<div class="qt-card">
    <h2 style="margin:0 0 12px;font-size:16px" class="d-flex align-items-center gap-2"><i class="ph-duotone ph-plus-circle" style="color:var(--sa-tuong-tac)" aria-hidden="true"></i><span>Thêm Banner trang chủ</span></h2>
    <form action="{{ url('/quan-tri/banner') }}" method="POST" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:10px;align-items:end">
        @csrf
        <div><label style="font-size:12px;font-weight:700">Tiêu đề *</label><input type="text" name="title" class="o-nhap" required></div>
        <div><label style="font-size:12px;font-weight:700">Đường dẫn ảnh *</label><input type="text" name="image_url" class="o-nhap" required value="/hinh_anh/banner/hero-flash-sale-cuoi-tuan.png"></div>
        <div><label style="font-size:12px;font-weight:700">Liên kết đích</label><input type="text" name="link_url" class="o-nhap" value="/dien-thoai"></div>
        <div>
            <label style="font-size:12px;font-weight:700">Vị trí *</label>
            <select name="position" class="o-nhap">
                <option value="hero_slider">Hero Slider chính</option>
                <option value="hero_side">Banner phụ bên phải</option>
                <option value="promo_strip">Dải ngang cam kết</option>
                <option value="category_banner">Banner danh mục</option>
            </select>
        </div>
        <div><label style="font-size:12px;font-weight:700">Thứ tự</label><input type="number" name="sort_order" class="o-nhap" value="1"></div>
        <button type="submit" class="nut nut-xanh nut-nho">Thêm Banner</button>
    </form>
</div>

<div class="qt-card">
    <h2 style="margin:0 0 12px;font-size:16px">Danh sách Banner hiện có</h2>
    <div class="qt-table-wrap">
        <table class="qt-table">
            <thead><tr><th>Xem trước</th><th>Tiêu đề &amp; Link</th><th>Vị trí</th><th>Trạng thái</th></tr></thead>
            <tbody>
                @foreach($banners as $b)
                    <tr>
                        <td><img src="{{ asset(ltrim($b->image_url, '/')) }}" alt="{{ $b->title }}" style="height:44px;border-radius:6px"></td>
                        <td><strong>{{ $b->title }}</strong><br><small style="color:var(--kt-ink-secondary)">{{ $b->link_url }}</small></td>
                        <td><code>{{ $b->position }}</code></td>
                        <td>
                            <form action="{{ url('/quan-tri/banner/'.$b->id.'/trang-thai') }}" method="POST">
                                @csrf
                                <button type="submit" class="huy-hieu {{ $b->is_active ? 'huy-hieu-xanh-la' : 'huy-hieu-xam' }}" style="border:0;cursor:pointer">
                                    {{ $b->is_active ? 'Đang hiện' : 'Đang ẩn' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="qt-card">
    <h2 style="margin:0 0 12px;font-size:16px" class="d-flex align-items-center gap-2"><i class="ph-duotone ph-envelope-simple" style="color:var(--sa-tuong-tac)" aria-hidden="true"></i><span>Nhật ký Email gần nhất</span></h2>
    <div class="qt-table-wrap">
        <table class="qt-table">
            <thead><tr><th>Thời gian</th><th>Người nhận</th><th>Loại mẫu</th><th>Tiêu đề</th><th>Trạng thái</th></tr></thead>
            <tbody>
                @foreach($emailLogs as $em)
                    <tr>
                        <td style="font-size:12px">{{ $em->created_at?->format('d/m/Y H:i') }}</td>
                        <td>{{ $em->recipient_email }}</td>
                        <td><code>{{ $em->template_type }}</code></td>
                        <td>{{ $em->subject }}</td>
                        <td><span class="huy-hieu {{ $em->status === 'sent' ? 'huy-hieu-xanh-la' : ($em->status === 'failed' ? 'huy-hieu-do' : 'huy-hieu-vang') }}">{{ $em->status }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
