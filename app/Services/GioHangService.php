<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\User;
use RuntimeException;

class GioHangService
{
    /**
     * Lấy giỏ hàng đầy đủ của người dùng kèm tính toán tạm tính và phí vận chuyển.
     *
     * @return array<string, mixed>
     */
    public function layGioHang(User $user): array
    {
        $cart = Cart::query()->firstOrCreate(['user_id' => $user->id]);

        $items = $cart->items()
            ->with([
                'variant:id,product_id,sku,variant_name,color,ram,storage,original_price,sale_price,stock_quantity,status',
                'variant.product:id,name,slug,warranty_months,status',
                'variant.product.primaryImage:id,product_id,image_url',
                'variant.images:id,variant_id,image_url,sort_order',
            ])
            ->get();

        $tongSoLuong = 0;
        $tamTinh = 0.0;
        $tongTietKiem = 0.0;

        foreach ($items as $item) {
            if ($item->variant === null) {
                continue;
            }
            $giaBan = (float) $item->variant->sale_price;
            $giaGoc = (float) $item->variant->original_price;
            $tongSoLuong += $item->quantity;
            $tamTinh += $giaBan * $item->quantity;
            if ($giaGoc > $giaBan) {
                $tongTietKiem += ($giaGoc - $giaBan) * $item->quantity;
            }
        }

        $mienPhiTu = (float) config('ktshop.mien_phi_van_chuyen_tu', 2000000);
        $phiMacDinh = (float) config('ktshop.phi_van_chuyen_mac_dinh', 30000);
        $phiVanChuyen = ($tamTinh <= 0 || $tamTinh >= $mienPhiTu) ? 0.0 : $phiMacDinh;

        return [
            'cart' => $cart,
            'items' => $items,
            'tong_so_luong' => $tongSoLuong,
            'tam_tinh' => $tamTinh,
            'tong_tiet_kiem' => $tongTietKiem,
            'phi_van_chuyen' => $phiVanChuyen,
            'tong_thanh_toan' => $tamTinh + $phiVanChuyen,
        ];
    }

    /**
     * Thêm biến thể sản phẩm vào giỏ hàng, kiểm tra trạng thái & tồn kho thật.
     *
     * @return array<string, mixed>
     */
    public function themVaoGio(User $user, int $variantId, int $soLuong = 1): array
    {
        if ($soLuong < 1) {
            throw new RuntimeException('Số lượng sản phẩm phải lớn hơn 0.', 422);
        }

        $variant = ProductVariant::query()
            ->with('product:id,name,status')
            ->findOrFail($variantId);

        if ($variant->status !== 'active' || $variant->product?->status !== 'active') {
            throw new RuntimeException('Phiên bản sản phẩm này hiện ngừng kinh doanh.', 422);
        }

        if ($variant->stock_quantity <= 0) {
            throw new RuntimeException('Phiên bản sản phẩm này hiện đã tạm hết hàng.', 422);
        }

        $cart = Cart::query()->firstOrCreate(['user_id' => $user->id]);

        $item = CartItem::query()
            ->where('cart_id', $cart->id)
            ->where('variant_id', $variant->id)
            ->first();

        $soLuongMoi = ($item?->quantity ?? 0) + $soLuong;
        if ($soLuongMoi > $variant->stock_quantity) {
            throw new RuntimeException("Kho hiện chỉ còn {$variant->stock_quantity} máy cho phiên bản {$variant->variant_name}.", 422);
        }

        if ($item !== null) {
            $item->update(['quantity' => $soLuongMoi]);
        } else {
            CartItem::query()->create([
                'cart_id' => $cart->id,
                'variant_id' => $variant->id,
                'quantity' => $soLuongMoi,
            ]);
        }

        return $this->layGioHang($user);
    }

    /**
     * Cập nhật số lượng 1 dòng trong giỏ hàng kèm kiểm tra stock_quantity.
     *
     * @return array<string, mixed>
     */
    public function capNhatSoLuong(User $user, int $itemId, int $soLuong): array
    {
        $cart = Cart::query()->firstOrCreate(['user_id' => $user->id]);

        $item = CartItem::query()
            ->where('cart_id', $cart->id)
            ->where('id', $itemId)
            ->with('variant')
            ->firstOrFail();

        if ($soLuong <= 0) {
            $item->delete();

            return $this->layGioHang($user);
        }

        if ($item->variant === null || $item->variant->status !== 'active') {
            throw new RuntimeException('Sản phẩm trong giỏ hiện không còn kinh doanh.', 422);
        }

        if ($soLuong > $item->variant->stock_quantity) {
            throw new RuntimeException("Số lượng vượt quá tồn kho hiện tại ({$item->variant->stock_quantity} máy).", 422);
        }

        $item->update(['quantity' => $soLuong]);

        return $this->layGioHang($user);
    }

    /**
     * Xóa 1 sản phẩm khỏi giỏ hàng.
     *
     * @return array<string, mixed>
     */
    public function xoaKhoiGio(User $user, int $itemId): array
    {
        $cart = Cart::query()->firstOrCreate(['user_id' => $user->id]);

        CartItem::query()
            ->where('cart_id', $cart->id)
            ->where('id', $itemId)
            ->delete();

        return $this->layGioHang($user);
    }

    /**
     * Xóa sạch giỏ hàng sau khi đặt đơn thành công.
     */
    public function xoaSachGio(User $user): void
    {
        $cart = Cart::query()->where('user_id', $user->id)->first();
        if ($cart !== null) {
            $cart->items()->delete();
        }
    }
}
