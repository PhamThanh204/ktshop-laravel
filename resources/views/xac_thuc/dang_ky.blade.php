@extends('bo_cuc.khach_hang')

@section('tieu_de', 'Đăng ký tài khoản xác thực OTP Gmail | KT Shop')

@push('styles')
<style>
  .kt-auth-shell {
    max-width: 472px;
    margin: 28px auto 44px;
  }
  .kt-auth-card {
    background: var(--kt-surface);
    border: 1px solid var(--kt-border);
    border-radius: 16px;
    padding: 32px 28px;
    box-shadow: var(--kt-shadow-sm);
  }
  .kt-auth-head {
    text-align: center;
    margin-bottom: 22px;
  }
  .kt-auth-badge {
    width: 48px;
    height: 48px;
    margin: 0 auto 14px;
    border-radius: 12px;
    background: var(--kt-cobalt-soft);
    color: var(--kt-cobalt);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    border: 1px solid var(--kt-border);
  }
  .kt-auth-title {
    margin: 0 0 6px;
    font-size: 22px;
    font-weight: 800;
    letter-spacing: -0.02em;
    color: var(--kt-ink);
  }
  .kt-auth-sub {
    margin: 0;
    font-size: 13.5px;
    color: var(--kt-ink-secondary);
  }
  .kt-auth-email-row {
    display: flex;
    gap: 8px;
  }
  .kt-auth-email-row input {
    flex: 1;
    min-width: 0;
  }
  .kt-auth-otp-btn {
    height: 40px;
    padding: 0 14px;
    border-radius: 10px;
    border: 0;
    background: var(--kt-crimson-solid);
    color: #FFFFFF;
    font-size: 13px;
    font-weight: 700;
    white-space: nowrap;
    cursor: pointer;
    transition: background-color 180ms var(--kt-ease);
  }
  .kt-auth-otp-btn:hover { background: var(--kt-crimson-hover); }
  .kt-auth-otp-btn:disabled { opacity: 0.65; cursor: not-allowed; }
  .kt-auth-otp-step {
    margin-top: 16px;
    padding: 16px;
    border-radius: 12px;
    background: var(--kt-surface-recessed);
    border: 1px solid var(--kt-border);
  }
  .kt-auth-otp-label {
    display: block;
    text-align: center;
    font-weight: 700;
    font-size: 13px;
    color: var(--kt-ink);
    margin-bottom: 10px;
  }
  .kt-auth-otp-grid {
    display: grid;
    grid-template-columns: repeat(6, 1fr);
    gap: 8px;
    margin-bottom: 14px;
  }
  .kt-auth-otp-grid input {
    width: 100%;
    height: 46px;
    text-align: center;
    font-family: 'JetBrains Mono', monospace;
    font-size: 20px;
    font-weight: 700;
    border-radius: 10px;
    border: 1px solid var(--kt-border-strong);
    background: var(--kt-surface);
    color: var(--kt-ink);
    outline: none;
    transition: border-color 180ms var(--kt-ease), box-shadow 180ms var(--kt-ease);
  }
  .kt-auth-otp-grid input:focus {
    border-color: var(--kt-cobalt);
    box-shadow: 0 0 0 3px var(--bs-focus-ring-color);
  }
  .kt-auth-submit {
    width: 100%;
    height: 44px;
    border: 0;
    border-radius: 10px;
    background: var(--kt-crimson-solid);
    color: #FFFFFF;
    font-size: 14px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    cursor: pointer;
    transition: background-color 180ms var(--kt-ease), transform 180ms var(--kt-ease);
  }
  .kt-auth-submit:hover { background: var(--kt-crimson-hover); }
  .kt-auth-divider {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 20px 0;
    color: var(--kt-ink-muted);
    font-size: 12.5px;
    font-weight: 500;
  }
  .kt-auth-divider::before,
  .kt-auth-divider::after {
    content: "";
    flex: 1;
    height: 1px;
    background: var(--kt-border);
  }
  .kt-google-btn {
    width: 100%;
    height: 44px;
    border-radius: 10px;
    border: 1px solid var(--kt-border-strong);
    background: var(--kt-surface);
    color: var(--kt-ink);
    font-size: 14px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    text-decoration: none;
    transition: background-color 180ms var(--kt-ease), border-color 180ms var(--kt-ease), transform 180ms var(--kt-ease);
  }
  .kt-google-btn:hover {
    background: var(--kt-surface-recessed);
    border-color: var(--kt-cobalt);
    color: var(--kt-ink);
  }
  .kt-auth-link {
    color: var(--kt-cobalt);
    font-weight: 600;
    text-decoration: none;
  }
  .kt-auth-link:hover { text-decoration: underline; }
  .kt-auth-foot {
    text-align: center;
    margin-top: 20px;
    font-size: 13.5px;
    color: var(--kt-ink-secondary);
  }
  @media (max-width: 575px) {
    .kt-auth-shell { margin: 16px auto 28px; }
    .kt-auth-card { padding: 24px 18px; }
    .kt-auth-otp-grid { gap: 6px; }
    .kt-auth-otp-grid input { height: 42px; font-size: 18px; }
  }
