<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\DinhDangHelper;
use App\Models\Coupon;
use App\Models\CouponUsage;
use RuntimeException;

class KhuyenMaiService
{
    /**
     * Kiểm tra đầy đủ điều kiện mã khuyến mãi và tính số tiền giảm thực tế.
     *
     * @return array<string, mixed>
     */
    public function kiemTraDieuKienMaGiamGia(string $maCode, float $tamTinh, ?int $userId = null): array
    {
        $codeSach = mb_strtoupper(trim($maCode));
        if ($codeSach === '') {
            throw new RuntimeException('Vui lòng nhập mã khuyến mãi.', 422);
        }

        $coupon = Coupon::query()->where('code', $codeSach)->first();
        if ($coupon === null) {
            throw new RuntimeException("Mã khuyến mãi \"{$codeSach}\" không tồn tại.", 404);
        }

        if (! $coupon->is_active) {
            throw new RuntimeException('Mã khuyến mãi này hiện đang tạm ngừng áp dụng.', 422);
        }

        $now = now();
        if ($coupon->start_at->isFuture()) {
            throw new RuntimeException('Mã khuyến mãi sẽ bắt đầu có hiệu lực từ '.$coupon->start_at->format('d/m/Y H:i').'.', 422);
        }

        if ($coupon->end_at->isPast()) {
            throw new RuntimeException('Mã khuyến mãi đã hết hạn sử dụng.', 422);
        }

        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            throw new RuntimeException('Mã khuyến mãi đã hết lượt sử dụng.', 422);
        }

        if ($tamTinh < (float) $coupon->min_order_amount) {
            $toiThieu = DinhDangHelper::tienVnd($coupon->min_order_amount);
            throw new RuntimeException("Đơn hàng cần đạt tối thiểu {$toiThieu} để áp dụng mã này.", 422);
        }

        if ($userId !== null && $coupon->usage_limit_per_user > 0) {
            $daDung = CouponUsage::query()
                ->where('coupon_id', $coupon->id)
                ->where('user_id', $userId)
                ->count();

            if ($daDung >= $coupon->usage_limit_per_user) {
                throw new RuntimeException('Bạn đã sử dụng hết lượt áp dụng cho mã khuyến mãi này.', 422);
            }
        }

        $soTienGiam = 0.0;
        if ($coupon->discount_type === 'percentage') {
            $soTienGiam = round($tamTinh * ((float) $coupon->discount_value / 100.0), 0);
            if ($coupon->max_discount_amount !== null && $soTienGiam > (float) $coupon->max_discount_amount) {
                $soTienGiam = (float) $coupon->max_discount_amount;
            }
        } else {
            $soTienGiam = (float) $coupon->discount_value;
        }

        $soTienGiam = min($soTienGiam, $tamTinh);

        return [
            'coupon' => $coupon,
            'ma_code' => $coupon->code,
            'ten' => $coupon->name,
            'loai_giam' => $coupon->discount_type,
            'gia_tri_giam' => (float) $coupon->discount_value,
            'so_tien_giam' => $soTienGiam,
            'thanh_tien_sau_giam' => max(0.0, $tamTinh - $soTienGiam),
        ];
    }
}
