<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DanhGiaService
{
    public function __construct(
        private readonly CacheService $cacheService,
    ) {}

    /**
     * Tạo đánh giá sản phẩm kèm kiểm tra mua hàng thật và cập nhật lại avg_rating + review_count.
     *
     * @param  array<string, mixed>  $duLieu
     */
    public function taoDanhGia(User $user, array $duLieu): ProductReview
    {
        $productId = (int) $duLieu['product_id'];
        $product = Product::query()->findOrFail($productId);

        // Tìm dòng đơn hàng đã giao thành công của khách để đánh dấu "Đã mua tại KT Shop"
        $orderItem = OrderItem::query()
            ->whereHas('order', static fn ($q) => $q->where('user_id', $user->id)->where('order_status', 'delivered'))
            ->whereHas('variant', static fn ($q) => $q->where('product_id', $productId))
            ->whereDoesntHave('review')
            ->orderByDesc('id')
            ->first();

        $hinhAnh = null;
        if (! empty($duLieu['images']) && is_array($duLieu['images'])) {
            $hinhAnh = array_values(array_filter(array_map('strval', $duLieu['images'])));
            if ($hinhAnh === []) {
                $hinhAnh = null;
            }
        }

        $review = DB::transaction(function () use ($user, $product, $orderItem, $duLieu, $hinhAnh): ProductReview {
            $review = ProductReview::query()->create([
                'product_id' => $product->id,
                'variant_id' => $duLieu['variant_id'] ?? $orderItem?->variant_id,
                'user_id' => $user->id,
                'order_item_id' => $orderItem?->id,
                'rating' => (int) $duLieu['rating'],
                'title' => isset($duLieu['title']) ? trim((string) $duLieu['title']) : null,
                'comment' => trim((string) $duLieu['comment']),
                'images_json' => $hinhAnh,
                'is_verified_purchase' => $orderItem !== null,
                'status' => 'approved',
            ]);

            $this->capNhatThongKeDanhGiaSanPham((int) $product->id);

            return $review->load(['user:id,full_name,avatar_url', 'variant:id,variant_name,color,storage']);
        });

        $this->cacheService->xoaCacheSanPham();

        return $review;
    }

    /**
     * Quản trị viên phản hồi hoặc ẩn/duyệt đánh giá khách hàng.
     */
    public function phanHoiDanhGia(ProductReview $danhGia, ?string $phanHoi, ?string $trangThai = null): ProductReview
    {
        $capNhat = [];
        if ($phanHoi !== null && trim($phanHoi) !== '') {
            $capNhat['admin_reply'] = trim($phanHoi);
            $capNhat['replied_at'] = now();
        }

        if ($trangThai !== null && in_array($trangThai, ['pending', 'approved', 'hidden'], true)) {
            $capNhat['status'] = $trangThai;
        }

        if ($capNhat === []) {
            throw new RuntimeException('Vui lòng nhập nội dung phản hồi hoặc chọn trạng thái đánh giá.', 422);
        }

        DB::transaction(function () use ($danhGia, $capNhat): void {
            $danhGia->update($capNhat);
            $this->capNhatThongKeDanhGiaSanPham((int) $danhGia->product_id);
        });

        $this->cacheService->xoaCacheSanPham();

        return $danhGia->refresh()->load(['user:id,full_name', 'product:id,name,slug']);
    }

    /**
     * Tính lại điểm sao trung bình và tổng lượt đánh giá được duyệt cho sản phẩm.
     */
    public function capNhatThongKeDanhGiaSanPham(int $productId): void
    {
        $stats = ProductReview::query()
            ->where('product_id', $productId)
            ->where('status', 'approved')
            ->selectRaw('COUNT(*) as tong, COALESCE(AVG(CAST(rating AS DECIMAL(4,2))), 0) as trung_binh')
            ->first();

        Product::query()->where('id', $productId)->update([
            'review_count' => (int) ($stats->tong ?? 0),
            'avg_rating' => round((float) ($stats->trung_binh ?? 0), 2),
        ]);
    }
}
