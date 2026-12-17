@extends('bo_cuc.khach_hang')

@section('tieu_de', 'Thanh toán đơn hàng | KT Shop')

@php
    $macDinhDc = $diaChiList->firstWhere('is_default', true) ?? $diaChiList->first();
    $emailHienTai = (string) (auth()->user()?->email ?? '');
    $phanEmail = explode('@', $emailHienTai);
    $emailCheMacDinh = count($phanEmail) === 2
        ? mb_substr($phanEmail[0], 0, 2).'***@'.$phanEmail[1]
        : $emailHienTai;
@endphp

@push('styles')
<style>
  .kt-checkout-head {
    margin: 0 0 18px;
    font-size: 24px;
    font-weight: 800;
    letter-spacing: -0.02em;
    color: var(--kt-ink);
    display: flex;
    align-items: center;
    gap: 10px;
  }
  .kt-checkout-sec-title {
    margin: 0 0 14px;
    font-size: 16.5px;
    font-weight: 800;
    color: var(--kt-ink);
  }
  .kt-addr-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 10px;
  }
  .kt-addr-card {
    border: 1.5px solid var(--kt-border-strong);
    border-radius: 12px;
    padding: 12px;
    cursor: pointer;
    font-size: 12.5px;
    background: var(--kt-surface-recessed);
    color: var(--kt-ink);
    transition: border-color 180ms var(--kt-ease), background-color 180ms var(--kt-ease);
  }
  .kt-addr-card.is-selected {
    border-color: var(--kt-cobalt);
    background: var(--kt-cobalt-soft);
  }
  .kt-addr-card-sub {
    color: var(--kt-ink-secondary);
    margin-top: 4px;
    line-height: 1.45;
  }
  .kt-pay-option {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 14px 16px;
    border: 1.5px solid var(--kt-border-strong);
    border-radius: 12px;
    background: var(--kt-surface);
    cursor: pointer;
    transition: border-color 180ms var(--kt-ease), background-color 180ms var(--kt-ease);
  }
  .kt-pay-option:has(input:checked) {
    border-color: var(--kt-cobalt);
    background: var(--kt-cobalt-soft);
  }
  .kt-pay-option input[type="radio"] {
    margin-top: 3px;
    accent-color: var(--kt-cobalt);
  }
  .kt-pay-option-title {
    display: flex;
    align-items: center;
    gap: 6px;
    color: var(--kt-ink);
    font-weight: 700;
    font-size: 14px;
  }
  .kt-pay-option-desc {
    display: block;
    font-size: 12.5px;
    color: var(--kt-ink-secondary);
    margin-top: 3px;
  }
  .kt-summary-row {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    padding: 10px 0;
    border-bottom: 1px solid var(--kt-border);
    font-size: 13.5px;
    color: var(--kt-ink);
  }
  .kt-summary-meta {
    color: var(--kt-ink-secondary);
    font-size: 12px;
    margin-top: 2px;
  }
  .kt-summary-line {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
    font-size: 14px;
    color: var(--kt-ink-secondary);
  }
  .kt-summary-line strong {
    color: var(--kt-ink);
  }
  .kt-summary-total {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    padding-top: 12px;
    border-top: 1px solid var(--kt-border-strong);
    margin: 10px 0 16px;
    color: var(--kt-ink);
  }
  .kt-summary-total-val {
    font-family: 'JetBrains Mono', monospace;
    font-size: 22px;
    font-weight: 800;
    color: var(--kt-crimson);
    font-variant-numeric: tabular-nums;
  }
  .kt-checkout-otp-note {
    margin-top: 10px;
    font-size: 12.5px;
    color: var(--kt-ink-secondary);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
  }
  /* Modal Xác thực OTP 6 ô */
  .kt-otp-modal-dialog .modal-content {
    background: var(--kt-surface);
    color: var(--kt-ink);
    border: 1px solid var(--kt-border-strong);
    border-radius: 16px;
    box-shadow: var(--kt-shadow-popover);
  }
  .kt-otp-modal-dialog .modal-header {
    border-bottom: 1px solid var(--kt-border);
    padding: 18px 22px 14px;
  }
  .kt-otp-modal-dialog .modal-body {
    padding: 20px 22px 22px;
  }
  .kt-otp-modal-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    background: var(--kt-cobalt-soft);
    color: var(--kt-cobalt);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    flex-shrink: 0;
  }
  .kt-otp-box-grid {
    display: grid;
    grid-template-columns: repeat(6, 1fr);
    gap: 8px;
    margin: 18px 0 14px;
  }
  .kt-otp-box {
    width: 100%;
    height: 50px;
    text-align: center;
    font-family: 'JetBrains Mono', monospace;
    font-size: 22px;
    font-weight: 800;
    border-radius: 10px;
    border: 1.5px solid var(--kt-border-strong);
    background: var(--kt-surface-recessed);
    color: var(--kt-ink);
    outline: none;
    transition: border-color 180ms var(--kt-ease), box-shadow 180ms var(--kt-ease), background-color 180ms var(--kt-ease);
  }
  .kt-otp-box:focus {
    border-color: var(--kt-cobalt);
    background: var(--kt-surface);
    box-shadow: 0 0 0 3px var(--bs-focus-ring-color);
  }
  .kt-otp-box.is-invalid {
    border-color: var(--kt-crimson);
  }
  .kt-otp-modal-error {
    display: none;
    padding: 10px 12px;
    border-radius: 10px;
    margin-bottom: 14px;
    font-size: 13px;
    background: rgba(229, 57, 53, 0.10);
    border: 1px solid rgba(229, 57, 53, 0.30);
    color: var(--kt-crimson);
  }
  .kt-otp-modal-error.hien { display: flex; align-items: flex-start; gap: 8px; }
  .kt-otp-resend-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    font-size: 13px;
    color: var(--kt-ink-secondary);
    margin-bottom: 16px;
  }
  .kt-otp-resend-btn {
    border: 0;
    background: transparent;
    color: var(--kt-cobalt);
    font-weight: 700;
    padding: 0;
    cursor: pointer;
  }
  .kt-otp-resend-btn:disabled {
    color: var(--kt-ink-muted);
    cursor: not-allowed;
  }
  @media (max-width: 575px) {
    .kt-checkout-form-row { grid-template-columns: 1fr !important; }
    .kt-otp-box-grid { gap: 6px; }
    .kt-otp-box { height: 44px; font-size: 19px; }
  }
