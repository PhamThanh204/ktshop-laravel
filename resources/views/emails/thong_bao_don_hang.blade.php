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
                                        <div style="font-size:12px;color:#94A3B8;margin-top:4px;">Hệ thống bán lẻ điện thoại chính hãng &amp; bảo hành điện tử IMEI</div>
                                    </td>
                                    <td align="right" valign="middle">
                                        @if($loaiThongBao === 'order_paid')
                                            <span style="display:inline-block;background-color:#059669;color:#FFFFFF;font-size:11px;font-weight:700;padding:6px 12px;border-radius:999px;letter-spacing:0.03em;text-transform:uppercase;">Đã thanh toán</span>
                                        @elseif($loaiThongBao === 'order_status')
                                            <span style="display:inline-block;background-color:#1E56F0;color:#FFFFFF;font-size:11px;font-weight:700;padding:6px 12px;border-radius:999px;letter-spacing:0.03em;text-transform:uppercase;">Cập nhật đơn hàng</span>
                                        @else
                                            <span style="display:inline-block;background-color:#1E56F0;color:#FFFFFF;font-size:11px;font-weight:700;padding:6px 12px;border-radius:999px;letter-spacing:0.03em;text-transform:uppercase;">Xác nhận đơn hàng</span>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- PHẦN MỞ ĐẦU & MÃ ĐƠN --}}
                    <tr>
                        <td style="padding:28px 32px 18px;">
                            <p style="margin:0 0 8px;font-size:15px;color:#0B1120;">Xin chào <strong>{{ $donHang->recipient_name }}</strong>,</p>
                            @if($loaiThongBao === 'order_paid')
                                <p style="margin:0 0 18px;font-size:14px;line-height:1.65;color:#334155;">
                                    KT Shop xác nhận đã nhận thanh toán thành công cho đơn hàng <strong style="color:#0B1120;">#{{ $donHang->order_code }}</strong>. Bộ phận kho đang kiểm tra thiết bị nguyên seal và chuẩn bị xuất kho gắn mã IMEI chính hãng cho quý khách.
                                </p>
                            @elseif($loaiThongBao === 'order_status')
                                <p style="margin:0 0 18px;font-size:14px;line-height:1.65;color:#334155;">
                                    Đơn hàng <strong style="color:#0B1120;">#{{ $donHang->order_code }}</strong> của quý khách vừa được cập nhật sang trạng thái <strong style="color:#1E56F0;">{{ $trangThaiDon['nhan'] }}</strong>.
                                </p>
                            @else
                                <p style="margin:0 0 18px;font-size:14px;line-height:1.65;color:#334155;">
                                    Cảm ơn quý khách đã tin tưởng đặt mua sản phẩm tại KT Shop. Đơn hàng <strong style="color:#0B1120;">#{{ $donHang->order_code }}</strong> của quý khách đã được hệ thống tiếp nhận thành công với thông tin chi tiết bên dưới.
                                </p>
                            @endif

                            @if(!empty($ghiChuBoSung))
                                <div style="background-color:#EFF6FF;border-left:4px solid #1E56F0;padding:12px 16px;border-radius:0 8px 8px 0;margin-bottom:18px;font-size:13px;line-height:1.6;color:#1E3A8A;">
                                    <strong>Ghi chú từ KT Shop:</strong> {{ $ghiChuBoSung }}
                                </div>
                            @endif

                            {{-- KHỐI TỔNG QUAN ĐƠN HÀNG --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#F7F8FA;border:1px solid #E2E8F0;border-radius:10px;">
                                <tr>
                                    <td style="padding:16px 20px;">
                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="font-size:13px;line-height:1.7;">
                                            <tr>
                                                <td width="42%" style="color:#64748B;padding:3px 0;">Mã đơn hàng:</td>
                                                <td style="color:#0B1120;font-weight:800;font-family:'Consolas','Courier New',monospace;padding:3px 0;">#{{ $donHang->order_code }}</td>
                                            </tr>
                                            <tr>
                                                <td style="color:#64748B;padding:3px 0;">Ngày giờ đặt hàng:</td>
                                                <td style="color:#0F172A;font-weight:600;padding:3px 0;">{{ $donHang->ordered_at?->format('H:i - d/m/Y') ?? now()->format('H:i - d/m/Y') }}</td>
                                            </tr>
                                            <tr>
                                                <td style="color:#64748B;padding:3px 0;">Trạng thái đơn hàng:</td>
                                                <td style="color:#1E56F0;font-weight:700;padding:3px 0;">{{ $trangThaiDon['nhan'] }}</td>
                                            </tr>
                                            <tr>
                                                <td style="color:#64748B;padding:3px 0;">Phương thức thanh toán:</td>
                                                <td style="color:#0F172A;font-weight:600;padding:3px 0;">{{ $phuongThucThanhToan }}</td>
                                            </tr>
                                            <tr>
                                                <td style="color:#64748B;padding:3px 0;">Trạng thái thanh toán:</td>
                                                <td style="color:{{ $donHang->payment_status === 'paid' ? '#059669' : '#B45309' }};font-weight:700;padding:3px 0;">{{ $trangThaiThanhToan['nhan'] }}</td>
                                            </tr>
                                            @if(!empty($maGiaoDichPayOS))
                                                <tr>
                                                    <td style="color:#64748B;padding:3px 0;">Mã giao dịch PayOS:</td>
                                                    <td style="color:#0B1120;font-weight:700;font-family:'Consolas','Courier New',monospace;padding:3px 0;">{{ $maGiaoDichPayOS }}</td>
                                                </tr>
                                            @endif
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- THÔNG TIN NGƯỜI NHẬN --}}
                    <tr>
                        <td style="padding:0 32px 20px;">
                            <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#64748B;margin-bottom:8px;">Thông tin nhận hàng</div>
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border:1px solid #E2E8F0;border-radius:10px;">
                                <tr>
                                    <td style="padding:14px 18px;font-size:13px;line-height:1.7;color:#334155;">
                                        <div><strong style="color:#0B1120;">Người nhận:</strong> {{ $donHang->recipient_name }}</div>
                                        <div><strong style="color:#0B1120;">Số điện thoại:</strong> <span style="font-family:'Consolas','Courier New',monospace;font-weight:700;">{{ $donHang->recipient_phone }}</span></div>
                                        <div><strong style="color:#0B1120;">Địa chỉ giao hàng:</strong> {{ $donHang->shipping_address }}</div>
                                        @if(!empty($donHang->note))
                                            <div><strong style="color:#0B1120;">Ghi chú khách hàng:</strong> {{ $donHang->note }}</div>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- BẢNG CHI TIẾT SẢN PHẨM --}}
                    <tr>
                        <td style="padding:0 32px 20px;">
                            <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#64748B;margin-bottom:8px;">Danh sách sản phẩm đặt mua</div>
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;border:1px solid #E2E8F0;border-radius:10px;overflow:hidden;">
                                <thead>
                                    <tr style="background-color:#0B1120;color:#FFFFFF;">
                                        <th align="left" style="padding:10px 12px;font-size:12px;font-weight:700;">Sản phẩm &amp; Phiên bản</th>
                                        <th align="center" style="padding:10px 8px;font-size:12px;font-weight:700;width:44px;">SL</th>
                                        <th align="right" style="padding:10px 10px;font-size:12px;font-weight:700;width:110px;">Đơn giá</th>
                                        <th align="right" style="padding:10px 12px;font-size:12px;font-weight:700;width:118px;">Thành tiền</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($danhSachSanPham as $sp)
                                        <tr style="border-top:1px solid #E2E8F0;">
                                            <td style="padding:12px;vertical-align:top;">
                                                <div style="font-size:13px;font-weight:700;color:#0B1120;">{{ $sp['ten_san_pham'] }}</div>
                                                <div style="font-size:12px;color:#475569;margin-top:3px;">Phiên bản: {{ $sp['phien_ban'] }}</div>
                                                <div style="font-size:11px;color:#64748B;margin-top:3px;">
                                                    SKU: <span style="font-family:'Consolas','Courier New',monospace;">{{ $sp['sku'] }}</span>
                                                    &nbsp;|&nbsp;
                                                    Bảo hành: <strong style="color:#1E56F0;">{{ $sp['bao_hanh_thang'] }} tháng</strong>
                                                </div>
                                            </td>
                                            <td align="center" style="padding:12px 8px;font-size:13px;font-weight:700;color:#0F172A;vertical-align:top;">{{ $sp['so_luong'] }}</td>
                                            <td align="right" style="padding:12px 10px;font-size:12px;color:#475569;font-family:'Consolas','Courier New',monospace;vertical-align:top;white-space:nowrap;">{{ \App\Helpers\DinhDangHelper::tienVnd($sp['don_gia']) }}</td>
                                            <td align="right" style="padding:12px;font-size:13px;font-weight:700;color:#0B1120;font-family:'Consolas','Courier New',monospace;vertical-align:top;white-space:nowrap;">{{ \App\Helpers\DinhDangHelper::tienVnd($sp['thanh_tien']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>

                            {{-- TỔNG KẾT TÀI CHÍNH --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin-top:12px;background-color:#F7F8FA;border:1px solid #E2E8F0;border-radius:10px;">
                                <tr>
                                    <td style="padding:14px 18px;">
                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="font-size:13px;">
                                            <tr>
                                                <td style="color:#475569;padding:4px 0;">Tạm tính:</td>
                                                <td align="right" style="color:#0F172A;font-weight:600;font-family:'Consolas','Courier New',monospace;padding:4px 0;">{{ \App\Helpers\DinhDangHelper::tienVnd($donHang->subtotal) }}</td>
                                            </tr>
                                            @if((float) $donHang->discount_amount > 0)
                                                <tr>
                                                    <td style="color:#059669;padding:4px 0;">
                                                        Giảm giá khuyến mãi
                                                        @if($donHang->coupon)
                                                            <span style="display:inline-block;background-color:#ECFDF5;border:1px solid #A7F3D0;color:#047857;font-size:11px;font-weight:700;padding:1px 6px;border-radius:4px;font-family:'Consolas','Courier New',monospace;margin-left:4px;">{{ $donHang->coupon->code }}</span>
                                                        @endif
                                                        :
                                                    </td>
                                                    <td align="right" style="color:#059669;font-weight:700;font-family:'Consolas','Courier New',monospace;padding:4px 0;">-{{ \App\Helpers\DinhDangHelper::tienVnd($donHang->discount_amount) }}</td>
                                                </tr>
                                            @endif
                                            <tr>
                                                <td style="color:#475569;padding:4px 0;">Phí vận chuyển:</td>
                                                <td align="right" style="color:#0F172A;font-weight:600;font-family:'Consolas','Courier New',monospace;padding:4px 0;">
                                                    {{ (float) $donHang->shipping_fee > 0 ? \App\Helpers\DinhDangHelper::tienVnd($donHang->shipping_fee) : 'Miễn phí' }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td colspan="2" style="padding:6px 0;"><div style="border-top:1px solid #CBD5E1;"></div></td>
                                            </tr>
                                            <tr>
                                                <td style="font-size:15px;font-weight:800;color:#0B1120;padding:4px 0;">Tổng thanh toán:</td>
                                                <td align="right" style="font-size:18px;font-weight:800;color:#E53935;font-family:'Consolas','Courier New',monospace;padding:4px 0;">{{ \App\Helpers\DinhDangHelper::tienVnd($donHang->total_amount) }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- KHỐI BẢO HÀNH ĐIỆN TỬ --}}
                    <tr>
                        <td style="padding:0 32px 24px;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#EEF3FF;border:1px solid #C7D7FE;border-radius:10px;">
                                <tr>
                                    <td style="padding:16px 20px;">
                                        <div style="font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:0.06em;color:#1E56F0;margin-bottom:6px;">Bảo hành điện tử chính hãng KT Shop</div>
                                        <div style="font-size:13px;color:#0B1120;margin-bottom:6px;">
                                            Mã tra cứu bảo hành tạm thời:
                                            <span style="display:inline-block;background-color:#FFFFFF;border:1px solid #93C5FD;color:#1E56F0;font-family:'Consolas','Courier New',monospace;font-size:14px;font-weight:800;padding:3px 10px;border-radius:6px;margin-left:4px;">{{ $maTraCuuTam }}</span>
                                        </div>
                                        <div style="font-size:12px;line-height:1.65;color:#334155;">
                                            Số <strong>IMEI 15 chữ số</strong> chính thức cùng <strong>Chứng nhận kích hoạt bảo hành điện tử</strong> sẽ được hệ thống gửi tự động tới email này ngay khi kho KT Shop hoàn tất xuất kho thiết bị cho đơn hàng của quý khách.
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- 2 NÚT CTA --}}
                    <tr>
                        <td style="padding:0 32px 30px;" align="center">
                            <table role="presentation" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td style="padding:0 6px 8px;">
                                        <a href="{{ $duongDanDonHang }}" style="display:inline-block;background-color:#1E56F0;color:#FFFFFF;text-decoration:none;font-size:13px;font-weight:700;padding:12px 22px;border-radius:8px;">
                                            Xem chi tiết đơn hàng
                                        </a>
                                    </td>
                                    <td style="padding:0 6px 8px;">
                                        <a href="{{ $duongDanBaoHanh }}" style="display:inline-block;background-color:#FFFFFF;color:#0B1120;border:1px solid #0B1120;text-decoration:none;font-size:13px;font-weight:700;padding:11px 20px;border-radius:8px;">
                                            Tra cứu bảo hành
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- FOOTER --}}
                    <tr>
                        <td style="background-color:#0B1120;padding:18px 32px;color:#94A3B8;font-size:12px;line-height:1.7;">
                            <div style="color:#FFFFFF;font-weight:700;margin-bottom:4px;">KT Shop — Hệ thống bán lẻ điện thoại chính hãng</div>
                            <div>Hotline đặt hàng: <strong style="color:#FFFFFF;">{{ config('ktshop.hotline', '1800.1060') }}</strong> &nbsp;|&nbsp; Hotline bảo hành: <strong style="color:#FFFFFF;">1800.1064</strong></div>
                            <div>Email hỗ trợ: {{ config('ktshop.email_ho_tro', 'cskh@ktshop.vn') }} &nbsp;|&nbsp; {{ config('ktshop.dia_chi') }}</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
