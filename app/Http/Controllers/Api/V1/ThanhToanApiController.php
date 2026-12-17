<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Helpers\DinhDangHelper;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\ThanhToanPayOSService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class ThanhToanApiController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly ThanhToanPayOSService $payOSService,
    ) {}

    /**
     * GET /api/v1/thanh-toan/trang-thai/{maDon}
     * Chủ động đồng bộ realtime với API PayOS v2 nếu đơn vẫn pending (chạy realtime cả trên Localhost).
     */
    public function trangThai(Request $request, string $maDon): JsonResponse
    {
        $order = Order::query()
            ->where('order_code', $maDon)
            ->with('latestPayment')
            ->firstOrFail();

        $user = $request->user();
        if ($user !== null && ! $user->laQuanTri() && (int) $order->user_id !== (int) $user->id) {
            return $this->phanHoiLoi('Bạn không có quyền xem trạng thái thanh toán đơn hàng này.', 403);
        }

        if ($order->payment_status !== 'paid') {
            $this->payOSService->dongBoTrangThaiTuPayOS($order);
            $order->refresh()->load('latestPayment');
        }

        $payment = $order->latestPayment;
        $conLaiGiay = 0;
        if ($payment !== null && $payment->expires_at !== null && $payment->expires_at->isFuture()) {
            $conLaiGiay = (int) now()->diffInSeconds($payment->expires_at);
        }

        return $this->phanHoiThanhCong(
            duLieu: [
                'ma_don_hang' => $order->order_code,
                'order_status' => $order->order_status,
                'order_status_nhan' => DinhDangHelper::trangThaiDonHang($order->order_status)['nhan'],
                'payment_status' => $order->payment_status,
                'payment_status_nhan' => DinhDangHelper::trangThaiThanhToan($order->payment_status)['nhan'],
                'da_thanh_toan' => $order->payment_status === 'paid',
                'so_tien' => (float) $order->total_amount,
                'so_tien_hien_thi' => DinhDangHelper::tienVnd($order->total_amount),
                'con_lai_giay' => $conLaiGiay,
                'paid_at' => $payment?->paid_at?->format('d/m/Y H:i:s'),
                'redirect_url' => url("/don-hang/{$order->order_code}"),
            ],
            thongBao: 'Lấy trạng thái thanh toán thành công.'
        );
    }

    /**
     * POST /api/v1/webhook/payos (xác thực chữ ký HMAC-SHA256)
     */
    public function webhookPayOS(Request $request): JsonResponse
    {
        try {
            $ketQua = $this->payOSService->xuLyWebhookPayOS($request->all());

            return $this->phanHoiThanhCong(
                duLieu: $ketQua,
                thongBao: 'Xử lý Webhook PayOS thành công.'
            );
        } catch (RuntimeException $e) {
            return $this->phanHoiLoi($e->getMessage(), $e->getCode() ?: 400);
        }
    }

    /**
     * POST /api/v1/thanh-toan/gia-lap-payos (chỉ hoạt động khi CHE_DO_GIA_LAP=true)
     */
    public function giaLapPayOS(Request $request): JsonResponse
    {
        $duLieu = $request->validate([
            'order_code' => ['required', 'string', 'exists:orders,order_code'],
        ], [
            'order_code.required' => 'Thiếu mã đơn hàng cần giả lập thanh toán.',
            'order_code.exists' => 'Không tìm thấy mã đơn hàng.',
        ]);

        try {
            $ketQua = $this->payOSService->giaLapThanhToanThanhCong((string) $duLieu['order_code']);

            return $this->phanHoiThanhCong(
                duLieu: $ketQua,
                thongBao: 'Giả lập thanh toán PayOS thành công. Đơn hàng đã được xác nhận.'
            );
        } catch (RuntimeException $e) {
            return $this->phanHoiLoi($e->getMessage(), $e->getCode() ?: 403);
        }
    }
}