</style>
@endpush

@section('noi_dung')
<div class="khung-chinh">
    <div class="kt-auth-shell">
        <div class="kt-auth-card">
            <div class="kt-auth-head">
                <div class="kt-auth-badge" aria-hidden="true">
                    <i class="ph-duotone ph-user-plus"></i>
                </div>
                <h1 class="kt-auth-title">Đăng ký thành viên KT Shop</h1>
                <p class="kt-auth-sub">Xác thực email bằng OTP 6 số để lưu đơn hàng và chứng nhận bảo hành IMEI</p>
            </div>

            <div class="nhom-truong">
                <label for="dk-name">Họ và tên *</label>
                <input type="text" id="dk-name" class="form-control" required placeholder="Nguyễn Văn An" autocomplete="name">
            </div>

            <div class="nhom-truong">
                <label for="dk-phone">Số điện thoại</label>
                <input type="text" id="dk-phone" class="form-control" placeholder="0901234567" autocomplete="tel">
            </div>

            <div class="nhom-truong">
                <label for="dk-email">Địa chỉ Gmail *</label>
                <div class="kt-auth-email-row">
                    <input type="email" id="dk-email" class="form-control" required placeholder="tenban@gmail.com" autocomplete="email">
                    <button type="button" id="dk-btn-gui-otp" class="kt-auth-otp-btn">Gửi OTP</button>
                </div>
            </div>

            <div class="nhom-truong">
                <label for="dk-pass">Mật khẩu *</label>
                <input type="password" id="dk-pass" class="form-control" required minlength="6" placeholder="Tối thiểu 6 ký tự" autocomplete="new-password">
            </div>

            <div id="dk-dev-box" class="hop-dev-gia-lap" style="display:none"></div>

            <div id="dk-buoc-otp" class="kt-auth-otp-step" style="display:none">
                <label class="kt-auth-otp-label">Nhập mã OTP 6 chữ số đã gửi về Gmail của bạn</label>
                <div class="kt-auth-otp-grid">
                    @for($i = 0; $i < 6; $i++)
                        <input type="text" inputmode="numeric" maxlength="1" class="dk-otp-digit" aria-label="Chữ số OTP thứ {{ $i + 1 }}">
                    @endfor
                </div>
                <button type="button" id="dk-btn-xac-nhan" class="kt-auth-submit">
                    <i class="ph ph-check-circle" aria-hidden="true"></i>
                    <span>Hoàn tất đăng ký</span>
                </button>
            </div>

            <div class="kt-auth-divider" aria-hidden="true">
                <span>hoặc</span>
            </div>

            <a href="{{ url('/dang-nhap/google') }}" class="kt-google-btn" id="kt-btn-google-register">
                <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#4285F4" d="M23.745 12.27c0-.79-.07-1.54-.19-2.27h-11.3v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z"/>
                    <path fill="#34A853" d="M12.255 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96h-3.98v3.09C3.515 21.3 7.565 24 12.255 24z"/>
                    <path fill="#FBBC05" d="M5.525 14.29c-.25-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V6.62h-3.98a11.86 11.86 0 0 0 0 10.76l3.98-3.09z"/>
                    <path fill="#EA4335" d="M12.255 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C18.205 1.19 15.495 0 12.255 0c-4.69 0-8.74 2.7-10.71 6.62l3.98 3.09c.95-2.85 3.6-4.96 6.73-4.96z"/>
                </svg>
                <span>Tiếp tục với Google</span>
            </a>

            <div class="kt-auth-foot">
                Đã có tài khoản?
                <a href="{{ url('/dang-nhap') }}" class="kt-auth-link">Đăng nhập ngay</a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const digits = Array.from(document.querySelectorAll('.dk-otp-digit'));
    digits.forEach((inp, idx) => {
        inp.addEventListener('input', () => {
            inp.value = inp.value.replace(/\D/g, '').slice(0, 1);
            if (inp.value && idx < 5) digits[idx + 1].focus();
        });
        inp.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && !inp.value && idx > 0) digits[idx - 1].focus();
        });
        inp.addEventListener('paste', (e) => {
            const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
            if (pasted.length > 1) {
                e.preventDefault();
                pasted.split('').forEach((ch, i) => { if (digits[i]) digits[i].value = ch; });
                digits[Math.min(pasted.length, 6) - 1]?.focus();
            }
        });
    });

    const btnGui = document.getElementById('dk-btn-gui-otp');
    btnGui?.addEventListener('click', async () => {
        const email = document.getElementById('dk-email').value.trim();
        if (!email) return window.KTTienIch.hienToast('Vui lòng nhập địa chỉ Gmail.', 'canh-bao');
        btnGui.disabled = true;
        try {
            const res = await window.KTApi.post('/api/v1/xac-thuc/gui-otp', { email, purpose: 'register' });
            window.KTTienIch.hienToast(res.thong_bao, 'thanh-cong');
            document.getElementById('dk-buoc-otp').style.display = 'block';
            if (res.du_lieu?.ma_otp_test) {
                const box = document.getElementById('dk-dev-box');
                box.style.display = 'block';
                box.innerHTML = `<i class="ph-duotone ph-key" aria-hidden="true"></i> <strong>Mã OTP đăng ký (kiểm thử):</strong> <span class="so-lieu" style="font-size:20px;font-weight:800;letter-spacing:3px;color:var(--kt-crimson)">${res.du_lieu.ma_otp_test}</span>`;
            }
            let s = 60;
            const iv = setInterval(() => {
                s--;
                btnGui.textContent = s > 0 ? `Gửi lại (${s}s)` : 'Gửi lại';
                if (s <= 0) { clearInterval(iv); btnGui.disabled = false; }
            }, 1000);
            digits[0]?.focus();
        } catch (_) {
            btnGui.disabled = false;
        }
    });

    document.getElementById('dk-btn-xac-nhan')?.addEventListener('click', async () => {
        try {
            const res = await window.KTApi.post('/api/v1/xac-thuc/xac-nhan-otp', {
                email: document.getElementById('dk-email').value.trim(),
                purpose: 'register',
                otp_code: digits.map(d => d.value).join(''),
                full_name: document.getElementById('dk-name').value.trim(),
                phone: document.getElementById('dk-phone').value.trim(),
                password: document.getElementById('dk-pass').value,
            });
            window.KTTienIch.hienToast(res.thong_bao, 'thanh-cong');
            setTimeout(() => { window.location.href = res.du_lieu.redirect_url; }, 600);
        } catch (_) {}
    });
});
</script>
@endpush
