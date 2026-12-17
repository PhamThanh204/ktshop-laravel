@extends('bo_cuc.khach_hang')

@section('tieu_de', 'Tài khoản, Yêu thích & Sổ địa chỉ | KT Shop')

@section('noi_dung')
<div class="khung-chinh" style="margin-top:20px;margin-bottom:32px">
    <div class="tk-layout">
        {{-- CỘT TRÁI: HỒ SƠ & ĐIỀU HƯỚNG TÀI KHOẢN --}}
        <aside class="tk-sidebar">
            <div class="tk-profile-head">
                <img src="{{ asset(ltrim($user->avatar_url ?: 'hinh_anh/bieu_tuong/avatar-default.png', '/')) }}" alt="{{ $user->full_name }}" class="tk-avatar">
                <strong class="tk-user-name">{{ $user->full_name }}</strong>
                <div class="tk-user-email">{{ $user->email }}</div>
                <span class="huy-hieu huy-hieu-xanh-duong mt-2">{{ \App\Helpers\DinhDangHelper::vaiTro($user->role) }}</span>
            </div>

            {{-- 3 Ô THỐNG KÊ: TỔNG ĐƠN | ĐÃ GIAO | YÊU THÍCH --}}
            <div class="tk-stats-grid">
                <div class="tk-stat-item">
                    <strong class="so-lieu">{{ $tongDon }}</strong>
                    <span>Tổng đơn</span>
                </div>
                <div class="tk-stat-item tk-stat-success">
                    <strong class="so-lieu">{{ $donThanhCong }}</strong>
                    <span>Đã giao</span>
                </div>
                <div class="tk-stat-item tk-stat-accent">
                    <strong class="so-lieu" id="kt-tk-wishlist-count" data-wishlist-badge>{{ $soLuongYeuThich ?? 0 }}</strong>
                    <span>Yêu thích</span>
                </div>
            </div>

            {{-- MENU ĐIỀU HƯỚNG PHOSPHOR ICONS (0 EMOJI) --}}
            <nav class="tk-nav" aria-label="Điều hướng tài khoản">
                <a href="{{ url('/don-hang') }}" class="tk-nav-item">
                    <i class="ph-duotone ph-package" aria-hidden="true"></i>
                    <span>Đơn hàng của tôi</span>
                </a>
                <button type="button" class="tk-nav-item" data-tk-tab="yeu-thich">
                    <i class="ph-duotone ph-heart" aria-hidden="true"></i>
                    <span>Sản phẩm yêu thích</span>
                    <span class="tk-nav-count so-lieu" data-wishlist-badge>{{ $soLuongYeuThich ?? 0 }}</span>
                </button>
                <button type="button" class="tk-nav-item active" data-tk-tab="ho-so">
                    <i class="ph-duotone ph-user-circle" aria-hidden="true"></i>
                    <span>Thông tin cá nhân</span>
                </button>
                <button type="button" class="tk-nav-item" data-tk-tab="dia-chi">
                    <i class="ph-duotone ph-map-pin" aria-hidden="true"></i>
                    <span>Sổ địa chỉ giao hàng</span>
                </button>
                <button type="button" class="tk-nav-item" data-tk-tab="bao-mat">
                    <i class="ph-duotone ph-lock-key" aria-hidden="true"></i>
                    <span>Đổi mật khẩu</span>
                </button>
                @if($user->laQuanTri())
                    <a href="{{ url('/quan-tri') }}" class="tk-nav-item tk-nav-admin">
                        <i class="ph-duotone ph-gear" aria-hidden="true"></i>
                        <span>Bảng điều khiển Quản trị</span>
                    </a>
                @endif
                <form action="{{ url('/dang-xuat') }}" method="POST" class="mt-2">
                    @csrf
                    <button type="submit" class="tk-nav-item tk-nav-logout w-100">
                        <i class="ph ph-sign-out" aria-hidden="true"></i>
                        <span>Đăng xuất</span>
                    </button>
                </form>
            </nav>
        </aside>

        {{-- CỘT PHẢI: CÁC TAB NỘI DUNG TÀI KHOẢN --}}
        <div class="tk-content">
            {{-- TAB 1: THÔNG TIN CÁ NHÂN --}}
            <section class="ct-section-card tk-panel active" id="tk-panel-ho-so" data-tk-panel="ho-so">
                <h2 class="ct-section-title">
                    <i class="ph-duotone ph-user-circle" aria-hidden="true"></i>
                    <span>Thông tin cá nhân</span>
                </h2>
                <form action="{{ url('/tai-khoan/cap-nhat') }}" method="POST">
                    @csrf
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="tk-ho-ten">Họ và tên</label>
                            <input id="tk-ho-ten" type="text" name="full_name" class="form-control" value="{{ old('full_name', $user->full_name) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="tk-sdt">Số điện thoại</label>
                            <input id="tk-sdt" type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}" placeholder="0901 234 567">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="tk-ngay-sinh">Ngày sinh</label>
                            <input id="tk-ngay-sinh" type="date" name="date_of_birth" class="form-control" value="{{ old('date_of_birth', $user->date_of_birth?->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="tk-gioi-tinh">Giới tính</label>
                            <select id="tk-gioi-tinh" name="gender" class="form-select">
                                <option value="">Chưa chọn</option>
                                <option value="male" @selected($user->gender === 'male')>Nam</option>
                                <option value="female" @selected($user->gender === 'female')>Nữ</option>
                                <option value="other" @selected($user->gender === 'other')>Khác</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="nut nut-xanh">Lưu thay đổi</button>
                </form>

                {{-- ĐỔI ĐỊA CHỈ GMAIL XÁC THỰC OTP THẬT --}}
                <div class="tk-email-box mt-4">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <div>
                            <h3 style="margin:0;font-size:15.5px;font-weight:800;color:var(--color-tone-dark)" class="d-flex align-items-center gap-2">
                                <i class="ph-duotone ph-envelope-simple" style="color:var(--color-accent-cta)" aria-hidden="true"></i>
                                <span>Đổi địa chỉ Gmail tài khoản</span>
                            </h3>
                            <div style="font-size:13px;color:var(--color-text-muted);margin-top:3px">
                                Gmail hiện tại: <strong id="tk-current-email-text" style="color:var(--color-text-main)">{{ $user->email }}</strong>
                                <span class="huy-hieu huy-hieu-xanh-la ms-1">Đã xác thực</span>
                            </div>
                        </div>
                    </div>

                    <div class="row g-2 align-items-end">
                        <div class="col-md-7">
                            <label class="form-label small fw-semibold" for="tk-new-email">Địa chỉ Gmail mới</label>
                            <input id="tk-new-email" type="email" class="form-control" placeholder="nhapgmailmoi@gmail.com">
                        </div>
                        <div class="col-md-5">
                            <button type="button" id="kt-btn-gui-otp-doi-email" class="nut nut-xanh w-100 d-inline-flex align-items-center justify-content-center gap-2" style="height:38px">
                                <i class="ph ph-paper-plane-tilt" aria-hidden="true"></i>
                                <span>Gửi mã OTP xác thực</span>
                            </button>
                        </div>
                    </div>

                    <div id="tk-doi-email-buoc-2" class="mt-3 pt-3 border-top" hidden>
                        <div id="tk-doi-email-dev-otp" class="hop-dev-gia-lap mb-2" style="display:none"></div>
                        <div class="row g-2 align-items-end">
                            <div class="col-md-7">
                                <label class="form-label small fw-semibold" for="tk-doi-email-otp">Nhập mã OTP 6 chữ số đã gửi tới Gmail mới</label>
                                <input id="tk-doi-email-otp" type="text" inputmode="numeric" maxlength="6" class="form-control so-lieu" placeholder="000000" style="letter-spacing:0.25em;font-weight:700">
                            </div>
                            <div class="col-md-5">
                                <button type="button" id="kt-btn-xac-nhan-doi-email" class="nut nut-den w-100 d-inline-flex align-items-center justify-content-center gap-2" style="height:38px">
                                    <i class="ph ph-check-circle" aria-hidden="true"></i>
                                    <span>Xác nhận đổi Gmail</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- TAB 2: SẢN PHẨM YÊU THÍCH (ĐƠN GIẢN, TRỰC QUAN, KHÔNG RELOAD) --}}
            <section class="ct-section-card tk-panel" id="tk-panel-yeu-thich" data-tk-panel="yeu-thich">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <h2 class="ct-section-title mb-0">
                        <i class="ph-duotone ph-heart" style="color:var(--sa-chinh)" aria-hidden="true"></i>
                        <span>Sản phẩm yêu thích</span>
                    </h2>
                    <a href="{{ url('/dien-thoai') }}" class="nut nut-vien nut-nho">Khám phá thêm điện thoại</a>
                </div>

                <div id="kt-wishlist-grid" class="tk-wishlist-grid">
                    @forelse($sanPhamYeuThich as $spYt)
                        @php
                            $btYt = $spYt->defaultVariant ?? $spYt->variants->first();
                            $giaBanYt = (float) ($btYt?->sale_price ?? 0);
                            $giaGocYt = (float) ($btYt?->original_price ?? 0);
                            $anhYt = $spYt->primaryImage?->image_url ?? '/hinh_anh/san_pham/placeholder-phone.png';
                            $conHangYt = $btYt && (int) $btYt->stock_quantity > 0;
                        @endphp
                        <article class="tk-wishlist-card" data-wishlist-item="{{ $spYt->id }}">
                            <button
                                type="button"
                                class="tk-wishlist-remove"
                                data-toggle-yeu-thich="{{ $spYt->id }}"
                                data-remove-wishlist-card="1"
                                title="Bỏ yêu thích"
                                aria-label="Bỏ {{ $spYt->name }} khỏi yêu thích"
                            >
                                <i class="ph ph-x" aria-hidden="true"></i>
                            </button>

                            <a href="{{ url('/san-pham/'.$spYt->slug) }}" class="tk-wishlist-thumb">
                                <img src="{{ asset(ltrim($anhYt, '/')) }}" alt="{{ $spYt->name }}" loading="lazy">
                            </a>

                            <div class="tk-wishlist-body">
                                <a href="{{ url('/san-pham/'.$spYt->slug) }}" class="tk-wishlist-name">{{ $spYt->name }}</a>
                                <div class="tk-wishlist-meta">
                                    @if($btYt?->storage)
                                        <span class="thong-so-chip">{{ $btYt->storage }}</span>
                                    @endif
                                    <span class="huy-hieu {{ $conHangYt ? 'huy-hieu-xanh-la' : 'huy-hieu-do' }}">
                                        {{ $conHangYt ? 'Còn hàng' : 'Tạm hết hàng' }}
                                    </span>
                                </div>
                                <div class="tk-wishlist-price">
                                    <span class="gia-ban">{{ \App\Helpers\DinhDangHelper::tienVnd($giaBanYt) }}</span>
                                    @if($giaGocYt > $giaBanYt)
                                        <span class="gia-goc">{{ \App\Helpers\DinhDangHelper::tienVnd($giaGocYt) }}</span>
                                    @endif
                                </div>
                                <div class="the-san-pham-hanh-dong">
                                    <button type="button" class="nut-them-gio-the" data-card-add-cart data-variant-id="{{ $btYt?->id }}" @if(!$conHangYt) disabled @endif>
                                        <i class="ph ph-shopping-cart-simple" aria-hidden="true"></i>
                                        <span>Thêm giỏ</span>
                                    </button>
                                    <button type="button" class="nut-mua-ngay-the" data-card-buy-now data-variant-id="{{ $btYt?->id }}" @if(!$conHangYt) disabled @endif>
                                        <span>{{ $conHangYt ? 'Mua ngay' : 'Hết hàng' }}</span>
                                    </button>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="tk-wishlist-empty">
                            <i class="ph-duotone ph-heart" aria-hidden="true"></i>
                            <h3>Danh sách yêu thích đang trống</h3>
                            <p>Nhấn biểu tượng trái tim trên bất kỳ điện thoại nào để lưu lại theo dõi giá và mua nhanh sau này.</p>
                            <a href="{{ url('/dien-thoai') }}" class="nut nut-xanh nut-nho">Xem điện thoại chính hãng</a>
                        </div>
                    @endforelse
                </div>
            </section>

            {{-- TAB 3: SỔ ĐỊA CHỈ GIAO HÀNG (AJAX KHÔNG RELOAD) --}}
            <section class="ct-section-card tk-panel" id="tk-panel-dia-chi" data-tk-panel="dia-chi">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <h2 class="ct-section-title mb-0">
                        <i class="ph-duotone ph-map-pin" aria-hidden="true"></i>
                        <span>Sổ địa chỉ giao hàng</span>
                    </h2>
                    <button type="button" id="kt-mo-modal-dia-chi" class="nut nut-xanh nut-nho d-inline-flex align-items-center gap-1">
                        <i class="ph ph-plus" aria-hidden="true"></i>
                        <span>Thêm địa chỉ mới</span>
                    </button>
                </div>

                <div id="kt-danh-sach-dia-chi">
                    @forelse($diaChiList as $dc)
                        <div data-dc-id="{{ $dc->id }}" class="tk-address-row">
                            <div>
                                <div class="d-flex align-items-center flex-wrap gap-2">
                                    <strong>{{ $dc->recipient_name }}</strong>
                                    <span class="so-lieu" style="color:var(--ss-chu-phu)">{{ $dc->recipient_phone }}</span>
                                    @if($dc->is_default)
                                        <span class="huy-hieu huy-hieu-xanh-la">Mặc định</span>
                                    @endif
                                </div>
                                <div style="color:var(--ss-chu-phu);font-size:13.5px;margin-top:4px">{{ $dc->diaChiDayDu() }}</div>
                            </div>
                            <button type="button" class="nut nut-vien nut-nho kt-xoa-dia-chi" data-id="{{ $dc->id }}" style="color:var(--tt-loi)">
                                <i class="ph ph-trash" aria-hidden="true"></i>
                                <span>Xóa</span>
                            </button>
                        </div>
                    @empty
                        <p style="color:var(--ss-chu-mo);margin:0">Bạn chưa lưu địa chỉ giao hàng nào.</p>
                    @endforelse
                </div>
            </section>

            {{-- TAB 4: ĐỔI MẬT KHẨU --}}
            <section class="ct-section-card tk-panel" id="tk-panel-bao-mat" data-tk-panel="bao-mat">
                <h2 class="ct-section-title">
                    <i class="ph-duotone ph-lock-key" aria-hidden="true"></i>
                    <span>Đổi mật khẩu</span>
                </h2>
                <form action="{{ url('/tai-khoan/doi-mat-khau') }}" method="POST">
                    @csrf
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold" for="tk-mk-cu">Mật khẩu hiện tại</label>
                            <input id="tk-mk-cu" type="password" name="current_password" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold" for="tk-mk-moi">Mật khẩu mới</label>
                            <input id="tk-mk-moi" type="password" name="new_password" class="form-control" required minlength="6">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold" for="tk-mk-xn">Xác nhận mật khẩu mới</label>
                            <input id="tk-mk-xn" type="password" name="new_password_confirmation" class="form-control" required minlength="6">
                        </div>
                    </div>
                    <button type="submit" class="nut nut-den">Cập nhật mật khẩu</button>
                </form>
            </section>
        </div>
    </div>
