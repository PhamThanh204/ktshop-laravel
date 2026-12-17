@extends('bo_cuc.khach_hang')

@section('tieu_de', 'Quên mật khẩu - Khôi phục qua OTP Gmail | KT Shop')

@section('noi_dung')
<div class="khung-chinh" style="margin-top:26px">
    <div class="khoi-noi-dung" style="max-width:460px;margin:0 auto">
        <h1 style="margin:0 0 6px;font-size:22px;font-weight:800;display:flex;align-items:center;justify-content:center;gap:8px"><i class="ph-duotone ph-key" style="color:var(--sa-tuong-tac)" aria-hidden="true"></i><span>Khôi phục mật khẩu</span></h1>
        <p class="kt-text-muted" style="margin:0 0 18px;text-align:center;font-size:13px">Nhập email tài khoản để nhận mã OTP 6 số đặt lại mật khẩu mới</p>

        <div class="nhom-truong">
            <label>Email tài khoản</label>
            <div style="display:flex;gap:8px">
                <input type="email" id="qmk-email" class="o-nhap" required placeholder="customer@ktshop.local">
                <button type="button" id="qmk-gui" class="nut nut-xanh nut-nho">Gửi OTP</button>
            </div>
        </div>

        <div id="qmk-dev-box" class="hop-dev-gia-lap" style="display:none"></div>

        <div id="qmk-buoc-2" style="display:none">
            <div class="nhom-truong">
                <label>Mã OTP 6 chữ số</label>
                <input type="text" id="qmk-otp" class="o-nhap" maxlength="6" placeholder="Nhập 6 chữ số">
            </div>
            <div class="nhom-truong">
                <label>Mật khẩu mới *</label>
                <input type="password" id="qmk-pass" class="o-nhap" minlength="6" placeholder="Tối thiểu 6 ký tự">
            </div>
            <button type="button" id="qmk-xac-nhan" class="nut nut-do" style="width:100%;padding:13px">Đặt lại mật khẩu</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('qmk-gui')?.addEventListener('click', async function () {
    const email = document.getElementById('qmk-email').value.trim();
    if (!email) return window.KTTienIch.hienToast('Vui lòng nhập email.', 'canh-bao');
    try {
        const res = await window.KTApi.post('/api/v1/xac-thuc/gui-otp', { email, purpose: 'reset_password' });
        window.KTTienIch.hienToast(res.thong_bao, 'thanh-cong');
        document.getElementById('qmk-buoc-2').style.display = 'block';
        if (res.du_lieu?.ma_otp_test) {
            const box = document.getElementById('qmk-dev-box');
            box.style.display = 'block';
            box.innerHTML = `<i class="ph-duotone ph-key" aria-hidden="true"></i> <strong>Mã OTP khôi phục:</strong> <span class="so-lieu" style="font-size:20px;font-weight:800;color:var(--sa-chinh)">${res.du_lieu.ma_otp_test}</span>`;
        }
    } catch (_) {}
});

document.getElementById('qmk-xac-nhan')?.addEventListener('click', async function () {
    try {
        const res = await window.KTApi.post('/api/v1/xac-thuc/xac-nhan-otp', {
            email: document.getElementById('qmk-email').value.trim(),
            purpose: 'reset_password',
            otp_code: document.getElementById('qmk-otp').value.trim(),
            password: document.getElementById('qmk-pass').value,
        });
        window.KTTienIch.hienToast(res.thong_bao, 'thanh-cong');
        setTimeout(() => { window.location.href = res.du_lieu.redirect_url; }, 700);
    } catch (_) {}
});
</script>
@endpush
