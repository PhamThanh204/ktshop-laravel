<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\DinhDangHelper;
use App\Mail\ChungNhanBaoHanhMail;
use App\Mail\GuiMaOtpMail;
use App\Mail\ThongBaoDonHangMail;
use App\Models\EmailNotification;
use App\Models\EmailOtpVerification;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class XacThucOtpService
{
    public const THONG_BAO_NGUNG_OTP_DANG_NHAP = 'Tính năng đăng nhập nhanh bằng mã OTP đã ngừng hỗ trợ. Vui lòng đăng nhập bằng mật khẩu hoặc Google.';

    /**
     * Kiểm tra hệ thống đã điền thông số Gmail SMTP thật hay chưa (loại trừ giá trị rỗng hoặc giữ chỗ).
     */
    public function daCauHinhSmtpThat(): bool
    {
        $mailer = (string) config('mail.default', '');
        $username = trim((string) config('mail.mailers.smtp.username', ''));
        $password = trim((string) config('mail.mailers.smtp.password', ''));

        if ($mailer !== 'smtp' || $username === '' || $password === '') {
            return false;
        }

        $giuCho = ['email_cua_ban@gmail.com', 'mat_khau_ung_dung_16_ky_tu', 'your_email@gmail.com'];

        return ! in_array(mb_strtolower($username), $giuCho, true)
            && ! in_array(mb_strtolower($password), $giuCho, true);
    }

    /**
     * Che một phần địa chỉ email để hiển thị an toàn trên UI (VD: kh***@gmail.com).
     */
    public function cheEmail(string $email): string
    {
        $sach = mb_strtolower(trim($email));
        if (! str_contains($sach, '@')) {
            return '***';
        }

        [$local, $domain] = explode('@', $sach, 2);
        $soKyTuGiu = mb_strlen($local) > 2 ? 2 : 1;

        return mb_substr($local, 0, $soKyTuGiu).'***@'.$domain;
    }

    /**
     * Tạo mã OTP 6 chữ số (register / reset_password), lưu email_otp_verifications, ghi log và gửi Gmail SMTP thật.
     * Chặn hoàn toàn mục đích login (đăng nhập nhanh OTP đã ngừng hỗ trợ).
     *
     * @return array<string, mixed>
     */
    public function guiMaOtp(string $email, string $mucDich, ?string $ipAddress = null): array
    {
        if ($mucDich === 'login') {
            throw new RuntimeException(self::THONG_BAO_NGUNG_OTP_DANG_NHAP, 410);
        }

        if (! in_array($mucDich, ['register', 'reset_password'], true)) {
            throw new RuntimeException('Mục đích xác thực OTP không hợp lệ.', 422);
        }

        $emailSach = mb_strtolower(trim($email));
        $nguoiDung = User::query()->where('email', $emailSach)->first();

        if ($mucDich === 'register' && $nguoiDung !== null) {
            throw new RuntimeException('Email này đã được đăng ký tài khoản tại KT Shop.', 422);
        }

        if ($mucDich === 'reset_password' && $nguoiDung === null) {
            throw new RuntimeException('Không tìm thấy tài khoản nào gắn với email này.', 404);
        }

        if ($nguoiDung !== null && $nguoiDung->status === 'locked') {
            throw new RuntimeException('Tài khoản của bạn đang bị khóa. Vui lòng liên hệ tổng đài '.config('ktshop.hotline').'.', 403);
        }

        $choGiay = (int) config('ktshop.otp.cho_gui_lai_giay', 60);
        $otpGanNhat = EmailOtpVerification::query()
            ->where('email', $emailSach)
            ->where('purpose', $mucDich)
            ->orderByDesc('id')
            ->first();

        if ($otpGanNhat !== null && $otpGanNhat->created_at !== null) {
            $daTroi = (int) $otpGanNhat->created_at->diffInSeconds(now());
            if ($daTroi < $choGiay) {
                $conLai = $choGiay - $daTroi;
                throw new RuntimeException("Vui lòng đợi {$conLai} giây trước khi yêu cầu mã OTP mới.", 429);
            }
        }

        EmailOtpVerification::query()
            ->where('email', $emailSach)
            ->where('purpose', $mucDich)
            ->where('is_used', false)
            ->update(['is_used' => true]);

        $maOtp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $thoiHanPhut = (int) config('ktshop.otp.thoi_han_phut', 5);
        $hetHanLuc = now()->addMinutes($thoiHanPhut);

        $otpRecord = EmailOtpVerification::query()->create([
            'user_id' => $nguoiDung?->id,
            'email' => $emailSach,
            'purpose' => $mucDich,
            'otp_code' => Hash::make($maOtp),
            'attempt_count' => 0,
            'max_attempts' => (int) config('ktshop.otp.so_lan_thu_toi_da', 5),
            'expires_at' => $hetHanLuc,
            'is_used' => false,
            'ip_address' => $ipAddress,
        ]);

        $templateType = $mucDich === 'register' ? 'otp_register' : 'otp_reset_password';
        $mucDichNhan = $mucDich === 'register'
            ? 'xác thực đăng ký tài khoản mới'
            : 'đặt lại mật khẩu tài khoản';
        $tieuDe = $mucDich === 'register'
            ? "[KT Shop] Mã xác thực đăng ký tài khoản: {$maOtp}"
            : "[KT Shop] Mã đặt lại mật khẩu: {$maOtp}";

        $noiDungTomTat = "Mã xác thực OTP {$mucDichNhan} tại KT Shop là {$maOtp} (hiệu lực {$thoiHanPhut} phút).";
        $cheDoGiaLap = (bool) config('ktshop.che_do_gia_lap', false);

        $emailLog = EmailNotification::query()->create([
            'user_id' => $nguoiDung?->id,
            'otp_id' => $otpRecord->id,
            'recipient_email' => $emailSach,
            'template_type' => $templateType,
            'subject' => $tieuDe,
            'body_preview' => mb_substr($noiDungTomTat, 0, 480),
            'status' => 'pending',
        ]);

        $this->guiMailOtpVaCapNhatLog(
            emailLog: $emailLog,
            emailSach: $emailSach,
            tieuDe: $tieuDe,
            maOtp: $maOtp,
            mucDichNhan: $mucDichNhan,
            thoiHanPhut: $thoiHanPhut,
            tenNguoiNhan: $nguoiDung?->full_name ?: 'Quý khách',
            cheDoGiaLap: $cheDoGiaLap
        );

        return [
            'email' => $emailSach,
            'email_che' => $this->cheEmail($emailSach),
            'muc_dich' => $mucDich,
            'thoi_han_phut' => $thoiHanPhut,
            'het_han_sau_giay' => $thoiHanPhut * 60,
            'cho_gui_lai_giay' => $choGiay,
            'che_do_gia_lap' => $cheDoGiaLap,
            'ma_otp_test' => $cheDoGiaLap ? $maOtp : null,
        ];
    }

    /**
     * Xác thực mã OTP 6 chữ số (register / reset_password). Chặn hoàn toàn purpose === 'login'.
     */
    public function xacNhanMaOtp(string $email, string $mucDich, string $maOtpNhap): EmailOtpVerification
    {
        if ($mucDich === 'login') {
            throw new RuntimeException(self::THONG_BAO_NGUNG_OTP_DANG_NHAP, 410);
        }

        $emailSach = mb_strtolower(trim($email));
        $maSach = trim($maOtpNhap);

        $otp = EmailOtpVerification::query()
            ->where('email', $emailSach)
            ->where('purpose', $mucDich)
            ->where('is_used', false)
            ->orderByDesc('id')
            ->first();

        if ($otp === null) {
            throw new RuntimeException('Không tìm thấy mã OTP hợp lệ. Vui lòng yêu cầu gửi lại mã mới.', 422);
        }

        if ($otp->expires_at->isPast()) {
            $otp->update(['is_used' => true]);
            throw new RuntimeException('Mã OTP đã hết hạn. Vui lòng bấm gửi lại mã mới.', 422);
        }

        if ($otp->attempt_count >= $otp->max_attempts) {
            $otp->update(['is_used' => true]);
            throw new RuntimeException('Bạn đã nhập sai OTP quá số lần quy định. Vui lòng yêu cầu mã mới.', 429);
        }

        $khop = str_starts_with((string) $otp->otp_code, '$2y$')
            ? Hash::check($maSach, (string) $otp->otp_code)
            : hash_equals((string) $otp->otp_code, $maSach);

        if (! $khop) {
            $soLanMoi = (int) $otp->attempt_count + 1;
            $capNhat = ['attempt_count' => $soLanMoi];
            if ($soLanMoi >= (int) $otp->max_attempts) {
                $capNhat['is_used'] = true;
            }
            $otp->update($capNhat);
            $conLai = max(0, (int) $otp->max_attempts - $soLanMoi);
            throw new RuntimeException("Mã OTP không chính xác. Bạn còn {$conLai} lần thử.", 422);
        }

        $otp->update([
            'is_used' => true,
            'verified_at' => now(),
        ]);

        return $otp->refresh();
    }

    /**
     * Gửi mã OTP 6 số xác thực mua sắm (purpose = 'checkout', template_type = 'otp_checkout')
     * tới địa chỉ email của tài khoản đang đăng nhập.
     *
     * @return array<string, mixed>
     */
    public function guiMaOtpDatHang(User $user, ?string $ipAddress = null): array
    {
        if ($user->status !== 'active') {
            throw new RuntimeException('Tài khoản của bạn đang bị khóa hoặc chưa kích hoạt.', 403);
        }

        $emailSach = mb_strtolower(trim((string) $user->email));
        if ($emailSach === '') {
            throw new RuntimeException('Tài khoản của bạn chưa có địa chỉ email hợp lệ để nhận mã OTP.', 422);
        }

        $choGiay = (int) config('ktshop.otp.cho_gui_lai_giay', 60);
        $otpGanNhat = EmailOtpVerification::query()
            ->where('user_id', $user->id)
            ->where('purpose', 'checkout')
            ->orderByDesc('id')
            ->first();

        if ($otpGanNhat !== null && $otpGanNhat->created_at !== null) {
            $daTroi = (int) $otpGanNhat->created_at->diffInSeconds(now());
            if ($daTroi < $choGiay) {
                $conLai = $choGiay - $daTroi;
                throw new RuntimeException("Vui lòng đợi {$conLai} giây trước khi yêu cầu gửi lại mã OTP.", 429);
            }
        }

        EmailOtpVerification::query()
            ->where('user_id', $user->id)
            ->where('purpose', 'checkout')
            ->where('is_used', false)
            ->update(['is_used' => true]);

        $maOtp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $thoiHanPhut = (int) config('ktshop.otp.thoi_han_phut', 5);
        $cheDoGiaLap = (bool) config('ktshop.che_do_gia_lap', false);

        $otpRecord = EmailOtpVerification::query()->create([
            'user_id' => $user->id,
            'email' => $emailSach,
            'purpose' => 'checkout',
            'otp_code' => Hash::make($maOtp),
            'attempt_count' => 0,
            'max_attempts' => (int) config('ktshop.otp.so_lan_thu_toi_da', 5),
            'expires_at' => now()->addMinutes($thoiHanPhut),
            'is_used' => false,
            'ip_address' => $ipAddress,
        ]);

        $tieuDe = "[KT Shop] Mã OTP xác nhận đặt hàng: {$maOtp}";
        $mucDichNhan = 'xác nhận đặt mua đơn hàng trực tuyến';
        $noiDungTomTat = "Mã OTP xác thực mua sắm tại KT Shop cho {$user->full_name} là {$maOtp} (hiệu lực {$thoiHanPhut} phút).";

        $emailLog = EmailNotification::query()->create([
            'user_id' => $user->id,
            'otp_id' => $otpRecord->id,
            'recipient_email' => $emailSach,
            'template_type' => 'otp_checkout',
            'subject' => $tieuDe,
            'body_preview' => mb_substr($noiDungTomTat, 0, 480),
            'status' => 'pending',
        ]);

        $this->guiMailOtpVaCapNhatLog(
            emailLog: $emailLog,
            emailSach: $emailSach,
            tieuDe: $tieuDe,
            maOtp: $maOtp,
            mucDichNhan: $mucDichNhan,
            thoiHanPhut: $thoiHanPhut,
            tenNguoiNhan: $user->full_name ?: 'Quý khách',
            cheDoGiaLap: $cheDoGiaLap
        );

        return [
            'email_che' => $this->cheEmail($emailSach),
            'thoi_han_phut' => $thoiHanPhut,
            'het_han_sau_giay' => $thoiHanPhut * 60,
            'cho_gui_lai_giay' => $choGiay,
            'che_do_gia_lap' => $cheDoGiaLap,
            'ma_otp_test' => $cheDoGiaLap ? $maOtp : null,
        ];
    }

    /**
     * Bước 1 xác thực OTP đặt hàng (chạy trước transaction đặt hàng để số lần thử sai luôn được lưu bền vững).
     */
    public function kiemTraMaOtpDatHang(User $user, string $maOtpNhap): EmailOtpVerification
    {
        $maSach = trim($maOtpNhap);
        if (! preg_match('/^\d{6}$/', $maSach)) {
            throw new RuntimeException('Vui lòng nhập đủ 6 chữ số mã OTP xác nhận đặt hàng.', 422);
        }

        $emailSach = mb_strtolower(trim((string) $user->email));
        $otp = EmailOtpVerification::query()
            ->where('user_id', $user->id)
            ->where('email', $emailSach)
            ->where('purpose', 'checkout')
            ->where('is_used', false)
            ->orderByDesc('id')
            ->first();

        if ($otp === null) {
            throw new RuntimeException('Không tìm thấy mã OTP xác nhận đặt hàng hợp lệ. Vui lòng bấm gửi lại mã mới.', 422);
        }

        if ($otp->expires_at->isPast()) {
            $otp->update(['is_used' => true]);
            throw new RuntimeException('Mã OTP xác nhận đặt hàng đã hết hạn. Vui lòng yêu cầu gửi lại mã mới.', 422);
        }

        if ($otp->attempt_count >= $otp->max_attempts) {
            $otp->update(['is_used' => true]);
            throw new RuntimeException('Bạn đã nhập sai mã OTP quá số lần quy định. Vui lòng yêu cầu gửi lại mã mới.', 429);
        }

        $khop = str_starts_with((string) $otp->otp_code, '$2y$')
            ? Hash::check($maSach, (string) $otp->otp_code)
            : hash_equals((string) $otp->otp_code, $maSach);

        if (! $khop) {
            $soLanMoi = (int) $otp->attempt_count + 1;
            $capNhat = ['attempt_count' => $soLanMoi];
            if ($soLanMoi >= (int) $otp->max_attempts) {
                $capNhat['is_used'] = true;
            }
            $otp->update($capNhat);
            $conLai = max(0, (int) $otp->max_attempts - $soLanMoi);
            throw new RuntimeException("Mã OTP xác nhận đặt hàng không chính xác. Bạn còn {$conLai} lần thử.", 422);
        }

        return $otp;
    }

    /**
     * Bước 2 xác thực OTP đặt hàng (chạy bên trong DB::transaction đặt hàng, khóa hàng chống trùng lặp và đánh dấu is_used = 1).
     */
    public function danhDauDaDungOtpDatHang(int $otpId, User $user): void
    {
        $otp = EmailOtpVerification::query()
            ->where('id', $otpId)
            ->where('user_id', $user->id)
            ->where('purpose', 'checkout')
            ->where('is_used', false)
            ->lockForUpdate()
            ->first();

        if ($otp === null || $otp->expires_at->isPast()) {
            throw new RuntimeException('Mã OTP xác nhận đặt hàng đã được sử dụng hoặc hết hạn. Vui lòng yêu cầu gửi lại mã mới.', 422);
        }

        $otp->update([
            'is_used' => true,
            'verified_at' => now(),
        ]);
    }

    /**
     * Gửi mã OTP 6 chữ số tới địa chỉ Gmail mới để xác thực thay đổi email tài khoản (purpose = 'change_email').
     *
     * @return array<string, mixed>
     */
    public function guiMaOtpDoiEmail(User $user, string $emailMoi, ?string $ipAddress = null): array
    {
        $emailSach = mb_strtolower(trim($emailMoi));

        if ($emailSach === mb_strtolower(trim((string) $user->email))) {
            throw new RuntimeException('Địa chỉ Gmail mới đang trùng với email hiện tại của bạn.', 422);
        }

        $daTonTai = User::query()
            ->where('email', $emailSach)
            ->where('id', '!=', $user->id)
            ->exists();

        if ($daTonTai) {
            throw new RuntimeException('Địa chỉ Gmail này đã được sử dụng bởi tài khoản khác.', 422);
        }

        $choGiay = (int) config('ktshop.otp.cho_gui_lai_giay', 60);
        $otpGanNhat = EmailOtpVerification::query()
            ->where('user_id', $user->id)
            ->where('email', $emailSach)
            ->where('purpose', 'change_email')
            ->orderByDesc('id')
            ->first();

        if ($otpGanNhat !== null && $otpGanNhat->created_at !== null) {
            $daTroi = (int) $otpGanNhat->created_at->diffInSeconds(now());
            if ($daTroi < $choGiay) {
                $conLai = $choGiay - $daTroi;
                throw new RuntimeException("Vui lòng đợi {$conLai} giây trước khi gửi lại mã OTP.", 429);
            }
        }

        EmailOtpVerification::query()
            ->where('user_id', $user->id)
            ->where('purpose', 'change_email')
            ->where('is_used', false)
            ->update(['is_used' => true]);

        $maOtp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $thoiHanPhut = (int) config('ktshop.otp.thoi_han_phut', 5);
        $cheDoGiaLap = (bool) config('ktshop.che_do_gia_lap', false);

        $otpRecord = EmailOtpVerification::query()->create([
            'user_id' => $user->id,
            'email' => $emailSach,
            'purpose' => 'change_email',
            'otp_code' => Hash::make($maOtp),
            'attempt_count' => 0,
            'max_attempts' => (int) config('ktshop.otp.so_lan_thu_toi_da', 5),
            'expires_at' => now()->addMinutes($thoiHanPhut),
            'is_used' => false,
            'ip_address' => $ipAddress,
        ]);

        $tieuDe = "[KT Shop] Mã xác thực thay đổi địa chỉ Gmail: {$maOtp}";
        $noiDungTomTat = "Mã xác thực thay đổi Gmail tài khoản {$user->full_name} sang {$emailSach} là {$maOtp} (hiệu lực {$thoiHanPhut} phút).";

        $emailLog = EmailNotification::query()->create([
            'user_id' => $user->id,
            'otp_id' => $otpRecord->id,
            'recipient_email' => $emailSach,
            'template_type' => 'otp_change_email',
            'subject' => $tieuDe,
            'body_preview' => mb_substr($noiDungTomTat, 0, 480),
            'status' => 'pending',
        ]);

        $this->guiMailOtpVaCapNhatLog(
            emailLog: $emailLog,
            emailSach: $emailSach,
            tieuDe: $tieuDe,
            maOtp: $maOtp,
            mucDichNhan: 'xác thực thay đổi địa chỉ Gmail tài khoản',
            thoiHanPhut: $thoiHanPhut,
            tenNguoiNhan: $user->full_name ?: 'Quý khách',
            cheDoGiaLap: $cheDoGiaLap
        );

        return [
            'email_moi' => $emailSach,
            'email_che' => $this->cheEmail($emailSach),
            'thoi_han_phut' => $thoiHanPhut,
            'het_han_sau_giay' => $thoiHanPhut * 60,
            'cho_gui_lai_giay' => $choGiay,
            'che_do_gia_lap' => $cheDoGiaLap,
            'ma_otp_test' => $cheDoGiaLap ? $maOtp : null,
        ];
    }

    /**
     * Xác nhận mã OTP 6 chữ số và cập nhật địa chỉ Gmail mới cho tài khoản đang đăng nhập.
     */
    public function xacNhanDoiEmail(User $user, string $emailMoi, string $maOtpNhap): User
    {
        $emailSach = mb_strtolower(trim($emailMoi));
        $maSach = trim($maOtpNhap);

        $otp = EmailOtpVerification::query()
            ->where('user_id', $user->id)
            ->where('email', $emailSach)
            ->where('purpose', 'change_email')
            ->where('is_used', false)
            ->orderByDesc('id')
            ->first();

        if ($otp === null) {
            throw new RuntimeException('Không tìm thấy mã OTP hợp lệ cho địa chỉ Gmail mới này.', 422);
        }

        if ($otp->expires_at->isPast()) {
            $otp->update(['is_used' => true]);
            throw new RuntimeException('Mã OTP đã hết hạn. Vui lòng yêu cầu gửi lại mã mới.', 422);
        }

        if ($otp->attempt_count >= $otp->max_attempts) {
            $otp->update(['is_used' => true]);
            throw new RuntimeException('Bạn đã nhập sai OTP quá số lần quy định. Vui lòng gửi lại mã mới.', 429);
        }

        $khop = str_starts_with((string) $otp->otp_code, '$2y$')
            ? Hash::check($maSach, (string) $otp->otp_code)
            : hash_equals((string) $otp->otp_code, $maSach);

        if (! $khop) {
            $soLanMoi = (int) $otp->attempt_count + 1;
            $capNhat = ['attempt_count' => $soLanMoi];
            if ($soLanMoi >= (int) $otp->max_attempts) {
                $capNhat['is_used'] = true;
            }
            $otp->update($capNhat);
            $conLai = max(0, (int) $otp->max_attempts - $soLanMoi);
            throw new RuntimeException("Mã OTP không chính xác. Bạn còn {$conLai} lần thử.", 422);
        }

        if (User::query()->where('email', $emailSach)->where('id', '!=', $user->id)->exists()) {
            throw new RuntimeException('Địa chỉ Gmail này đã có tài khoản khác sử dụng.', 422);
        }

        $otp->update([
            'is_used' => true,
            'verified_at' => now(),
        ]);

        $user->update([
            'email' => $emailSach,
            'email_verified_at' => now(),
        ]);

        return $user->refresh();
    }

    /**
     * Gửi email HTML xác nhận đơn hàng / thanh toán PayOS / cập nhật trạng thái và ghi log email_notifications.
     */
    public function guiEmailXacNhanDonHang(
        Order $donHang,
        string $templateType = 'order_confirmed',
        ?string $ghiChuBoSung = null
    ): bool {
        $donHang->loadMissing([
            'user:id,full_name,email,phone',
            'coupon:id,code,name',
            'items.variant.product:id,name,warranty_months',
            'latestPayment',
            'payments',
        ]);

        $emailNguoiNhan = trim((string) ($donHang->user?->email ?? ''));
        if ($emailNguoiNhan === '') {
            return false;
        }

        $mail = new ThongBaoDonHangMail(
            donHang: $donHang,
            loaiThongBao: $templateType,
            ghiChuBoSung: $ghiChuBoSung,
        );

        $tieuDe = $mail->tieuDeThucTe();
        $noiDungTomTat = sprintf(
            'Đơn hàng #%s (%s) — Tổng thanh toán: %s — Bảo hành tạm: BH-%s',
            $donHang->order_code,
            DinhDangHelper::trangThaiDonHang((string) $donHang->order_status)['nhan'],
            DinhDangHelper::tienVnd($donHang->total_amount),
            $donHang->order_code
        );

        $cheDoGiaLap = (bool) config('ktshop.che_do_gia_lap', false);

        $log = EmailNotification::query()->create([
            'user_id' => $donHang->user_id,
            'order_id' => $donHang->id,
            'recipient_email' => $emailNguoiNhan,
            'template_type' => $templateType,
            'subject' => $tieuDe,
            'body_preview' => mb_substr($noiDungTomTat, 0, 480),
            'status' => 'pending',
        ]);

        try {
            if ($this->daCauHinhSmtpThat()) {
                Mail::to($emailNguoiNhan)->send($mail);
                $log->update([
                    'status' => 'sent',
                    'sent_at' => now(),
                ]);

                return true;
            }

            if ($cheDoGiaLap) {
                $log->update([
                    'status' => 'sent',
                    'sent_at' => now(),
                ]);

                return true;
            }

            $log->update([
                'status' => 'failed',
                'error_message' => 'Chưa cấu hình Gmail SMTP thật (MAIL_USERNAME / MAIL_PASSWORD) trong .env.',
            ]);

            return false;
        } catch (\Throwable $e) {
            $log->update([
                'status' => 'failed',
                'error_message' => mb_substr($e->getMessage(), 0, 500),
            ]);

            return false;
        }
    }

    /**
     * Gửi email HTML Chứng nhận bảo hành điện tử & Mã IMEI 15 số (template_type = 'order_warranty')
     * ngay sau khi xuất kho bán hàng hoặc khi Quản trị viên bấm gửi lại email.
     */
    public function guiEmailChungNhanBaoHanh(Order $donHang, ?Collection $danhSachImei = null): bool
    {
        $donHang->loadMissing([
            'user:id,full_name,email,phone',
            'items.variant.product:id,name,warranty_months',
            'items.exportReceiptItems.exportImeis.imei.variant.product:id,name,warranty_months',
            'exportReceipts.items.exportImeis.imei.variant.product:id,name,warranty_months',
        ]);

        $emailNguoiNhan = trim((string) ($donHang->user?->email ?? ''));
        if ($emailNguoiNhan === '') {
            return false;
        }

        $mail = new ChungNhanBaoHanhMail(
            donHang: $donHang,
            danhSachImei: $danhSachImei,
        );

        $thietBiList = $mail->danhSachThietBi();
        if ($thietBiList === []) {
            return false;
        }

        $tieuDe = $mail->tieuDeThucTe();
        $danhSachMaImei = implode(', ', array_slice(array_column($thietBiList, 'imei'), 0, 5));
        $noiDungTomTat = sprintf(
            'Kích hoạt bảo hành điện tử cho đơn #%s (%d thiết bị) — IMEI: %s',
            $donHang->order_code,
            count($thietBiList),
            $danhSachMaImei
        );

        $cheDoGiaLap = (bool) config('ktshop.che_do_gia_lap', false);

        $log = EmailNotification::query()->create([
            'user_id' => $donHang->user_id,
            'order_id' => $donHang->id,
            'recipient_email' => $emailNguoiNhan,
            'template_type' => 'order_warranty',
            'subject' => $tieuDe,
            'body_preview' => mb_substr($noiDungTomTat, 0, 480),
            'status' => 'pending',
        ]);

        try {
            if ($this->daCauHinhSmtpThat()) {
                Mail::to($emailNguoiNhan)->send($mail);
                $log->update([
                    'status' => 'sent',
                    'sent_at' => now(),
                ]);

                return true;
            }

            if ($cheDoGiaLap) {
                $log->update([
                    'status' => 'sent',
                    'sent_at' => now(),
                ]);

                return true;
            }

            $log->update([
                'status' => 'failed',
                'error_message' => 'Chưa cấu hình Gmail SMTP thật (MAIL_USERNAME / MAIL_PASSWORD) trong .env.',
            ]);

            return false;
        } catch (\Throwable $e) {
            $log->update([
                'status' => 'failed',
                'error_message' => mb_substr($e->getMessage(), 0, 500),
            ]);

            return false;
        }
    }

    /**
     * Hàm tương thích ngược: tự nạp Order theo $orderId và gửi qua mẫu HTML ThongBaoDonHangMail mới.
     */
    public function guiEmailDonHang(
        string $emailNguoiNhan,
        string $templateType,
        string $tieuDe,
        string $noiDung,
        int|string|null $userId = null,
        int|string|null $orderId = null,
        ?string $maDonHang = null,
        ?string $tongTienHienThi = null,
        ?string $duongDanDonHang = null
    ): void {
        if ($orderId !== null) {
            $order = Order::query()->find((int) $orderId);
            if ($order !== null) {
                $this->guiEmailXacNhanDonHang($order, $templateType, $noiDung !== '' ? $noiDung : null);

                return;
            }
        }

        EmailNotification::query()->create([
            'user_id' => $userId !== null ? (int) $userId : null,
            'order_id' => $orderId !== null ? (int) $orderId : null,
            'recipient_email' => $emailNguoiNhan,
            'template_type' => $templateType,
            'subject' => $tieuDe,
            'body_preview' => mb_substr($noiDung, 0, 480),
            'status' => 'failed',
            'error_message' => 'Không tìm thấy đơn hàng tương ứng để kết xuất mẫu email HTML.',
        ]);
    }

    /**
     * Gửi email OTP qua SMTP thật (hoặc giả lập nếu bật CHE_DO_GIA_LAP=true) và cập nhật bảng email_notifications.
     */
    private function guiMailOtpVaCapNhatLog(
        EmailNotification $emailLog,
        string $emailSach,
        string $tieuDe,
        string $maOtp,
        string $mucDichNhan,
        int $thoiHanPhut,
        string $tenNguoiNhan,
        bool $cheDoGiaLap
    ): void {
        try {
            if ($this->daCauHinhSmtpThat()) {
                Mail::to($emailSach)->send(new GuiMaOtpMail(
                    tieuDeEmail: $tieuDe,
                    maOtp: $maOtp,
                    mucDichNhan: $mucDichNhan,
                    thoiHanPhut: $thoiHanPhut,
                    tenNguoiNhan: $tenNguoiNhan,
                ));
                $emailLog->update([
                    'status' => 'sent',
                    'sent_at' => now(),
                ]);
            } elseif ($cheDoGiaLap) {
                $emailLog->update([
                    'status' => 'sent',
                    'sent_at' => now(),
                ]);
            } else {
                $emailLog->update([
                    'status' => 'failed',
                    'error_message' => 'Chưa cấu hình MAIL_MAILER=smtp, MAIL_USERNAME và MAIL_PASSWORD (App Password 16 ký tự) trong tệp .env.',
                ]);
                throw new RuntimeException('Hệ thống chưa cấu hình Gmail SMTP thật (MAIL_USERNAME / MAIL_PASSWORD 16 ký tự trong .env).', 500);
            }
        } catch (RuntimeException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $emailLog->update([
                'status' => 'failed',
                'error_message' => mb_substr($e->getMessage(), 0, 500),
            ]);
            if (! $cheDoGiaLap) {
                throw new RuntimeException('Không thể gửi email OTP qua Gmail SMTP. Vui lòng kiểm tra lại cấu hình App Password Gmail trong .env.', 500);
            }
        }
    }
}
