{{-- Footer 2 tầng Obsidian Ink: Tầng 1 dải 5 cam kết | Tầng 2 4 cột thông tin --}}
@php
    $hotlineRaw = (string) config('ktshop.hotline', '1800.1060');
    $hotlineTel = preg_replace('/\D+/', '', $hotlineRaw) ?: '18001060';
    $emailHoTro = (string) config('ktshop.email_ho_tro', 'cskh@ktshop.vn');
    $thuongHieuFooter = $thuongHieuMenu ?? collect();
@endphp

<footer class="footer-ktshop">
    {{-- Tầng 1: Dải 5 cam kết bán lẻ --}}
    <div class="footer-commit-strip">
        <div class="khung-chinh">
            <div class="footer-commit-grid">
                <div class="footer-commit-item">
                    <span class="footer-commit-ico"><i class="ph-duotone ph-seal-check" aria-hidden="true"></i></span>
                    <div>
                        <strong>Chính hãng nguyên seal</strong>
                        <span>100% phân phối VN/A, đủ VAT</span>
                    </div>
                </div>
                <div class="footer-commit-item">
                    <span class="footer-commit-ico"><i class="ph-duotone ph-shield-check" aria-hidden="true"></i></span>
                    <div>
                        <strong>Bảo hành điện tử IMEI</strong>
                        <span>Tra cứu trực tuyến minh bạch</span>
                    </div>
                </div>
                <div class="footer-commit-item">
                    <span class="footer-commit-ico"><i class="ph-duotone ph-arrows-clockwise" aria-hidden="true"></i></span>
                    <div>
                        <strong>1 đổi 1 trong 30 ngày</strong>
                        <span>Đổi máy mới nếu lỗi nhà sản xuất</span>
                    </div>
                </div>
                <div class="footer-commit-item">
                    <span class="footer-commit-ico"><i class="ph-duotone ph-truck" aria-hidden="true"></i></span>
                    <div>
                        <strong>Giao nhanh từ 2 giờ</strong>
                        <span>Miễn phí đơn từ 2 triệu đồng</span>
                    </div>
                </div>
                <div class="footer-commit-item">
                    <span class="footer-commit-ico"><i class="ph-duotone ph-qr-code" aria-hidden="true"></i></span>
                    <div>
                        <strong>Thanh toán an toàn</strong>
                        <span>VietQR xác nhận tức thì hoặc COD</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tầng 2: 4 cột thông tin + thanh toán + 3 nút mạng xã hội --}}
    <div class="footer-main">
        <div class="khung-chinh">
            <div class="footer-grid">
                <div>
                    <a href="{{ url('/') }}" class="footer-brand-link" aria-label="KT Shop Trang chủ">
                        <svg class="kt-logo-svg-footer" viewBox="0 0 156 36" fill="none" role="img" aria-hidden="true">
                            <defs>
                                <linearGradient id="kt-logo-grad-f" x1="0" y1="2" x2="32" y2="34" gradientUnits="userSpaceOnUse">
                                    <stop offset="0%" stop-color="#972828"/>
                                    <stop offset="52%" stop-color="#E45742"/>
                                    <stop offset="100%" stop-color="#EB7F31"/>
                                </linearGradient>
                            </defs>
                            <rect x="0" y="2" width="32" height="32" rx="9" fill="url(#kt-logo-grad-f)"/>
                            <rect x="9.5" y="7.5" width="13" height="21" rx="3" fill="#FFFFFF"/>
                            <rect x="11.5" y="10" width="9" height="14" rx="1.3" fill="#0B1120"/>
                            <circle cx="16" cy="26.2" r="1.1" fill="#0B1120"/>
                            <path d="M13.2 17.1L15.1 19L18.9 15" stroke="#FCAD38" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            <text x="41" y="24.8" font-family="'Be Vietnam Pro', system-ui, sans-serif" font-weight="800" font-size="20" fill="#FFFFFF" letter-spacing="-0.5">KT<tspan fill="#FCAD38">.SHOP</tspan></text>
                        </svg>
                    </a>
                    <p class="footer-mo-ta">
                        Showroom bán lẻ điện thoại di động chính hãng và hệ thống kích hoạt, tra cứu bảo hành kho IMEI điện tử minh bạch.
                    </p>
                    <p class="footer-dia-chi">
                        <i class="ph ph-map-pin" aria-hidden="true"></i>
                        <span>{{ config('ktshop.dia_chi') }}</span>
                    </p>

                    <div class="footer-social-wrap">
                        <div class="footer-social-label">Kết nối với KT Shop</div>
                        <div class="footer-social-list">
                            <a href="https://facebook.com" target="_blank" rel="noopener noreferrer" class="footer-social-btn social-fb" aria-label="Facebook KT Shop" title="Facebook">
                                <i class="ph-fill ph-facebook-logo" aria-hidden="true"></i>
                            </a>
                            <a href="https://zalo.me/{{ $hotlineTel }}" target="_blank" rel="noopener noreferrer" class="footer-social-btn social-zl" aria-label="Zalo KT Shop" title="Zalo">
                                <i class="ph-fill ph-chat-circle-text" aria-hidden="true"></i>
                            </a>
                            <a href="https://instagram.com" target="_blank" rel="noopener noreferrer" class="footer-social-btn social-ig" aria-label="Instagram KT Shop" title="Instagram">
                                <i class="ph-fill ph-instagram-logo" aria-hidden="true"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <div>
                    <h4>Tổng đài hỗ trợ miễn phí</h4>
                    <ul class="footer-link-list">
                        <li>
                            <span>Gọi mua hàng: </span>
                            <a href="tel:{{ $hotlineTel }}" class="footer-tel-link so-lieu">{{ $hotlineRaw }}</a>
                            <span class="footer-hours">(8:00 – 22:00)</span>
                        </li>
                        <li>
                            <span>Bảo hành &amp; IMEI: </span>
                            <a href="tel:18001064" class="footer-tel-link so-lieu">1800.1064</a>
                            <span class="footer-hours">(8:00 – 21:00)</span>
                        </li>
                        <li>
                            <span>Email hỗ trợ: </span>
                            <a href="mailto:{{ $emailHoTro }}">{{ $emailHoTro }}</a>
                        </li>
                        <li>
                            <a href="{{ url('/bao-hanh') }}" class="footer-link-ico">
                                <i class="ph ph-shield-check" aria-hidden="true"></i>
                                <span>Tra cứu bảo hành điện tử IMEI</span>
                            </a>
                        </li>
                    </ul>
                </div>

                <div>
                    <h4>Thông tin &amp; Chính sách</h4>
                    <ul class="footer-link-list">
                        <li><a href="{{ url('/dien-thoai') }}">Tất cả điện thoại chính hãng</a></li>
                        <li><a href="{{ url('/dien-thoai?giam_gia=1&sap_xep=giam_sau') }}">Ưu đãi giá sốc hôm nay</a></li>
                        <li><a href="{{ url('/so-sanh') }}">So sánh thông số 2–3 máy</a></li>
                        <li><a href="{{ url('/don-hang') }}">Theo dõi tình trạng đơn hàng</a></li>
                        <li><span>Chính sách đổi mới trong 30 ngày</span></li>
                    </ul>
                </div>

                <div>
                    <h4>Thương hiệu nổi bật</h4>
                    <div class="footer-thuong-hieu-list">
                        @foreach($thuongHieuFooter->take(8) as $th)
                            <a href="{{ url('/thuong-hieu/'.$th->slug) }}" class="footer-thuong-hieu-tag">{{ $th->name }}</a>
                        @endforeach
                    </div>

                    <div class="footer-pay-wrap">
                        <div class="footer-social-label">Phương thức thanh toán</div>
                        <div class="footer-pay-list">
                            <span class="footer-pay-chip"><i class="ph ph-qr-code" aria-hidden="true"></i>VietQR</span>
                            <span class="footer-pay-chip"><i class="ph ph-lightning" aria-hidden="true"></i>PayOS</span>
                            <span class="footer-pay-chip"><i class="ph ph-credit-card" aria-hidden="true"></i>ATM / Visa</span>
                            <span class="footer-pay-chip"><i class="ph ph-money" aria-hidden="true"></i>COD</span>
                            <span class="footer-pay-chip"><i class="ph ph-percent" aria-hidden="true"></i>Trả góp 0%</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="footer-ban-quyen">
                <span>&copy; {{ date('Y') }} KT Shop. Bảo lưu mọi quyền.</span>
                <span>Hệ thống bán lẻ điện thoại chính hãng &amp; bảo hành điện tử IMEI.</span>
            </div>
        </div>
    </div>
</footer>
