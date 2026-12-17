<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>{{ $tieuDeEmail }}</title>
</head>
<body style="margin:0;padding:0;background-color:#F7F8FA;font-family:'Segoe UI',Arial,sans-serif;color:#0F172A;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#F7F8FA;padding:28px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="560" cellspacing="0" cellpadding="0" style="max-width:560px;width:100%;background-color:#FFFFFF;border:1px solid #E2E8F0;border-radius:14px;overflow:hidden;">
                    <tr>
                        <td style="background-color:#0B1120;padding:22px 28px;">
                            <div style="font-size:20px;font-weight:800;color:#FFFFFF;letter-spacing:-0.01em;">KT Shop</div>
                            <div style="font-size:12px;color:#94A3B8;margin-top:4px;">Hệ thống bán lẻ điện thoại chính hãng &amp; bảo hành điện tử IMEI</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 12px;font-size:15px;color:#102A43;">Xin chào <strong>{{ $tenNguoiNhan }}</strong>,</p>
                            <p style="margin:0 0 20px;font-size:14px;line-height:1.65;color:#486581;">
                                Bạn vừa yêu cầu <strong>{{ $mucDichNhan }}</strong> tại hệ thống KT Shop. Vui lòng nhập mã xác thực 6 chữ số dưới đây để hoàn tất:
                            </p>
                            <div style="background-color:#EEF3FF;border:1px solid #C7D7FE;border-radius:12px;padding:20px;text-align:center;margin:0 0 20px;">
                                <div style="font-size:12px;color:#475569;margin-bottom:8px;">Mã xác thực OTP của bạn</div>
                                <div style="font-family:'Consolas','Courier New',monospace;font-size:34px;font-weight:800;letter-spacing:10px;color:#0B1120;">{{ $maOtp }}</div>
                                <div style="font-size:12px;color:#475569;margin-top:10px;">Hiệu lực trong <strong>{{ $thoiHanPhut }} phút</strong></div>
                            </div>
                            <p style="margin:0 0 8px;font-size:13px;line-height:1.6;color:#486581;">
                                Để bảo mật tài khoản, tuyệt đối không chia sẻ mã OTP này cho bất kỳ ai kể cả nhân viên hỗ trợ.
                            </p>
                            <p style="margin:0;font-size:13px;color:#829AB1;">
                                Nếu bạn không thực hiện yêu cầu này, bạn có thể bỏ qua email này một cách an toàn.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#F7F8FA;border-top:1px solid #E2E8F0;padding:16px 28px;font-size:12px;color:#475569;">
                            KT Shop · Hotline hỗ trợ: <strong>{{ config('ktshop.hotline', '1800.1060') }}</strong> · {{ config('ktshop.dia_chi') }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
