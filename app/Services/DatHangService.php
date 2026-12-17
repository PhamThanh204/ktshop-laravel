<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\DinhDangHelper;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DatHangService
{
    public function __construct(
        private readonly GioHangService $gioHangService,
        private readonly KhuyenMaiService $khuyenMaiService,
        private readonly ThanhToanPayOSService $payOSService,
        private readonly XacThucOtpService $otpService,
        private readonly CacheService $cacheService,
    ) {}

    /**
     * Đặt hàng trọn luồng trong 1 DB::transaction (hỗ trợ cả COD & payOS).
     *
     * @param  array<string, mixed>  $duLieu
     * @return array<string, mixed>
     */
    public function datHang(User $user, array $duLieu): array
    {
        $gioHang = $this->gioHangService->layGioHang($user);
        $items = $gioHang['items'];

        if ($items->isEmpty()) {
            throw new RuntimeException('Giỏ hàng của bạn đang trống. Vui lòng thêm sản phẩm trước khi đặt hàng.', 422);
        }

        $phuongThuc = (string) ($duLieu['payment_method'] ?? 'cod');
        if (! in_array($phuongThuc, ['cod', 'payos', 'bank_transfer'], true)) {
            throw new RuntimeException('Phương thức thanh toán không được hỗ trợ.', 422);
        }

        // Bước 1: Kiểm tra OTP xác thực mua sắm (lưu số lần nhập sai bền vững nếu không khớp)
        $maOtp = trim((string) ($duLieu['otp_code'] ?? ''));
        $otpHopLe = $this->otpService->kiemTraMaOtpDatHang($user, $maOtp);

        $ketQua = DB::transaction(function () use ($user, $items, $duLieu, $phuongThuc, $otpHopLe): array {
            // Bước 2: Khóa & đánh dấu OTP đã sử dụng (is_used = 1) trong cùng DB::transaction đặt hàng
            $this->otpService->danhDauDaDungOtpDatHang((int) $otpHopLe->id, $user);

            $tamTinh = 0.0;
            $dongDonHang = [];

            // Kiểm tra tồn kho thực tế và khóa đọc biến thể an toàn
            foreach ($items as $cartItem) {
                $variant = ProductVariant::query()
                    ->with('product:id,name,status')
                    ->lockForUpdate()
                    ->find($cartItem->variant_id);

                if ($variant === null || $variant->status !== 'active' || $variant->product?->status !== 'active') {
                    throw new RuntimeException('Một sản phẩm trong giỏ hàng đã ngừng kinh doanh.', 422);
                }

                if ($variant->stock_quantity < $cartItem->quantity) {
                    throw new RuntimeException("Sản phẩm {$variant->product->name} ({$variant->variant_name}) chỉ còn {$variant->stock_quantity} máy trong kho.", 422);
                }

                $thanhTien = (float) $variant->sale_price * $cartItem->quantity;
                $tamTinh += $thanhTien;

                $dongDonHang[] = [
                    'variant' => $variant,
                    'quantity' => $cartItem->quantity,
                    'unit_price' => (float) $variant->sale_price,
                    'unit_cost' => (float) $variant->cost_price,
                    'line_total' => $thanhTien,
                ];
            }

            // Áp mã khuyến mãi nếu có
            $coupon = null;
            $soTienGiam = 0.0;
            $maCode = trim((string) ($duLieu['coupon_code'] ?? ''));
            if ($maCode !== '') {
                $kqKm = $this->khuyenMaiService->kiemTraDieuKienMaGiamGia($maCode, $tamTinh, (int) $user->id);
                /** @var Coupon $coupon */
                $coupon = $kqKm['coupon'];
                $soTienGiam = (float) $kqKm['so_tien_giam'];
            }

            $mienPhiTu = (float) config('ktshop.mien_phi_van_chuyen_tu', 2000000);
            $phiMacDinh = (float) config('ktshop.phi_van_chuyen_mac_dinh', 30000);
            $phiVanChuyen = $tamTinh >= $mienPhiTu ? 0.0 : $phiMacDinh;
            $tongThanhToan = max(0.0, $tamTinh - $soTienGiam + $phiVanChuyen);

            $maDon = 'KT'.date('ymd').strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

            $order = Order::query()->create([
                'order_code' => $maDon,
                'user_id' => $user->id,
                'coupon_id' => $coupon?->id,
                'recipient_name' => trim((string) $duLieu['recipient_name']),
                'recipient_phone' => trim((string) $duLieu['recipient_phone']),
                'shipping_address' => trim((string) $duLieu['shipping_address']),
                'note' => isset($duLieu['note']) ? trim((string) $duLieu['note']) : null,
                'subtotal' => $tamTinh,
                'discount_amount' => $soTienGiam,
                'shipping_fee' => $phiVanChuyen,
                'total_amount' => $tongThanhToan,
                'order_status' => 'pending',
                'payment_method' => $phuongThuc,
                'payment_status' => $phuongThuc === 'payos' ? 'pending' : 'unpaid',
                'ordered_at' => now(),
            ]);

            foreach ($dongDonHang as $dong) {
                /** @var ProductVariant $v */
                $v = $dong['variant'];
                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'variant_id' => $v->id,
                    'product_name' => $v->product->name,
                    'variant_name' => $v->variant_name,
                    'sku' => $v->sku,
                    'quantity' => $dong['quantity'],
                    'unit_price' => $dong['unit_price'],
                    'unit_cost' => $dong['unit_cost'],
                    'line_total' => $dong['line_total'],
                ]);
            }

            if ($coupon !== null && $soTienGiam > 0) {
                CouponUsage::query()->create([
                    'coupon_id' => $coupon->id,
                    'user_id' => $user->id,
                    'order_id' => $order->id,
                    'discount_amount' => $soTienGiam,
                    'used_at' => now(),
                ]);
                $coupon->increment('used_count');
            }

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'old_status' => null,
                'new_status' => 'pending',
                'note' => 'Khách hàng đặt đơn trực tuyến qua KT Shop ('.DinhDangHelper::phuongThucThanhToan($phuongThuc).').',
                'changed_by' => $user->id,
            ]);

            $payment = null;
            if ($phuongThuc === 'payos') {
                $payment = $this->payOSService->taoGiaoDichPayOS($order);
            } else {
                $payment = Payment::query()->create([
                    'order_id' => $order->id,
                    'payment_method' => $phuongThuc,
                    'amount' => $tongThanhToan,
                    'status' => 'pending',
                ]);
            }

            $this->gioHangService->xoaSachGio($user);

            return [
                'order' => $order->load(['items', 'latestPayment']),
                'payment' => $payment,
            ];
        });

        /** @var Order $order */
        $order = $ketQua['order'];

        $this->otpService->guiEmailXacNhanDonHang($order, 'order_confirmed');

        $this->cacheService->xoaCacheThongKe();

        return [
            'order' => $order,
            'payment' => $ketQua['payment'],
            'redirect_url' => $phuongThuc === 'payos'
                ? url("/thanh-toan/payos/{$order->order_code}")
                : url("/don-hang/{$order->order_code}"),
        ];
    }

    /**
     * Hủy đơn hàng (chỉ cho phép khi đang chờ xác nhận hoặc đã xác nhận chưa giao).
     */
    public function huyDonHang(Order $order, ?User $nguoiThaoTac, string $lyDo): Order
    {
        if (! in_array($order->order_status, ['pending', 'confirmed'], true)) {
            throw new RuntimeException('Đơn hàng đã chuyển sang giai đoạn đóng gói hoặc giao hàng nên không thể tự hủy.', 422);
        }

        return DB::transaction(function () use ($order, $nguoiThaoTac, $lyDo): Order {
            $oldStatus = $order->order_status;

            $order->update([
                'order_status' => 'cancelled',
                'cancelled_at' => now(),
                'cancel_reason' => trim($lyDo) !== '' ? trim($lyDo) : 'Khách hàng yêu cầu hủy đơn',
                'payment_status' => $order->payment_status === 'paid' ? 'refunded' : 'cancelled',
            ]);

            Payment::query()
                ->where('order_id', $order->id)
                ->where('status', 'pending')
                ->update(['status' => 'cancelled']);

            if ($order->coupon_id !== null) {
                $deleted = CouponUsage::query()
                    ->where('order_id', $order->id)
                    ->where('coupon_id', $order->coupon_id)
                    ->delete();
                if ($deleted > 0) {
                    Coupon::query()
                        ->where('id', $order->coupon_id)
                        ->where('used_count', '>', 0)
                        ->decrement('used_count');
                }
            }

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'old_status' => $oldStatus,
                'new_status' => 'cancelled',
                'note' => 'Hủy đơn hàng: '.($lyDo !== '' ? $lyDo : 'Theo yêu cầu'),
                'changed_by' => $nguoiThaoTac?->id,
            ]);

            $this->cacheService->xoaCacheThongKe();

            return $order->refresh();
        });
    }

    /**
     * Quản trị viên cập nhật trạng thái đơn hàng & ghi lịch sử + gửi email thông báo.
     */
    public function capNhatTrangThaiDonHang(Order $order, string $trangThaiMoi, ?string $ghiChu, User $quanTri): Order
    {
        $hopLe = ['pending', 'confirmed', 'packing', 'shipping', 'delivered', 'cancelled', 'returned'];
        if (! in_array($trangThaiMoi, $hopLe, true)) {
            throw new RuntimeException('Trạng thái đơn hàng không hợp lệ.', 422);
        }

        if ($trangThaiMoi === 'cancelled') {
            return $this->huyDonHang($order, $quanTri, $ghiChu ?: 'Quản trị viên hủy đơn hàng');
        }

        $oldStatus = $order->order_status;
        $capNhat = ['order_status' => $trangThaiMoi];

        if ($trangThaiMoi === 'confirmed' && $order->confirmed_at === null) {
            $capNhat['confirmed_at'] = now();
        }
        if ($trangThaiMoi === 'shipping' && $order->shipped_at === null) {
            $capNhat['shipped_at'] = now();
        }
        if ($trangThaiMoi === 'delivered') {
            $capNhat['delivered_at'] = now();
            if ($order->payment_method === 'cod' && $order->payment_status !== 'paid') {
                $capNhat['payment_status'] = 'paid';
            }
        }

        DB::transaction(function () use ($order, $oldStatus, $trangThaiMoi, $capNhat, $ghiChu, $quanTri): void {
            $order->update($capNhat);

            if ($trangThaiMoi === 'delivered' && $order->payment_method === 'cod') {
                Payment::query()
                    ->where('order_id', $order->id)
                    ->where('status', 'pending')
                    ->update(['status' => 'success', 'paid_at' => now()]);
            }

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'old_status' => $oldStatus,
                'new_status' => $trangThaiMoi,
                'note' => $ghiChu ?: ('Cập nhật trạng thái sang '.DinhDangHelper::trangThaiDonHang($trangThaiMoi)['nhan']),
                'changed_by' => $quanTri->id,
            ]);
        });

        $order->loadMissing('user');
        if ($order->user !== null) {
            $this->otpService->guiEmailXacNhanDonHang($order, 'order_status', $ghiChu ?: null);
        }

        $this->cacheService->xoaCacheThongKe();

        return $order->refresh();
    }
}