</style>
@endpush

@section('noi_dung')
<div class="khung-chinh" style="margin-top:18px;margin-bottom:32px">
    <h1 class="kt-checkout-head">
        <i class="ph-duotone ph-credit-card" style="color:var(--kt-cobalt)" aria-hidden="true"></i>
        <span>Xác nhận đặt hàng &amp; Thanh toán</span>
    </h1>

    <form id="kt-form-dat-hang" data-subtotal="{{ $gioHang['tam_tinh'] }}" data-ship-fee="{{ $gioHang['phi_van_chuyen'] }}" data-email-che="{{ $emailCheMacDinh }}">
        <div style="display:grid;grid-template-columns:1.4fr 1fr;gap:18px;align-items:start" class="chi-tiet-hai-cot">
            {{-- THÔNG TIN GIAO HÀNG & PHƯƠNG THỨC THANH TOÁN --}}
            <div class="khoi-noi-dung">
                <h2 class="kt-checkout-sec-title">1. Thông tin người nhận hàng</h2>

                @if($diaChiList->isNotEmpty())
                    <div class="mb-3">
                        <div style="font-size:12.5px;color:var(--kt-ink-secondary);margin-bottom:8px">Chọn nhanh từ sổ địa chỉ đã lưu:</div>
                        <div class="kt-addr-grid">
                            @foreach($diaChiList as $dc)
                                <div
                                    data-chon-dia-chi
                                    data-name="{{ $dc->recipient_name }}"
                                    data-phone="{{ $dc->recipient_phone }}"
                                    data-address="{{ $dc->diaChiDayDu() }}"
                                    class="kt-addr-card {{ $dc->is_default ? 'is-selected' : '' }}"
                                >
                                    <strong>{{ $dc->recipient_name }}</strong> — <span class="so-lieu">{{ $dc->recipient_phone }}</span>
                                    <div class="kt-addr-card-sub">{{ $dc->diaChiDayDu() }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="kt-checkout-form-row" style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                    <div class="nhom-truong">
                        <label for="co-recipient-name">Họ tên người nhận *</label>
                        <input id="co-recipient-name" type="text" name="recipient_name" class="form-control" required value="{{ $macDinhDc?->recipient_name ?? auth()->user()->full_name }}">
                    </div>
                    <div class="nhom-truong">
                        <label for="co-recipient-phone">Số điện thoại nhận hàng *</label>
                        <input id="co-recipient-phone" type="text" name="recipient_phone" class="form-control" required value="{{ $macDinhDc?->recipient_phone ?? auth()->user()->phone }}">
                    </div>
                </div>

                <div class="nhom-truong">
                    <label for="co-shipping-address">Địa chỉ giao hàng chi tiết *</label>
                    <input id="co-shipping-address" type="text" name="shipping_address" class="form-control" required value="{{ $macDinhDc?->diaChiDayDu() ?? '' }}" placeholder="Số nhà, tên đường, Phường/Xã, Quận/Huyện, Tỉnh/Thành phố">
                </div>

                <div class="nhom-truong mb-0">
                    <label for="co-note">Ghi chú đơn hàng (tùy chọn)</label>
                    <textarea id="co-note" name="note" rows="2" class="form-control" placeholder="VD: Giao giờ hành chính, xuất hóa đơn công ty..."></textarea>
                </div>

                <hr style="border:0;border-top:1px solid var(--kt-border);margin:20px 0">

                <h2 class="kt-checkout-sec-title">2. Phương thức thanh toán</h2>
                <div class="d-flex flex-column gap-2">
                    <label class="kt-pay-option">
                        <input type="radio" name="payment_method" value="payos" checked>
                        <div>
                            <span class="kt-pay-option-title">
                                <i class="ph-duotone ph-qr-code" style="color:var(--kt-cobalt)" aria-hidden="true"></i>
                                <span>Chuyển khoản VietQR PayOS (Tự động xác nhận trong 3 giây)</span>
                            </span>
                            <span class="kt-pay-option-desc">Quét mã VietQR trên mọi ứng dụng ngân hàng, bảo mật HMAC-SHA256 và ưu tiên giữ máy IMEI.</span>
                        </div>
                    </label>

                    <label class="kt-pay-option">
                        <input type="radio" name="payment_method" value="cod">
                        <div>
                            <span class="kt-pay-option-title">
                                <i class="ph-duotone ph-truck" style="color:var(--kt-ink-secondary)" aria-hidden="true"></i>
                                <span>Thanh toán tiền mặt khi nhận hàng (COD)</span>
                            </span>
                            <span class="kt-pay-option-desc">Kiểm tra nguyên seal và số IMEI bên ngoài hộp trước khi thanh toán.</span>
                        </div>
                    </label>
                </div>
            </div>

            {{-- TÓM TẮT SẢN PHẨM & MÃ KHUYẾN MÃI --}}
            <aside class="khoi-noi-dung">
                <h2 class="kt-checkout-sec-title">Đơn hàng ({{ $gioHang['tong_so_luong'] }} sản phẩm)</h2>
                @foreach($gioHang['items'] as $item)
                    <div class="kt-summary-row">
                        <div>
                            <strong>{{ $item->variant?->product?->name }}</strong>
                            <div class="kt-summary-meta">{{ $item->variant?->variant_name }} × {{ $item->quantity }}</div>
                        </div>
                        <strong class="so-lieu">{{ \App\Helpers\DinhDangHelper::tienVnd(((float) ($item->variant?->sale_price ?? 0)) * $item->quantity) }}</strong>
                    </div>
                @endforeach

                {{-- Áp mã giảm giá --}}
                <div class="my-3">
                    <label for="kt-coupon-code" class="d-flex align-items-center gap-2 mb-2" style="font-weight:700;font-size:13.5px;color:var(--kt-ink)">
                        <i class="ph-duotone ph-ticket" style="color:var(--kt-crimson)" aria-hidden="true"></i>
                        <span>Mã khuyến mãi</span>
                    </label>
                    <div class="d-flex gap-2">
                        <input type="text" id="kt-coupon-code" name="coupon_code" class="form-control" placeholder="Nhập mã (VD: KTSHOP500K)">
                        <button type="button" id="kt-btn-ap-ma" class="nut nut-den nut-nho" style="white-space:nowrap">Áp dụng</button>
                    </div>
                    <div id="kt-coupon-note" class="mt-2"></div>
                    @if($maGiamGia->isNotEmpty())
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            @foreach($maGiamGia as $km)
                                <button type="button" data-ma-goi-y="{{ $km->code }}" class="chip-loc" style="font-size:11.5px">{{ $km->code }}</button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <hr style="border:0;border-top:1px solid var(--kt-border);margin:14px 0">

                <div class="kt-summary-line">
                    <span>Tạm tính</span>
                    <strong class="so-lieu">{{ \App\Helpers\DinhDangHelper::tienVnd($gioHang['tam_tinh']) }}</strong>
                </div>
                <div class="kt-summary-line">
                    <span>Giảm giá khuyến mãi</span>
                    <strong id="kt-checkout-discount" class="so-lieu" style="color:var(--kt-emerald)">0₫</strong>
                </div>
                <div class="kt-summary-line">
                    <span>Phí vận chuyển</span>
                    <strong class="so-lieu">{{ $gioHang['phi_van_chuyen'] > 0 ? \App\Helpers\DinhDangHelper::tienVnd($gioHang['phi_van_chuyen']) : 'Miễn phí' }}</strong>
                </div>
                <div class="kt-summary-total">
                    <strong style="font-size:15.5px">Tổng thanh toán</strong>
                    <strong id="kt-checkout-total" class="kt-summary-total-val">{{ \App\Helpers\DinhDangHelper::tienVnd($gioHang['tong_thanh_toan']) }}</strong>
                </div>

                <button type="submit" id="kt-btn-dat-hang" class="nut nut-do w-100 d-inline-flex align-items-center justify-content-center gap-2" style="padding:14px;font-size:15px">
                    <i class="ph-duotone ph-shield-check" aria-hidden="true"></i>
                    <span>Xác nhận &amp; Đặt hàng</span>
                </button>
                <div class="kt-checkout-otp-note">
                    <i class="ph ph-envelope-simple" aria-hidden="true"></i>
                    <span>Hệ thống gửi mã OTP 6 số về Gmail để xác thực đơn hàng</span>
                </div>
            </aside>
        </div>
    </form>
</div>

{{-- MODAL XÁC THỰC OTP 6 Ô KHI ĐẶT HÀNG --}}
<div class="modal fade" id="kt-checkout-otp-modal" tabindex="-1" aria-labelledby="kt-checkout-otp-title" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered kt-otp-modal-dialog" style="max-width:440px">
        <div class="modal-content">
            <div class="modal-header align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <span class="kt-otp-modal-icon" aria-hidden="true">
                        <i class="ph-duotone ph-shield-check"></i>
                    </span>
                    <div>
                        <h2 class="modal-title fs-6 fw-bold mb-0" id="kt-checkout-otp-title">Xác thực OTP mua sắm</h2>
                        <div style="font-size:12.5px;color:var(--kt-ink-secondary)">Bảo vệ đơn hàng KT Shop của bạn</div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2" style="font-size:13.5px;color:var(--kt-ink-secondary);line-height:1.55">
                    Mã xác thực gồm 6 chữ số đã được gửi tới địa chỉ Gmail
                    <strong id="kt-otp-masked-email" style="color:var(--kt-ink)">{{ $emailCheMacDinh }}</strong>.
                    Mã có hiệu lực trong <span id="kt-otp-expire-min" class="so-lieu fw-semibold">5</span> phút.
                </p>

                <div id="kt-checkout-otp-dev" class="hop-dev-gia-lap mb-2" style="display:none"></div>

                <div class="kt-otp-box-grid" id="kt-checkout-otp-boxes" role="group" aria-label="Nhập 6 chữ số mã OTP">
                    @for($i = 0; $i < 6; $i++)
                        <input
                            type="text"
                            inputmode="numeric"
                            pattern="[0-9]*"
                            maxlength="1"
                            autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}"
                            class="kt-otp-box"
                            aria-label="Chữ số OTP thứ {{ $i + 1 }}"
                        >
                    @endfor
                </div>

                <div id="kt-checkout-otp-error" class="kt-otp-modal-error" role="alert">
                    <i class="ph-duotone ph-warning-circle" style="font-size:18px;flex-shrink:0;margin-top:1px" aria-hidden="true"></i>
                    <span id="kt-checkout-otp-error-text"></span>
                </div>

                <div class="kt-otp-resend-row">
                    <span>Chưa nhận được mã trong hộp thư?</span>
                    <button type="button" id="kt-checkout-otp-resend" class="kt-otp-resend-btn" disabled>
                        Gửi lại (<span id="kt-checkout-otp-countdown" class="so-lieu">60</span>s)
                    </button>
                </div>

                <button type="button" id="kt-checkout-otp-confirm" class="nut nut-do w-100 d-inline-flex align-items-center justify-content-center gap-2" style="padding:13px;font-size:14.5px">
                    <i class="ph ph-check-circle" aria-hidden="true"></i>
                    <span>Xác nhận đặt hàng</span>
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/gio_hang_thanh_toan.js') }}"></script>
@endpush
