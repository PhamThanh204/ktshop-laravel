<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $tieuDeEmail }}</title>
</head>
<body style="margin:0;padding:0;background-color:#F7F8FA;font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0F172A;-webkit-font-smoothing:antialiased;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#F7F8FA;padding:28px 14px;">
        <tr>
            <td align="center">
                <table role="presentation" width="640" cellspacing="0" cellpadding="0" style="max-width:640px;width:100%;background-color:#FFFFFF;border:1px solid #E2E8F0;border-radius:14px;overflow:hidden;">
                    {{-- HEADER OBSIDIAN --}}
                    <tr>
                        <td style="background-color:#0B1120;padding:26px 32px;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td valign="middle">
                                        <div style="font-size:22px;font-weight:800;letter-spacing:-0.02em;color:#FFFFFF;">KT<span style="color:#1E56F0;">.</span>SHOP</div>
                                        <div style="font-size:12px;color:#94A3B8;margin-top:4px;">Chứng nhận bảo hành điện tử &amp; định danh IMEI chính hãng</div>
                                    </td>
                                    <td align="right" valign="middle">
                                        <span style="display:inline-block;background-color:#059669;color:#FFFFFF;font-size:11px;font-weight:700;padding:6px 12px;border-radius:999px;letter-spacing:0.03em;text-transform:uppercase;">Đã kích hoạt BH</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- GIỚI THIỆU --}}
                    <tr>
                        <td style="padding:28px 32px 16px;">
                            <p style="margin:0 0 8px;font-size:15px;color:#0B1120;">Xin chào <strong>{{ $donHang->recipient_name }}</strong>,</p>
                            <p style="margin:0 0 18px;font-size:14px;line-height:1.65;color:#334155;">
                                Thiết bị thuộc đơn hàng <strong style="color:#0B1120;">#{{ $donHang->order_code }}</strong> của quý khách đã hoàn tất xuất kho và được <strong style="color:#059669;">kích hoạt bảo hành điện tử chính hãng</strong> trên hệ thống KT Shop. Quý khách vui lòng lưu giữ email này để tra cứu nhanh bất cứ lúc nào.
                            </p>

                            {{-- THÔNG TIN CHUNG ĐƠN HÀNG --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#F7F8FA;border:1px solid #E2E8F0;border-radius:10px;margin-bottom:8px;">
                                <tr>
                                    <td style="padding:14px 18px;font-size:13px;line-height:1.7;">
                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                            <tr>
                                                <td width="40%" style="color:#64748B;">Mã đơn hàng:</td>
                                                <td style="color:#0B1120;font-weight:800;font-family:'Consolas','Courier New',monospace;">#{{ $donHang->order_code }}</td>
                                            </tr>
                                            <tr>
                                                <td style="color:#64748B;">Chủ sở hữu:</td>
                                                <td style="color:#0F172A;font-weight:600;">{{ $donHang->recipient_name }} ({{ $donHang->recipient_phone }})</td>
                                            </tr>
                                            <tr>
                                                <td style="color:#64748B;">Ngày mua hàng:</td>
                                                <td style="color:#0F172A;font-weight:600;">{{ $donHang->ordered_at?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i') }}</td>
                                            </tr>
                                            <tr>
                                                <td style="color:#64748B;">Số máy kích hoạt:</td>
                                                <td style="color:#1E56F0;font-weight:700;">{{ count($danhSachThietBi) }} thiết bị chính hãng</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- DANH SÁCH THẺ CHỨNG NHẬN BẢO HÀNH TỪNG MÁY --}}
                    <tr>
                        <td style="padding:4px 32px 20px;">
                            <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#64748B;margin-bottom:10px;">Thẻ chứng nhận bảo hành điện tử theo IMEI</div>

                            @forelse($danhSachThietBi as $idx => $tb)
                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border:1px solid #CBD5E1;border-top:4px solid #1E56F0;border-radius:10px;margin-bottom:16px;background-color:#FFFFFF;">
                                    <tr>
                                        <td style="padding:18px 20px;">
                                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin-bottom:12px;">
                                                <tr>
                                                    <td valign="top">
                                                        <div style="font-size:15px;font-weight:800;color:#0B1120;">{{ $idx + 1 }}. {{ $tb['ten_san_pham'] }}</div>
                                                        <div style="font-size:12px;color:#475569;margin-top:3px;">
                                                            Phiên bản: <strong>{{ $tb['phien_ban'] }}</strong>
                                                            @if(!empty($tb['sku']))
                                                                &nbsp;|&nbsp; SKU: <span style="font-family:'Consolas','Courier New',monospace;">{{ $tb['sku'] }}</span>
                                                            @endif
                                                        </div>
                                                    </td>
                                                    <td align="right" valign="top">
                                                        <span style="display:inline-block;background-color:#ECFDF5;border:1px solid #A7F3D0;color:#047857;font-size:11px;font-weight:700;padding:4px 10px;border-radius:6px;white-space:nowrap;">BH {{ $tb['bao_hanh_thang'] }} tháng</span>
                                                    </td>
                                                </tr>
                                            </table>

                                            {{-- HỘP MÃ IMEI 15 SỐ NỔI BẬT --}}
                                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#F7F8FA;border:1px solid #DBEAFE;border-radius:8px;margin-bottom:12px;">
                                                <tr>
                                                    <td style="padding:14px 16px;">
                                                        <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#64748B;margin-bottom:4px;">Số IMEI thiết bị (15 chữ số)</div>
                                                        <div style="font-family:'Consolas','Courier New',monospace;font-size:22px;font-weight:800;letter-spacing:2.5px;color:#0B1120;">{{ $tb['imei'] }}</div>
                                                        @if(!empty($tb['serial_number']))
                                                            <div style="font-size:12px;color:#475569;margin-top:6px;">
                                                                Số Serial: <strong style="font-family:'Consolas','Courier New',monospace;color:#0B1120;">{{ $tb['serial_number'] }}</strong>
                                                            </div>
                                                        @endif
                                                    </td>
                                                </tr>
                                            </table>

                                            {{-- MÃ BẢO HÀNH & THỜI HẠN --}}
                                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="font-size:13px;line-height:1.7;margin-bottom:14px;">
                                                <tr>
                                                    <td width="46%" style="color:#64748B;padding:2px 0;">Mã bảo hành điện tử:</td>
                                                    <td style="color:#1E56F0;font-weight:800;font-family:'Consolas','Courier New',monospace;padding:2px 0;">{{ $tb['ma_bao_hanh'] }}</td>
                                                </tr>
                                                <tr>
                                                    <td style="color:#64748B;padding:2px 0;">Ngày kích hoạt bảo hành:</td>
                                                    <td style="color:#0F172A;font-weight:700;padding:2px 0;">{{ $tb['ngay_kich_hoat'] }}</td>
                                                </tr>
                                                <tr>
                                                    <td style="color:#64748B;padding:2px 0;">Ngày hết hạn bảo hành:</td>
                                                    <td style="color:#E53935;font-weight:800;padding:2px 0;">{{ $tb['ngay_het_han'] }}</td>
                                                </tr>
                                            </table>

                                            {{-- CTA 1 CHẠM TRA CỨU IMEI --}}
                                            <div>
                                                <a href="{{ $tb['duong_dan_tra_cuu'] }}" style="display:inline-block;background-color:#1E56F0;color:#FFFFFF;text-decoration:none;font-size:12px;font-weight:700;padding:9px 18px;border-radius:7px;">
                                                    Tra cứu bảo hành IMEI này
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                </table>
                            @empty
                                <div style="background-color:#F7F8FA;border:1px solid #E2E8F0;border-radius:10px;padding:16px;font-size:13px;color:#475569;">
                                    Đơn hàng #{{ $donHang->order_code }} chưa có thiết bị IMEI xuất kho.
                                </div>
                            @endforelse
                        </td>
                    </tr>

                    {{-- CHÍNH SÁCH 1 ĐỔI 1 & HOTLINE BẢO HÀNH --}}
                    <tr>
                        <td style="padding:0 32px 24px;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#F7F8FA;border:1px solid #E2E8F0;border-radius:10px;">
                                <tr>
                                    <td style="padding:18px 20px;">
                                        <div style="font-size:13px;font-weight:800;color:#0B1120;margin-bottom:8px;">Quyền lợi &amp; Chính sách bảo hành tại KT Shop</div>
                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="font-size:12px;line-height:1.7;color:#334155;">
                                            <tr>
                                                <td style="padding:2px 0;">• <strong>1 đổi 1 trong 30 ngày đầu:</strong> Miễn phí đổi máy mới nguyên seal cùng phiên bản nếu phát sinh lỗi phần cứng từ nhà sản xuất.</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:2px 0;">• <strong>Bảo hành điện tử không cần phiếu giấy:</strong> Chỉ cần cung cấp số IMEI 15 chữ số hoặc số điện thoại mua hàng tại mọi trung tâm KT Shop toàn quốc.</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:2px 0;">• <strong>Hotline trung tâm bảo hành:</strong> <strong style="color:#E53935;font-size:13px;">{{ $hotlineBaoHanh }}</strong> (Miễn phí cước gọi, phục vụ 08:00 - 21:30 hằng ngày).</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- CTA XEM ĐƠN HÀNG --}}
                    <tr>
                        <td style="padding:0 32px 28px;" align="center">
                            <table role="presentation" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td style="padding:0 6px 8px;">
                                        <a href="{{ $duongDanTraCuuDon }}" style="display:inline-block;background-color:#0B1120;color:#FFFFFF;text-decoration:none;font-size:13px;font-weight:700;padding:11px 20px;border-radius:8px;">
                                            Tra cứu toàn bộ đơn hàng
                                        </a>
                                    </td>
                                    <td style="padding:0 6px 8px;">
                                        <a href="{{ $duongDanDonHang }}" style="display:inline-block;background-color:#FFFFFF;color:#0B1120;border:1px solid #0B1120;text-decoration:none;font-size:13px;font-weight:700;padding:10px 20px;border-radius:8px;">
                                            Xem chi tiết đơn hàng
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- FOOTER --}}
                    <tr>
                        <td style="background-color:#0B1120;padding:18px 32px;color:#94A3B8;font-size:12px;line-height:1.7;">
                            <div style="color:#FFFFFF;font-weight:700;margin-bottom:4px;">KT Shop — Trung tâm bảo hành điện tử chính hãng</div>
                            <div>Hotline bảo hành: <strong style="color:#FFFFFF;">{{ $hotlineBaoHanh }}</strong> &nbsp;|&nbsp; CSKH: <strong style="color:#FFFFFF;">{{ config('ktshop.hotline', '1800.1060') }}</strong></div>
                            <div>Email: {{ config('ktshop.email_ho_tro', 'cskh@ktshop.vn') }} &nbsp;|&nbsp; {{ config('ktshop.dia_chi') }}</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
