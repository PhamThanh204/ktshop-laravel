<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Helpers\DinhDangHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\DatHangRequest;
use App\Http\Resources\DonHangResource;
use App\Models\Order;
use App\Services\DatHangService;
use App\Services\GioHangService;
use App\Services\KhuyenMaiService;
use App\Services\XacThucOtpService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class KhuyenMaiDonHangApiController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly KhuyenMaiService $khuyenMaiService,
        private readonly GioHangService $gioHangService,
        private readonly DatHangService $datHangService,
        private readonly XacThucOtpService $otpService,
    ) {}

    /**
     * POST /api/v1/khuyen-mai/kiem-tra
     */
    public function kiemTraMaGiamGia(Request $request): JsonResponse
    {
        $duLieu = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'subtotal' => ['nullable', 'numeric', 'min:0'],
        ], [
            'code.required' => 'Vui lòng nhập mã khuyến mãi.',
        ]);

        $user = $request->user();
        $tamTinh = isset($duLieu['subtotal']) ? (float) $duLieu['subtotal'] : 0.0;

        if ($tamTinh <= 0 && $user !== null) {
            $gioHang = $this->gioHangService->layGioHang($user);
            $tamTinh = (float) $gioHang['tam_tinh'];
        }

        try {
            $kq = $this->khuyenMaiService->kiemTraDieuKienMaGiamGia(
                (string) $duLieu['code'],
                $tamTinh,
                $user?->id
            );

            $mienPhiTu = (float) config('ktshop.mien_phi_van_chuyen_tu', 2000000);
            $phiVanChuyen = $tamTinh >= $mienPhiTu ? 0.0 : (float) config('ktshop.phi_van_chuyen_mac_dinh', 30000);
            $tongCuoi = max(0.0, $tamTinh - $kq['so_tien_giam'] + $phiVanChuyen);

            return $this->phanHoiThanhCong(
                duLieu: [
                    'ma_code' => $kq['ma_code'],
                    'ten' => $kq['ten'],
                    'loai_giam' => $kq['loai_giam'],
                    'gia_tri_giam' => $kq['gia_tri_giam'],
                    'so_tien_giam' => $kq['so_tien_giam'],
                    'so_tien_giam_hien_thi' => DinhDangHelper::tienVnd($kq['so_tien_giam']),
                    'phi_van_chuyen' => $phiVanChuyen,
                    'tong_thanh_toan' => $tongCuoi,
                    'tong_thanh_toan_hien_thi' => DinhDangHelper::tienVnd($tongCuoi),
                ],
                thongBao: "Áp dụng mã {$kq['ma_code']} thành công! Giảm ".DinhDangHelper::tienVnd($kq['so_tien_giam']).'.'
            );
        } catch (RuntimeException $e) {
            return $this->phanHoiLoi($e->getMessage(), $e->getCode() ?: 422);
        }
    }

    /**
     * POST /api/v1/don-hang/gui-otp-xac-nhan
     */
    public function guiOtpXacNhan(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return $this->phanHoiLoi('Vui lòng đăng nhập để nhận mã xác thực đặt hàng.', 401);
        }

        $gioHang = $this->gioHangService->layGioHang($user);
        if ($gioHang['items']->isEmpty()) {
            return $this->phanHoiLoi('Giỏ hàng của bạn đang trống. Vui lòng thêm sản phẩm trước khi xác nhận đặt hàng.', 422);
        }

        try {
            $ketQua = $this->otpService->guiMaOtpDatHang($user, $request->ip());

            return $this->phanHoiThanhCong(
                duLieu: $ketQua,
                thongBao: "Mã OTP 6 chữ số xác nhận đặt hàng đã được gửi tới {$ketQua['email_che']}."
            );
        } catch (RuntimeException $e) {
            return $this->phanHoiLoi($e->getMessage(), $e->getCode() ?: 422);
        }
    }

    /**
     * POST /api/v1/don-hang/dat-hang
     */
    public function datHang(DatHangRequest $request): JsonResponse
    {
        $otpDuLieu = $request->validate([
            'otp_code' => ['required', 'digits:6'],
        ], [
            'otp_code.required' => 'Vui lòng nhập mã xác thực OTP 6 chữ số đã gửi về email để hoàn tất đặt hàng.',
            'otp_code.digits' => 'Mã xác thực OTP phải gồm đúng 6 chữ số.',
        ]);

        try {
            $payload = array_merge($request->validated(), $otpDuLieu);
            $ketQua = $this->datHangService->datHang($request->user(), $payload);

            return $this->phanHoiThanhCong(
                duLieu: [
                    'don_hang' => (new DonHangResource($ketQua['order']))->resolve(),
                    'redirect_url' => $ketQua['redirect_url'],
                    'payos_qr' => $ketQua['payment']?->qr_code,
                    'checkout_url' => $ketQua['payment']?->checkout_url,
                ],
                thongBao: 'Đặt hàng thành công! Mã đơn hàng: '.$ketQua['order']->order_code,
                maTrangThai: 201
            );
        } catch (RuntimeException $e) {
            return $this->phanHoiLoi($e->getMessage(), $e->getCode() ?: 422);
        }
    }

    /**
     * POST /api/v1/don-hang/{id}/huy
     */
    public function huyDon(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return $this->phanHoiLoi('Vui lòng đăng nhập để hủy đơn hàng.', 401);
        }

        $order = Order::query()
            ->where('id', $id)
            ->when(! $user->laQuanTri(), static fn ($q) => $q->where('user_id', $user->id))
            ->firstOrFail();

        $lyDo = (string) $request->input('reason', $request->input('ly_do', 'Khách hàng yêu cầu hủy đơn'));

        try {
            $donMoi = $this->datHangService->huyDonHang($order, $user, $lyDo);

            return $this->phanHoiThanhCong(
                duLieu: (new DonHangResource($donMoi))->resolve(),
                thongBao: "Đã hủy đơn hàng {$donMoi->order_code} thành công."
            );
        } catch (RuntimeException $e) {
            return $this->phanHoiLoi($e->getMessage(), $e->getCode() ?: 422);
        }
    }
}
