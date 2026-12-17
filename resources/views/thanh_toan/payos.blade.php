@extends('bo_cuc.khach_hang')

@section('tieu_de', 'Thanh toán VietQR PayOS - Đơn '.$order->order_code.' | KT Shop')

@section('noi_dung')
<div
    class="khung-chinh"
    style="margin-top:20px;margin-bottom:32px"
    id="kt-payos-screen"
    data-order-code="{{ $order->order_code }}"
    data-seconds-left="{{ $conLaiGiay }}"
>
    <div class="ct-section-card" style="max-width:900px;margin:0 auto">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 pb-3 mb-4 border-bottom">
            <div>
                <span class="huy-hieu huy-hieu-xanh-duong d-inline-flex align-items-center gap-1">
                    <i class="ph-duotone ph-qr-code" aria-hidden="true"></i>
                    <span>Cổng thanh toán VietQR PayOS</span>
                </span>
                <h1 style="margin:8px 0 0;font-size:22px;font-weight:800;color:var(--ss-chu-chinh)">
                    Thanh toán đơn hàng <span class="so-lieu">#{{ $order->order_code }}</span>
                </h1>
            </div>
            <div class="text-md-end">
                <div style="font-size:12.5px;color:var(--ss-chu-phu)">Thời gian giữ mã VietQR còn lại</div>
                <div id="kt-payos-countdown" class="so-lieu" style="font-size:26px;font-weight:800;color:var(--sa-chinh)">
                    {{ sprintf('%02d:%02d', intdiv($conLaiGiay, 60), $conLaiGiay % 60) }}
                </div>
            </div>
        </div>

        @if(!empty($loiKhoiTaoPayOS) || $thongTinChuyenKhoan === null)
            <div class="payos-notice-box">
                <div class="d-flex align-items-start gap-3">
                    <i class="ph-duotone ph-warning-circle" style="font-size:26px;color:var(--tt-canh-bao);flex-shrink:0" aria-hidden="true"></i>
                    <div>
                        <strong style="display:block;font-size:15px;color:var(--ss-chu-chinh);margin-bottom:6px">Chưa kết nối khóa PayOS thật</strong>
                        <p style="margin:0 0 10px;font-size:13.5px;color:var(--ss-chu-phu);line-height:1.6">
                            {{ $loiKhoiTaoPayOS ?? 'Vui lòng điền PAYOS_CLIENT_ID, PAYOS_API_KEY và PAYOS_CHECKSUM_KEY lấy từ kênh thanh toán tại my.payos.vn vào tệp .env để tạo mã VietQR thật.' }}
                        </p>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ url('/don-hang/'.$order->order_code) }}" class="nut nut-xanh nut-nho">Xem chi tiết đơn hàng</a>
                            <a href="{{ url('/dien-thoai') }}" class="nut nut-vien nut-nho">Quay lại trang sản phẩm</a>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div class="row g-4 align-items-start">
                {{-- CỘT TRÁI: MÃ VIETQR THẬT SẮC NÉT --}}
                <div class="col-md-5">
                    <div class="payos-qr-card">
                        <div class="payos-qr-frame">
                            @if(!empty($thongTinChuyenKhoan['qr_code']))
                                <div
                                    id="kt-vietqr-canvas"
                                    data-qr-payload="{{ $thongTinChuyenKhoan['qr_code'] }}"
                                    data-fallback-img="{{ $thongTinChuyenKhoan['vietqr_image_url'] ?? '' }}"
                                    class="payos-qr-box"
                                ></div>
                            @elseif(!empty($thongTinChuyenKhoan['vietqr_image_url']))
                                <img
                                    src="{{ $thongTinChuyenKhoan['vietqr_image_url'] }}"
                                    alt="Mã VietQR thanh toán đơn {{ $order->order_code }}"
                                    class="img-fluid rounded"
                                    style="max-width:240px"
                                >
                            @endif
                        </div>

                        <div class="payos-sync-status" id="kt-payos-status-text">
                            <i class="ph-duotone ph-arrows-clockwise" aria-hidden="true"></i>
                            <span>Đang tự động đồng bộ giao dịch mỗi 3 giây</span>
                        </div>

                        <p class="small text-center mb-0 mt-2" style="color:var(--ss-chu-phu)">
                            Mở ứng dụng ngân hàng bất kỳ, chọn <strong>Quét mã QR</strong> để chuyển khoản chính xác số tiền và nội dung.
                        </p>

                        @if(!empty($thongTinChuyenKhoan['checkout_url']) && str_starts_with($thongTinChuyenKhoan['checkout_url'], 'http') && !str_contains($thongTinChuyenKhoan['checkout_url'], '/thanh-toan/payos/'))
                            <a href="{{ $thongTinChuyenKhoan['checkout_url'] }}" target="_blank" rel="noopener noreferrer" class="nut nut-vien nut-nho w-100 mt-3 d-inline-flex align-items-center justify-content-center gap-2">
                                <i class="ph ph-arrow-square-out" aria-hidden="true"></i>
                                <span>Mở trang cổng PayOS</span>
                            </a>
                        @endif
                    </div>
                </div>

                {{-- CỘT PHẢI: THÔNG TIN CHUYỂN KHOẢN + NÚT SAO CHÉP NHANH --}}
                <div class="col-md-7">
                    <div class="payos-info-list">
                        <div class="payos-info-row">
                            <span class="payos-info-label">Ngân hàng thụ hưởng</span>
                            <strong class="payos-info-value">{{ $thongTinChuyenKhoan['ten_ngan_hang'] }}</strong>
                        </div>

                        <div class="payos-info-row">
                            <span class="payos-info-label">Chủ tài khoản</span>
                            <strong class="payos-info-value">{{ $thongTinChuyenKhoan['chu_tai_khoan'] }}</strong>
                        </div>

                        <div class="payos-info-row">
                            <span class="payos-info-label">Số tài khoản</span>
                            <div class="payos-copy-group">
                                <strong class="payos-info-value so-lieu">{{ $thongTinChuyenKhoan['so_tai_khoan'] }}</strong>
                                <button type="button" class="nut-sao-chep" data-copy-text="{{ $thongTinChuyenKhoan['so_tai_khoan'] }}" data-copy-label="số tài khoản">
                                    <i class="ph ph-copy" aria-hidden="true"></i>
                                    <span>Sao chép</span>
                                </button>
                            </div>
                        </div>

                        <div class="payos-info-row">
                            <span class="payos-info-label">Số tiền cần chuyển</span>
                            <div class="payos-copy-group">
                                <strong class="payos-info-amount so-lieu">{{ $thongTinChuyenKhoan['so_tien_hien_thi'] }}</strong>
                                <button type="button" class="nut-sao-chep" data-copy-text="{{ $thongTinChuyenKhoan['so_tien'] }}" data-copy-label="số tiền">
                                    <i class="ph ph-copy" aria-hidden="true"></i>
                                    <span>Sao chép</span>
                                </button>
                            </div>
                        </div>

                        <div class="payos-info-row">
                            <span class="payos-info-label">Nội dung chuyển khoản</span>
                            <div class="payos-copy-group">
                                <strong class="payos-info-code so-lieu">{{ $thongTinChuyenKhoan['noi_dung_ck'] }}</strong>
                                <button type="button" class="nut-sao-chep" data-copy-text="{{ $thongTinChuyenKhoan['noi_dung_ck'] }}" data-copy-label="nội dung chuyển khoản">
                                    <i class="ph ph-copy" aria-hidden="true"></i>
                                    <span>Sao chép</span>
                                </button>
                            </div>
                        </div>

                        @if($payment?->payos_order_code)
                            <div class="payos-info-row">
                                <span class="payos-info-label">Mã giao dịch PayOS</span>
                                <code class="so-lieu">{{ $payment->payos_order_code }}</code>
                            </div>
                        @endif
                    </div>

                    <div class="ct-cam-ket-box mt-3 mb-3">
                        <div class="ct-cam-ket-title">
                            <i class="ph ph-check-circle" aria-hidden="true"></i>
                            <span>Xác nhận tự động tức thì</span>
                        </div>
                        <p class="ct-cam-ket-desc">
                            Ngay sau khi chuyển khoản thành công, đơn hàng sẽ tự động chuyển trạng thái <strong>Đã thanh toán</strong> và gửi email xác nhận cho bạn.
                        </p>
                    </div>

                    @if($cheDoGiaLap)
                        <div class="hop-dev-gia-lap mt-3">
                            <strong class="d-flex align-items-center gap-2 mb-2">
                                <i class="ph-duotone ph-wrench" aria-hidden="true"></i>
                                <span>Chế độ kiểm thử nội bộ (CHE_DO_GIA_LAP=true)</span>
                            </strong>
                            <p class="small mb-2">Nhấn nút bên dưới để ký HMAC-SHA256 và gửi Webhook xác nhận thanh toán kiểm thử.</p>
                            <button type="button" id="kt-btn-gia-lap-payos" class="nut nut-xanh w-100 d-inline-flex align-items-center justify-content-center gap-2">
                                <i class="ph ph-lightning" aria-hidden="true"></i>
                                <span>Xác nhận thanh toán PayOS kiểm thử</span>
                            </button>
                        </div>
                    @endif

                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <a href="{{ url('/don-hang/'.$order->order_code) }}" class="nut nut-vien nut-nho">Xem chi tiết đơn hàng</a>
                        <a href="{{ url('/dien-thoai') }}" class="nut nut-vien nut-nho">Tiếp tục mua sắm</a>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <script src="{{ asset('js/gio_hang_thanh_toan.js') }}"></script>
@endpush