</div>

{{-- MODAL THÊM ĐỊA CHỈ KHÔNG RELOAD --}}
<div id="kt-modal-dia-chi" class="modal-nen">
    <div class="modal-hop">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 style="margin:0;font-size:17px;font-weight:700;color:var(--ss-chu-chinh)">Thêm địa chỉ giao hàng</h3>
            <button type="button" id="kt-dong-modal-dc" class="nut nut-vien nut-nho" aria-label="Đóng cửa sổ">
                <i class="ph ph-x" aria-hidden="true"></i>
            </button>
        </div>
        <form id="kt-form-them-dia-chi">
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Họ tên người nhận</label>
                    <input type="text" name="recipient_name" class="form-control" required value="{{ $user->full_name }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Số điện thoại</label>
                    <input type="text" name="recipient_phone" class="form-control" required value="{{ $user->phone }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Tỉnh / Thành phố</label>
                    <input type="text" name="province" class="form-control" required placeholder="TP. Hồ Chí Minh">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Quận / Huyện</label>
                    <input type="text" name="district" class="form-control" required placeholder="Quận 1">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Phường / Xã</label>
                    <input type="text" name="ward" class="form-control" required placeholder="Phường Bến Nghé">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Số nhà, tên đường</label>
                    <input type="text" name="street_address" class="form-control" required placeholder="68 Nguyễn Huệ">
                </div>
            </div>
            <div class="form-check mb-3">
                <input id="dc-mac-dinh" type="checkbox" name="is_default" value="1" class="form-check-input" checked>
                <label for="dc-mac-dinh" class="form-check-label small">Đặt làm địa chỉ giao hàng mặc định</label>
            </div>
            <button type="submit" class="nut nut-xanh w-100">Lưu địa chỉ</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const tabBtns = document.querySelectorAll('[data-tk-tab]');
    const panels = document.querySelectorAll('[data-tk-panel]');

    function kichHoatTab(tabName) {
        const hopLe = Array.from(panels).some(p => p.getAttribute('data-tk-panel') === tabName);
        const mucTieu = hopLe ? tabName : 'ho-so';
        tabBtns.forEach(b => b.classList.toggle('active', b.getAttribute('data-tk-tab') === mucTieu));
        panels.forEach(p => p.classList.toggle('active', p.getAttribute('data-tk-panel') === mucTieu));
    }

    tabBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const ten = btn.getAttribute('data-tk-tab');
            kichHoatTab(ten);
            if (window.history && window.history.replaceState) {
                window.history.replaceState(null, '', '#' + ten);
            }
        });
    });

    const hashBanDau = (window.location.hash || '').replace('#', '').trim();
    if (hashBanDau) {
        kichHoatTab(hashBanDau);
    }

    window.addEventListener('hashchange', () => {
        const h = (window.location.hash || '').replace('#', '').trim();
        if (h) kichHoatTab(h);
    });

    // Modal Sổ địa chỉ
    const modal = document.getElementById('kt-modal-dia-chi');
    const listBox = document.getElementById('kt-danh-sach-dia-chi');
    document.getElementById('kt-mo-modal-dia-chi')?.addEventListener('click', () => modal.classList.add('hien'));
    document.getElementById('kt-dong-modal-dc')?.addEventListener('click', () => modal.classList.remove('hien'));

    async function taiLaiDiaChi() {
        const res = await window.KTApi.get('/api/v1/tai-khoan/dia-chi');
        const ds = res.du_lieu || [];
        const { chongXss } = window.KTTienIch;
        listBox.innerHTML = ds.length === 0
            ? '<p style="color:var(--ss-chu-mo);margin:0">Bạn chưa lưu địa chỉ giao hàng nào.</p>'
            : ds.map(dc => `
                <div data-dc-id="${dc.id}" class="tk-address-row">
                    <div>
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <strong>${chongXss(dc.recipient_name)}</strong>
                            <span class="so-lieu" style="color:var(--ss-chu-phu)">${chongXss(dc.recipient_phone)}</span>
                            ${dc.is_default ? '<span class="huy-hieu huy-hieu-xanh-la">Mặc định</span>' : ''}
                        </div>
                        <div style="color:var(--ss-chu-phu);font-size:13.5px;margin-top:4px">${chongXss(dc.full_address)}</div>
                    </div>
                    <button type="button" class="nut nut-vien nut-nho kt-xoa-dia-chi" data-id="${dc.id}" style="color:var(--tt-loi)">
                        <i class="ph ph-trash" aria-hidden="true"></i>
                        <span>Xóa</span>
                    </button>
                </div>
            `).join('');
    }

    document.getElementById('kt-form-them-dia-chi')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        try {
            const res = await window.KTApi.post('/api/v1/tai-khoan/dia-chi', {
                recipient_name: String(fd.get('recipient_name') || ''),
                recipient_phone: String(fd.get('recipient_phone') || ''),
                province: String(fd.get('province') || ''),
                district: String(fd.get('district') || ''),
                ward: String(fd.get('ward') || ''),
                street_address: String(fd.get('street_address') || ''),
                is_default: fd.get('is_default') === '1',
            });
            window.KTTienIch.hienToast(res.thong_bao, 'thanh-cong');
            modal.classList.remove('hien');
            e.target.reset();
            taiLaiDiaChi();
        } catch (_) {}
    });

    listBox?.addEventListener('click', async (e) => {
        const btn = e.target.closest('.kt-xoa-dia-chi');
        if (!btn) return;
        try {
            const res = await window.KTApi.delete(`/api/v1/tai-khoan/dia-chi/${btn.getAttribute('data-id')}`);
            window.KTTienIch.hienToast(res.thong_bao, 'canh-bao');
            taiLaiDiaChi();
        } catch (_) {}
    });

    // Đổi Gmail xác thực OTP thật không reload trang
    const inpEmailMoi = document.getElementById('tk-new-email');
    const btnGuiOtpEmail = document.getElementById('kt-btn-gui-otp-doi-email');
    const buoc2Email = document.getElementById('tk-doi-email-buoc-2');
    const inpOtpEmail = document.getElementById('tk-doi-email-otp');
    const btnXacNhanEmail = document.getElementById('kt-btn-xac-nhan-doi-email');
    const devOtpBox = document.getElementById('tk-doi-email-dev-otp');
    let demNguocEmailTimer = null;

    btnGuiOtpEmail?.addEventListener('click', async () => {
        const newEmail = (inpEmailMoi?.value || '').trim();
        if (!newEmail) {
            window.KTTienIch.hienToast('Vui lòng nhập địa chỉ Gmail mới.', 'canh-bao');
            inpEmailMoi?.focus();
            return;
        }
        btnGuiOtpEmail.disabled = true;
        const textGoc = btnGuiOtpEmail.innerHTML;
        btnGuiOtpEmail.innerHTML = '<span class="kt-spin" aria-hidden="true"></span><span>Đang gửi OTP...</span>';
        try {
            const res = await window.KTApi.post('/api/v1/tai-khoan/doi-email/gui-otp', { new_email: newEmail });
            window.KTTienIch.hienToast(res.thong_bao, 'thanh-cong');
            if (buoc2Email) buoc2Email.hidden = false;
            if (devOtpBox && res.du_lieu?.ma_otp_test) {
                devOtpBox.style.display = 'block';
                devOtpBox.innerHTML = `<i class="ph-duotone ph-key" aria-hidden="true"></i> <strong>Mã OTP kiểm thử:</strong> <span class="so-lieu" style="font-size:18px;font-weight:800;letter-spacing:3px;color:var(--color-accent-warm)">${res.du_lieu.ma_otp_test}</span>`;
            } else if (devOtpBox) {
                devOtpBox.style.display = 'none';
            }
            inpOtpEmail?.focus();

            let conLai = Number(res.du_lieu?.cho_gui_lai_giay || 60);
            clearInterval(demNguocEmailTimer);
            demNguocEmailTimer = setInterval(() => {
                conLai--;
                if (conLai <= 0) {
                    clearInterval(demNguocEmailTimer);
                    btnGuiOtpEmail.disabled = false;
                    btnGuiOtpEmail.innerHTML = textGoc;
                } else {
                    btnGuiOtpEmail.textContent = `Gửi lại sau ${conLai}s`;
                }
            }, 1000);
        } catch (_) {
            btnGuiOtpEmail.disabled = false;
            btnGuiOtpEmail.innerHTML = textGoc;
        }
    });

    btnXacNhanEmail?.addEventListener('click', async () => {
        const newEmail = (inpEmailMoi?.value || '').trim();
        const otpCode = (inpOtpEmail?.value || '').trim();
        if (otpCode.length !== 6) {
            window.KTTienIch.hienToast('Vui lòng nhập đủ 6 chữ số OTP.', 'canh-bao');
            inpOtpEmail?.focus();
            return;
        }
        btnXacNhanEmail.disabled = true;
        try {
            const res = await window.KTApi.post('/api/v1/tai-khoan/doi-email/xac-nhan', {
                new_email: newEmail,
                otp_code: otpCode,
            });
            const emailCapNhat = res.du_lieu?.email || newEmail;
            const elCur = document.getElementById('tk-current-email-text');
            const elSide = document.querySelector('.tk-user-email');
            if (elCur) elCur.textContent = emailCapNhat;
            if (elSide) elSide.textContent = emailCapNhat;
            if (inpEmailMoi) inpEmailMoi.value = '';
            if (inpOtpEmail) inpOtpEmail.value = '';
            if (buoc2Email) buoc2Email.hidden = true;
            window.KTTienIch.hienToast(res.thong_bao, 'thanh-cong');
        } catch (_) {} finally {
            btnXacNhanEmail.disabled = false;
        }
    });
});
</script>
@endpush
