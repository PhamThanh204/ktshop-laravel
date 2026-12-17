@extends('bo_cuc.quan_tri')

@section('tieu_de', 'Quản lý Khách hàng & Tài khoản | KT Shop Admin')
@section('tieu_de_trang', 'Quản lý Tài khoản Khách hàng & Quản trị')

@section('noi_dung')
{{-- 4 THẺ KPI TỔNG QUAN PHẲNG SẮC NÉT --}}
<div class="qt-kpi-grid">
    <div class="qt-kpi-card">
        <div class="qt-kpi-head">
            <span class="qt-kpi-label">Tổng tài khoản</span>
            <i class="ph-duotone ph-users" style="font-size:20px;color:var(--color-accent-cta)" aria-hidden="true"></i>
        </div>
        <div class="qt-kpi-val">{{ $thongKe['tong'] ?? 0 }}</div>
    </div>
    <div class="qt-kpi-card">
        <div class="qt-kpi-head">
            <span class="qt-kpi-label">Khách hàng</span>
            <i class="ph-duotone ph-user-circle" style="font-size:20px;color:var(--color-accent-cta)" aria-hidden="true"></i>
        </div>
        <div class="qt-kpi-val la-tuong-tac">{{ $thongKe['khach_hang'] ?? 0 }}</div>
    </div>
    <div class="qt-kpi-card">
        <div class="qt-kpi-head">
            <span class="qt-kpi-label">Quản trị viên</span>
            <i class="ph-duotone ph-shield-check" style="font-size:20px;color:var(--color-tone-dark)" aria-hidden="true"></i>
        </div>
        <div class="qt-kpi-val">{{ $thongKe['quan_tri'] ?? 0 }}</div>
    </div>
    <div class="qt-kpi-card">
        <div class="qt-kpi-head">
            <span class="qt-kpi-label">Đang bị khóa</span>
            <i class="ph-duotone ph-lock-key" style="font-size:20px;color:var(--color-accent-warm)" aria-hidden="true"></i>
        </div>
        <div class="qt-kpi-val la-cam">{{ $thongKe['bi_khoa'] ?? 0 }}</div>
    </div>
</div>

