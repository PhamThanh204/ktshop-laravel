@extends('bo_cuc.khach_hang')

@section('tieu_de', 'Đăng nhập tài khoản | KT Shop')

@push('styles')
<style>
  .kt-auth-shell {
    max-width: 452px;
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
    margin-bottom: 24px;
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
  .kt-auth-alert {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    padding: 10px 12px;
    border-radius: 10px;
    margin-bottom: 16px;
    font-size: 13px;
    background: var(--kt-accent-soft);
    border: 1px solid var(--kt-accent-border);
    color: var(--kt-crimson);
  }
  .kt-auth-pass-wrap {
    position: relative;
  }
  .kt-auth-pass-wrap input {
    padding-right: 42px;
  }
  .kt-auth-pass-toggle {
    position: absolute;
    top: 50%;
    right: 8px;
    transform: translateY(-50%);
    width: 30px;
    height: 30px;
    border: 0;
    border-radius: 8px;
    background: transparent;
    color: var(--kt-ink-secondary);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: color 180ms var(--kt-ease), background-color 180ms var(--kt-ease);
  }
  .kt-auth-pass-toggle:hover {
    color: var(--kt-ink);
    background: var(--kt-surface-recessed);
  }
  .kt-auth-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin: 2px 0 18px;
    font-size: 13px;
    color: var(--kt-ink-secondary);
  }
  .kt-auth-link {
    color: var(--kt-cobalt);
    font-weight: 600;
    text-decoration: none;
  }
  .kt-auth-link:hover {
    text-decoration: underline;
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
  .kt-auth-submit:hover {
    background: var(--kt-crimson-hover);
  }
  .kt-auth-submit:active {
    transform: scale(0.99);
  }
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
  .kt-google-btn:active {
    transform: scale(0.99);
  }
  .kt-auth-foot {
    text-align: center;
    margin-top: 20px;
    font-size: 13.5px;
    color: var(--kt-ink-secondary);
  }
  @media (max-width: 575px) {
    .kt-auth-shell { margin: 16px auto 28px; }
    .kt-auth-card { padding: 24px 18px; }
  }
</style>
@endpush

@section('noi_dung')
<div class="khung-chinh">
    <div class="kt-auth-shell">
        <div class="kt-auth-card">
            <div class="kt-auth-head">
                <div class="kt-auth-badge" aria-hidden="true">
                    <i class="ph-duotone ph-sign-in"></i>
                </div>
                <h1 class="kt-auth-title">Đăng nhập KT Shop</h1>
                <p class="kt-auth-sub">Đăng nhập bằng email, số điện thoại hoặc tài khoản Google của bạn</p>
            </div>

            <form id="form-dang-nhap-mk" action="{{ url('/dang-nhap') }}" method="POST" novalidate>
                @csrf
                @if($errors->any())
                    <div class="kt-auth-alert" role="alert">
                        <i class="ph-duotone ph-warning-circle" style="font-size:18px;flex-shrink:0;margin-top:1px" aria-hidden="true"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <div class="nhom-truong">
                    <label for="dn-email">Email hoặc số điện thoại</label>
                    <input
                        id="dn-email"
                        type="text"
                        name="email"
                        class="form-control"
                        value="{{ old('email') }}"
                        required
                        autocomplete="username"
                        placeholder="nhapemail@gmail.com hoặc 0901234567"
                    >
                </div>

                <div class="nhom-truong">
                    <label for="dn-password">Mật khẩu</label>
                    <div class="kt-auth-pass-wrap">
                        <input
                            id="dn-password"
                            type="password"
                            name="password"
                            class="form-control"
                            required
                            autocomplete="current-password"
                            placeholder="Nhập mật khẩu tài khoản"
                        >
                        <button type="button" class="kt-auth-pass-toggle" id="dn-toggle-pass" aria-label="Hiện hoặc ẩn mật khẩu">
                            <i class="ph ph-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <div class="kt-auth-meta">
                    <label class="d-inline-flex align-items-center gap-2 mb-0" style="cursor:pointer">
                        <input type="checkbox" name="remember" value="1" class="form-check-input mt-0" checked>
                        <span>Ghi nhớ đăng nhập</span>
                    </label>
                    <a href="{{ url('/quen-mat-khau') }}" class="kt-auth-link">Quên mật khẩu?</a>
                </div>

                <button type="submit" class="kt-auth-submit">
                    <span>Đăng nhập</span>
                    <i class="ph ph-arrow-right" aria-hidden="true"></i>
                </button>
            </form>

            <div class="kt-auth-divider" aria-hidden="true">
                <span>hoặc</span>
            </div>

            <a href="{{ url('/dang-nhap/google') }}" class="kt-google-btn" id="kt-btn-google-login">
                <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#4285F4" d="M23.745 12.27c0-.79-.07-1.54-.19-2.27h-11.3v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z"/>
                    <path fill="#34A853" d="M12.255 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96h-3.98v3.09C3.515 21.3 7.565 24 12.255 24z"/>
                    <path fill="#FBBC05" d="M5.525 14.29c-.25-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V6.62h-3.98a11.86 11.86 0 0 0 0 10.76l3.98-3.09z"/>
                    <path fill="#EA4335" d="M12.255 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C18.205 1.19 15.495 0 12.255 0c-4.69 0-8.74 2.7-10.71 6.62l3.98 3.09c.95-2.85 3.6-4.96 6.73-4.96z"/>
                </svg>
                <span>Tiếp tục với Google</span>
            </a>

            @if($cheDoGiaLap)
                <div class="hop-dev-gia-lap mt-3">
                    <strong>Tài khoản mẫu kiểm thử:</strong><br>
                    Admin: <code>admin@ktshop.local</code> / <code>Admin@123</code><br>
                    Khách hàng: <code>customer@ktshop.local</code> / <code>Customer@123</code>
                </div>
            @endif

            <div class="kt-auth-foot">
                Chưa có tài khoản KT Shop?
                <a href="{{ url('/dang-ky') }}" class="kt-auth-link">Đăng ký ngay</a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const passInp = document.getElementById('dn-password');
    const toggleBtn = document.getElementById('dn-toggle-pass');
    toggleBtn?.addEventListener('click', () => {
        if (!passInp) return;
        const dangAn = passInp.type === 'password';
        passInp.type = dangAn ? 'text' : 'password';
        const icon = toggleBtn.querySelector('i');
        if (icon) icon.className = dangAn ? 'ph ph-eye-slash' : 'ph ph-eye';
    });
});
</script>
@endpush
