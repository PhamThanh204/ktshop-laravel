<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\Payment;
use App\Models\UserAddress;
use App\Services\GioHangService;
use App\Services\ThanhToanPayOSService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ThanhToanController extends Controller
{
    public function __construct(
        private readonly GioHangService $gioHangService,
        private readonly ThanhToanPayOSService $payOSService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $gioHang = $this->gioHangService->layGioHang($user);

        if ($gioHang['items']->isEmpty()) {
            return redirect('/gio-hang')->with('loi', 'Giỏ hàng đang trống. Vui lòng chọn sản phẩm trước khi thanh toán.');
        }

        $diaChiList = UserAddress::query()
            ->where('user_id', $user->id)
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get();

        $maGiamGia = Coupon::query()
            ->where('is_active', true)
            ->where('start_at', '<=', now())
            ->where('end_at', '>=', now())
            ->orderBy('min_order_amount')
            ->get();

        return view('thanh_toan.index', [
            'gioHang' => $gioHang,
            'diaChiList' => $diaChiList,
            'maGiamGia' => $maGiamGia,
        ]);
    }

    public function payos(Request $request, string $maDon): View|RedirectResponse
    {
        $user = $request->user();
        $order = Order::query()
            ->where('order_code', $maDon)
            ->with(['items', 'latestPayment'])
            ->firstOrFail();

        if ($user !== null && ! $user->laQuanTri() && (int) $order->user_id !== (int) $user->id) {
            abort(403, 'Bạn không có quyền truy cập trang thanh toán này.');
        }

        if ($order->payment_status === 'paid') {
            return redirect("/don-hang/{$order->order_code}")
                ->with('thanh_cong', 'Đơn hàng này đã thanh toán thành công.');
        }

        $loiKhoiTaoPayOS = null;
        $payment = $order->latestPayment;
        if ($payment === null || $payment->payment_method !== 'payos') {
            try {
                $payment = $this->payOSService->taoGiaoDichPayOS($order);
            } catch (RuntimeException $e) {
                $loiKhoiTaoPayOS = $e->getMessage();
            }
        }

        $conLaiGiay = ($payment !== null && $payment->expires_at !== null && $payment->expires_at->isFuture())
            ? (int) now()->diffInSeconds($payment->expires_at)
            : 900;

        $thongTinChuyenKhoan = $payment !== null
            ? $this->payOSService->layThongTinChuyenKhoan($payment, $order)
            : null;

        return view('thanh_toan.payos', [
            'order' => $order,
            'payment' => $payment,
            'conLaiGiay' => $conLaiGiay,
            'thongTinChuyenKhoan' => $thongTinChuyenKhoan,
            'daCauHinhPayOSThat' => $this->payOSService->daCauHinhPayOSThat(),
            'cheDoGiaLap' => (bool) config('ktshop.che_do_gia_lap', false),
            'loiKhoiTaoPayOS' => $loiKhoiTaoPayOS,
        ]);
    }

    /**
     * Điểm quay về khi khách thanh toán xong trên trang PayOS (PAYOS_RETURN_URL).
     */
    public function ketQua(Request $request): RedirectResponse
    {
        $order = $this->timDonTuCallback($request);
        if ($order === null) {
            return redirect('/don-hang')->with('thanh_cong', 'Đang kiểm tra kết quả thanh toán của bạn.');
        }

        $daThanhToan = $this->payOSService->dongBoTrangThaiTuPayOS($order);
        if ($daThanhToan || $order->refresh()->payment_status === 'paid') {
            return redirect("/don-hang/{$order->order_code}")
                ->with('thanh_cong', "Thanh toán VietQR PayOS cho đơn {$order->order_code} thành công.");
        }

        return redirect("/thanh-toan/payos/{$order->order_code}")
            ->with('thanh_cong', 'Hệ thống đang tiếp tục xác nhận giao dịch chuyển khoản của bạn.');
    }

    /**
     * Điểm quay về khi khách hủy thanh toán trên trang PayOS (PAYOS_CANCEL_URL).
     */
    public function huy(Request $request): RedirectResponse
    {
        $order = $this->timDonTuCallback($request);
        if ($order !== null) {
            return redirect("/don-hang/{$order->order_code}")
                ->with('loi', "Giao dịch thanh toán PayOS cho đơn {$order->order_code} chưa được hoàn tất. Bạn có thể thanh toán lại bất cứ lúc nào.");
        }

        return redirect('/don-hang')->with('loi', 'Giao dịch thanh toán PayOS đã bị hủy.');
    }

    private function timDonTuCallback(Request $request): ?Order
    {
        $maDon = trim((string) $request->query('order_code', ''));
        if ($maDon !== '') {
            return Order::query()->where('order_code', $maDon)->with('latestPayment')->first();
        }

        $payosCode = (int) $request->query('orderCode', 0);
        if ($payosCode > 0) {
            $payment = Payment::query()->where('payos_order_code', $payosCode)->with('order.latestPayment')->first();

            return $payment?->order;
        }

        return null;
    }
}