<div class="qt-card">
    {{-- THANH TÌM KIẾM, LỌC & NÚT THÊM KHÁCH HÀNG --}}
    <div class="qt-toolbar">
        <form action="{{ url('/quan-tri/nguoi-dung') }}" method="GET" class="qt-toolbar-filters">
            <input
                type="search"
                name="tu_khoa"
                value="{{ $boLoc['tu_khoa'] ?? '' }}"
                class="form-control form-control-sm"
                style="max-width:260px"
                placeholder="Tìm họ tên, Gmail hoặc SĐT..."
                aria-label="Tìm khách hàng"
            >
            <select name="vai_tro" class="form-select form-select-sm" aria-label="Lọc vai trò">
                <option value="">Tất cả vai trò</option>
                <option value="customer" @selected(($boLoc['vai_tro'] ?? '') === 'customer')>Khách hàng</option>
                <option value="admin" @selected(($boLoc['vai_tro'] ?? '') === 'admin')>Quản trị viên</option>
            </select>
            <select name="trang_thai" class="form-select form-select-sm" aria-label="Lọc trạng thái">
                <option value="">Tất cả trạng thái</option>
                <option value="active" @selected(($boLoc['trang_thai'] ?? '') === 'active')>Đang hoạt động</option>
                <option value="inactive" @selected(($boLoc['trang_thai'] ?? '') === 'inactive')>Chưa kích hoạt</option>
                <option value="locked" @selected(($boLoc['trang_thai'] ?? '') === 'locked')>Đang bị khóa</option>
            </select>
            <button type="submit" class="nut nut-vien nut-nho d-inline-flex align-items-center gap-1">
                <i class="ph ph-magnifying-glass" aria-hidden="true"></i>
                <span>Lọc</span>
            </button>
            @if(!empty($boLoc['tu_khoa']) || !empty($boLoc['vai_tro']) || !empty($boLoc['trang_thai']))
                <a href="{{ url('/quan-tri/nguoi-dung') }}" class="nut nut-vien nut-nho">Đặt lại</a>
            @endif
        </form>

        <button
            type="button"
            class="nut nut-xanh nut-nho d-inline-flex align-items-center gap-1"
            data-bs-toggle="modal"
            data-bs-target="#qt-modal-tao-user"
        >
            <i class="ph ph-user-plus" aria-hidden="true"></i>
            <span>Thêm khách hàng</span>
        </button>
    </div>

    {{-- BẢNG DANH SÁCH KHÁCH HÀNG & QUẢN TRỊ --}}
    <div class="qt-table-wrap">
        <table class="qt-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Họ tên &amp; Gmail</th>
                    <th>Số điện thoại</th>
                    <th>Vai trò</th>
                    <th>Đơn hàng</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($nguoiDung as $u)
                    @php $tt = \App\Helpers\DinhDangHelper::trangThaiTaiKhoan($u->status); @endphp
                    <tr>
                        <td class="so-lieu">#{{ $u->id }}</td>
                        <td>
                            <strong>{{ $u->full_name }}</strong>
                            <div style="color:var(--color-text-muted);font-size:12px">{{ $u->email }}</div>
                        </td>
                        <td class="so-lieu">{{ $u->phone ?: '—' }}</td>
                        <td>
                            <span class="huy-hieu {{ $u->role === 'admin' ? 'huy-hieu-vang' : 'huy-hieu-xanh-duong' }}">
                                {{ \App\Helpers\DinhDangHelper::vaiTro($u->role) }}
                            </span>
                        </td>
                        <td class="so-lieu"><strong>{{ $u->orders_count }}</strong></td>
                        <td><span class="huy-hieu {{ $tt['lop'] }}">{{ $tt['nhan'] }}</span></td>
                        <td>
                            <div class="qt-action-group">
                                <button
                                    type="button"
                                    class="qt-btn-icon"
                                    title="Chỉnh sửa thông tin"
                                    aria-label="Sửa {{ $u->full_name }}"
                                    data-qt-edit-user
                                    data-id="{{ $u->id }}"
                                    data-full-name="{{ $u->full_name }}"
                                    data-email="{{ $u->email }}"
                                    data-phone="{{ $u->phone ?? '' }}"
                                    data-role="{{ $u->role }}"
                                    data-gender="{{ $u->gender ?? '' }}"
                                    data-dob="{{ $u->date_of_birth?->format('Y-m-d') ?? '' }}"
                                    data-status="{{ $u->status }}"
                                    data-bs-toggle="modal"
                                    data-bs-target="#qt-modal-sua-user"
                                >
                                    <i class="ph ph-pencil-simple" aria-hidden="true"></i>
                                </button>

                                @if($u->id !== auth()->id())
                                    <form action="{{ url('/quan-tri/nguoi-dung/'.$u->id.'/trang-thai') }}" method="POST" style="display:inline">
                                        @csrf
                                        <input type="hidden" name="status" value="{{ $u->status === 'locked' ? 'active' : 'locked' }}">
                                        <button
                                            type="submit"
                                            class="qt-btn-icon"
                                            title="{{ $u->status === 'locked' ? 'Mở khóa tài khoản' : 'Khóa tài khoản' }}"
                                            aria-label="{{ $u->status === 'locked' ? 'Mở khóa' : 'Khóa' }} {{ $u->full_name }}"
                                        >
                                            <i class="ph {{ $u->status === 'locked' ? 'ph-lock-open' : 'ph-lock-simple' }}" aria-hidden="true"></i>
                                        </button>
                                    </form>

                                    <form
                                        action="{{ url('/quan-tri/nguoi-dung/'.$u->id) }}"
                                        method="POST"
                                        style="display:inline"
                                        onsubmit="return confirm('Bạn chắc chắn muốn xóa tài khoản {{ addslashes($u->email) }}?');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="qt-btn-icon danger"
                                            title="Xóa tài khoản"
                                            aria-label="Xóa {{ $u->full_name }}"
                                        >
                                            <i class="ph ph-trash" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                @else
                                    <span class="small" style="color:var(--color-text-muted)">Đang đăng nhập</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4" style="color:var(--color-text-muted)">
                            Không tìm thấy tài khoản nào khớp điều kiện lọc.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">{{ $nguoiDung->links() }}</div>
</div>

