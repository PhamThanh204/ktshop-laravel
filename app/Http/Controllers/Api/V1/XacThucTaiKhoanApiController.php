<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\DiaChiRequest;
use App\Http\Requests\GuiOtpRequest;
use App\Models\User;
use App\Models\UserAddress;
use App\Repositories\SoSanhRepository;
use App\Services\GioHangService;
use App\Services\XacThucOtpService;
use App\Services\YeuThichVaGoiYService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class XacThucTaiKhoanApiController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly XacThucOtpService $otpService,
        private readonly YeuThichVaGoiYService $yeuThichGoiYService,
        private readonly SoSanhRepository $soSanhRepo,
        private readonly GioHangService $gioHangService,
    ) {}

    /**
     * POST /api/v1/xac-thuc/gui-otp
     */
    public function guiOtp(GuiOtpRequest $request): JsonResponse
    {
        $purpose = (string) $request->validated('purpose');
        if ($purpose === 'login') {
            return $this->phanHoiLoi(XacThucOtpService::THONG_BAO_NGUNG_OTP_DANG_NHAP, 410);
        }

        try {
            $ketQua = $this->otpService->guiMaOtp(
                (string) $request->validated('email'),
                $purpose,
                $request->ip()
            );

            return $this->phanHoiThanhCong(
                duLieu: $ketQua,
                thongBao: 'Mã OTP 6 số đã được gửi tới email của bạn.'
            );
        } catch (RuntimeException $e) {
            return $this->phanHoiLoi($e->getMessage(), $e->getCode() ?: 422);
        }
    }

    /**
     * POST /api/v1/xac-thuc/xac-nhan-otp
     */
    public function xacNhanOtp(Request $request): JsonResponse
    {
        if ((string) $request->input('purpose') === 'login') {
            return $this->phanHoiLoi(XacThucOtpService::THONG_BAO_NGUNG_OTP_DANG_NHAP, 410);
        }

        $duLieu = $request->validate([
            'email' => ['required', 'email'],
            'purpose' => ['required', 'in:register,reset_password'],
            'otp_code' => ['required', 'digits:6'],
            'full_name' => ['required_if:purpose,register', 'nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
        ], [
            'email.required' => 'Vui lòng nhập email.',
            'purpose.in' => 'Mục đích xác thực OTP không hợp lệ.',
            'otp_code.required' => 'Vui lòng nhập đủ 6 chữ số OTP.',
            'otp_code.digits' => 'Mã OTP phải gồm đúng 6 chữ số.',
            'full_name.required_if' => 'Vui lòng nhập họ tên để hoàn tất đăng ký.',
            'password.required' => 'Vui lòng nhập mật khẩu mới (tối thiểu 6 ký tự).',
            'password.min' => 'Mật khẩu phải từ 6 ký tự trở lên.',
        ]);

        try {
            $this->otpService->xacNhanMaOtp(
                (string) $duLieu['email'],
                (string) $duLieu['purpose'],
                (string) $duLieu['otp_code']
            );

            $email = mb_strtolower(trim((string) $duLieu['email']));
            $purpose = (string) $duLieu['purpose'];

            if ($purpose === 'register') {
                $user = User::query()->create([
                    'role' => 'customer',
                    'full_name' => trim((string) $duLieu['full_name']),
                    'email' => $email,
                    'phone' => ! empty($duLieu['phone']) ? trim((string) $duLieu['phone']) : null,
                    'password_hash' => Hash::make((string) $duLieu['password']),
                    'status' => 'active',
                    'email_verified_at' => now(),
                    'otp_login_enabled' => false,
                    'last_login_at' => now(),
                ]);

                $sessionId = $request->hasSession() ? $request->session()->getId() : '';
                $this->yeuThichGoiYService->gopKhiDangNhap($user, $request);
                if ($sessionId !== '') {
                    $this->soSanhRepo->layHoacTaoPhienSoSanh((int) $user->id, $sessionId);
                }
                $this->gioHangService->layGioHang($user);

                Auth::login($user);
                $request->session()->regenerate();

                return $this->phanHoiThanhCong(
                    duLieu: [
                        'redirect_url' => url('/'),
                        'nguoi_dung' => [
                            'id' => (int) $user->id,
                            'ho_ten' => $user->full_name,
                            'email' => $user->email,
                            'vai_tro' => $user->role,
                        ],
                    ],
                    thongBao: 'Đăng ký tài khoản thành công! Chào mừng bạn đến với KT Shop.',
                    maTrangThai: 201
                );
            }

            $user = User::query()->where('email', $email)->firstOrFail();

            $user->update([
                'password_hash' => Hash::make((string) $duLieu['password']),
            ]);

            return $this->phanHoiThanhCong(
                duLieu: ['redirect_url' => url('/dang-nhap')],
                thongBao: 'Đặt lại mật khẩu thành công! Bạn có thể đăng nhập bằng mật khẩu mới.'
            );
        } catch (RuntimeException $e) {
            return $this->phanHoiLoi($e->getMessage(), $e->getCode() ?: 422);
        }
    }

    /**
     * GET /api/v1/tai-khoan/dia-chi
     */
    public function danhSachDiaChi(Request $request): JsonResponse
    {
        $danhSach = UserAddress::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get()
            ->map(static fn (UserAddress $dc): array => [
                'id' => (int) $dc->id,
                'recipient_name' => $dc->recipient_name,
                'recipient_phone' => $dc->recipient_phone,
                'province' => $dc->province,
                'district' => $dc->district,
                'ward' => $dc->ward,
                'street_address' => $dc->street_address,
                'full_address' => $dc->diaChiDayDu(),
                'is_default' => (bool) $dc->is_default,
            ])
            ->values()
            ->all();

        return $this->phanHoiThanhCong($danhSach, 'Tải sổ địa chỉ thành công.');
    }

    /**
     * POST /api/v1/tai-khoan/dia-chi
     */
    public function themDiaChi(DiaChiRequest $request): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $duLieu = $request->validated();
        $laMacDinh = (bool) ($duLieu['is_default'] ?? false);

        $diaChi = DB::transaction(static function () use ($userId, $duLieu, $laMacDinh): UserAddress {
            $chuaCo = ! UserAddress::query()->where('user_id', $userId)->exists();
            $macDinh = $laMacDinh || $chuaCo;

            if ($macDinh) {
                UserAddress::query()->where('user_id', $userId)->update(['is_default' => false]);
            }

            return UserAddress::query()->create([
                'user_id' => $userId,
                'recipient_name' => trim((string) $duLieu['recipient_name']),
                'recipient_phone' => trim((string) $duLieu['recipient_phone']),
                'province' => trim((string) $duLieu['province']),
                'district' => trim((string) $duLieu['district']),
                'ward' => trim((string) $duLieu['ward']),
                'street_address' => trim((string) $duLieu['street_address']),
                'is_default' => $macDinh,
            ]);
        });

        return $this->phanHoiThanhCong(
            duLieu: [
                'id' => (int) $diaChi->id,
                'recipient_name' => $diaChi->recipient_name,
                'recipient_phone' => $diaChi->recipient_phone,
                'province' => $diaChi->province,
                'district' => $diaChi->district,
                'ward' => $diaChi->ward,
                'street_address' => $diaChi->street_address,
                'full_address' => $diaChi->diaChiDayDu(),
                'is_default' => (bool) $diaChi->is_default,
            ],
            thongBao: 'Đã thêm địa chỉ giao hàng mới.',
            maTrangThai: 201
        );
    }

    /**
     * PUT /api/v1/tai-khoan/dia-chi/{id}
     */
    public function capNhatDiaChi(DiaChiRequest $request, int $id): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $diaChi = UserAddress::query()->where('user_id', $userId)->where('id', $id)->firstOrFail();
        $duLieu = $request->validated();
        $laMacDinh = (bool) ($duLieu['is_default'] ?? $diaChi->is_default);

        DB::transaction(static function () use ($userId, $diaChi, $duLieu, $laMacDinh): void {
            if ($laMacDinh) {
                UserAddress::query()->where('user_id', $userId)->update(['is_default' => false]);
            }

            $diaChi->update([
                'recipient_name' => trim((string) $duLieu['recipient_name']),
                'recipient_phone' => trim((string) $duLieu['recipient_phone']),
                'province' => trim((string) $duLieu['province']),
                'district' => trim((string) $duLieu['district']),
                'ward' => trim((string) $duLieu['ward']),
                'street_address' => trim((string) $duLieu['street_address']),
                'is_default' => $laMacDinh,
            ]);
        });

        $diaChi->refresh();

        return $this->phanHoiThanhCong(
            duLieu: [
                'id' => (int) $diaChi->id,
                'recipient_name' => $diaChi->recipient_name,
                'recipient_phone' => $diaChi->recipient_phone,
                'province' => $diaChi->province,
                'district' => $diaChi->district,
                'ward' => $diaChi->ward,
                'street_address' => $diaChi->street_address,
                'full_address' => $diaChi->diaChiDayDu(),
                'is_default' => (bool) $diaChi->is_default,
            ],
            thongBao: 'Đã cập nhật địa chỉ giao hàng.'
        );
    }

    /**
     * DELETE /api/v1/tai-khoan/dia-chi/{id}
     */
    public function xoaDiaChi(Request $request, int $id): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $diaChi = UserAddress::query()->where('user_id', $userId)->where('id', $id)->firstOrFail();
        $wasDefault = (bool) $diaChi->is_default;
        $diaChi->delete();

        if ($wasDefault) {
            $khac = UserAddress::query()->where('user_id', $userId)->orderByDesc('id')->first();
            $khac?->update(['is_default' => true]);
        }

        return $this->phanHoiThanhCong(null, 'Đã xóa địa chỉ khỏi sổ địa chỉ.');
    }

    /**
     * POST /api/v1/tai-khoan/doi-email/gui-otp
     */
    public function guiOtpDoiEmail(Request $request): JsonResponse
    {
        $duLieu = $request->validate([
            'new_email' => ['required', 'email', 'max:190'],
        ], [
            'new_email.required' => 'Vui lòng nhập địa chỉ Gmail mới.',
            'new_email.email' => 'Địa chỉ Gmail mới không đúng định dạng.',
        ]);

        try {
            $ketQua = $this->otpService->guiMaOtpDoiEmail(
                $request->user(),
                (string) $duLieu['new_email'],
                $request->ip()
            );

            return $this->phanHoiThanhCong(
                duLieu: $ketQua,
                thongBao: 'Đã gửi mã xác thực 6 số tới địa chỉ Gmail mới của bạn.'
            );
        } catch (RuntimeException $e) {
            return $this->phanHoiLoi($e->getMessage(), $e->getCode() ?: 422);
        }
    }

    /**
     * POST /api/v1/tai-khoan/doi-email/xac-nhan
     */
    public function xacNhanDoiEmail(Request $request): JsonResponse
    {
        $duLieu = $request->validate([
            'new_email' => ['required', 'email', 'max:190'],
            'otp_code' => ['required', 'digits:6'],
        ], [
            'new_email.required' => 'Vui lòng nhập địa chỉ Gmail mới.',
            'new_email.email' => 'Địa chỉ Gmail mới không đúng định dạng.',
            'otp_code.required' => 'Vui lòng nhập đủ 6 chữ số OTP.',
            'otp_code.digits' => 'Mã OTP phải gồm đúng 6 chữ số.',
        ]);

        try {
            $user = $this->otpService->xacNhanDoiEmail(
                $request->user(),
                (string) $duLieu['new_email'],
                (string) $duLieu['otp_code']
            );

            return $this->phanHoiThanhCong(
                duLieu: [
                    'email' => $user->email,
                    'email_verified_at' => $user->email_verified_at?->format('d/m/Y H:i'),
                ],
                thongBao: "Đã cập nhật và xác thực địa chỉ Gmail mới: {$user->email}."
            );
        } catch (RuntimeException $e) {
            return $this->phanHoiLoi($e->getMessage(), $e->getCode() ?: 422);
        }
    }
}