{{-- MODAL 1: THÊM KHÁCH HÀNG / TÀI KHOẢN MỚI --}}
<div class="modal fade" id="qt-modal-tao-user" tabindex="-1" aria-labelledby="qt-modal-tao-user-label" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form action="{{ url('/quan-tri/nguoi-dung') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title fs-6 fw-bold d-inline-flex align-items-center gap-2" id="qt-modal-tao-user-label">
                    <i class="ph-duotone ph-user-plus" style="color:var(--color-accent-cta)" aria-hidden="true"></i>
                    <span>Thêm tài khoản khách hàng mới</span>
                </h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold" for="tao-ho-ten">Họ và tên</label>
                        <input id="tao-ho-ten" type="text" name="full_name" class="form-control" required placeholder="Nguyễn Văn An">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold" for="tao-email">Địa chỉ Gmail</label>
                        <input id="tao-email" type="email" name="email" class="form-control" required placeholder="khachhang@gmail.com">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold" for="tao-sdt">Số điện thoại</label>
                        <input id="tao-sdt" type="text" name="phone" class="form-control" placeholder="0901234567">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold" for="tao-mk">Mật khẩu khởi tạo</label>
                        <input id="tao-mk" type="password" name="password" class="form-control" required minlength="6" placeholder="Tối thiểu 6 ký tự">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold" for="tao-role">Vai trò</label>
                        <select id="tao-role" name="role" class="form-select">
                            <option value="customer">Khách hàng</option>
                            <option value="admin">Quản trị viên</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold" for="tao-gender">Giới tính</label>
                        <select id="tao-gender" name="gender" class="form-select">
                            <option value="">Chưa chọn</option>
                            <option value="male">Nam</option>
                            <option value="female">Nữ</option>
                            <option value="other">Khác</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold" for="tao-status">Trạng thái</label>
                        <select id="tao-status" name="status" class="form-select">
                            <option value="active">Đang hoạt động</option>
                            <option value="inactive">Chưa kích hoạt</option>
                            <option value="locked">Bị khóa</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold" for="tao-dob">Ngày sinh</label>
                        <input id="tao-dob" type="date" name="date_of_birth" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="nut nut-vien nut-nho" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="nut nut-xanh nut-nho">Lưu tài khoản</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL 2: CHỈNH SỬA THÔNG TIN KHÁCH HÀNG --}}
<div class="modal fade" id="qt-modal-sua-user" tabindex="-1" aria-labelledby="qt-modal-sua-user-label" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form id="qt-form-sua-user" action="" method="POST" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h2 class="modal-title fs-6 fw-bold d-inline-flex align-items-center gap-2" id="qt-modal-sua-user-label">
                    <i class="ph-duotone ph-pencil-simple" style="color:var(--color-accent-cta)" aria-hidden="true"></i>
                    <span>Cập nhật thông tin tài khoản</span>
                </h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold" for="sua-ho-ten">Họ và tên</label>
                        <input id="sua-ho-ten" type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold" for="sua-email">Địa chỉ Gmail</label>
                        <input id="sua-email" type="email" name="email" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold" for="sua-sdt">Số điện thoại</label>
                        <input id="sua-sdt" type="text" name="phone" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold" for="sua-mk">Đặt mật khẩu mới (để trống nếu giữ nguyên)</label>
                        <input id="sua-mk" type="password" name="password" class="form-control" minlength="6" placeholder="Không bắt buộc">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold" for="sua-role">Vai trò</label>
                        <select id="sua-role" name="role" class="form-select">
                            <option value="customer">Khách hàng</option>
                            <option value="admin">Quản trị viên</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold" for="sua-gender">Giới tính</label>
                        <select id="sua-gender" name="gender" class="form-select">
                            <option value="">Chưa chọn</option>
                            <option value="male">Nam</option>
                            <option value="female">Nữ</option>
                            <option value="other">Khác</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold" for="sua-status">Trạng thái</label>
                        <select id="sua-status" name="status" class="form-select">
                            <option value="active">Đang hoạt động</option>
                            <option value="inactive">Chưa kích hoạt</option>
                            <option value="locked">Bị khóa</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold" for="sua-dob">Ngày sinh</label>
                        <input id="sua-dob" type="date" name="date_of_birth" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="nut nut-vien nut-nho" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="nut nut-xanh nut-nho">Lưu cập nhật</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const formSua = document.getElementById('qt-form-sua-user');
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-qt-edit-user]');
        if (!btn || !formSua) return;
        const id = btn.getAttribute('data-id');
        formSua.action = `/quan-tri/nguoi-dung/${id}`;
        document.getElementById('sua-ho-ten').value = btn.getAttribute('data-full-name') || '';
        document.getElementById('sua-email').value = btn.getAttribute('data-email') || '';
        document.getElementById('sua-sdt').value = btn.getAttribute('data-phone') || '';
        document.getElementById('sua-role').value = btn.getAttribute('data-role') || 'customer';
        document.getElementById('sua-gender').value = btn.getAttribute('data-gender') || '';
        document.getElementById('sua-dob').value = btn.getAttribute('data-dob') || '';
        document.getElementById('sua-status').value = btn.getAttribute('data-status') || 'active';
        document.getElementById('sua-mk').value = '';
    });
});
</script>
@endsection
