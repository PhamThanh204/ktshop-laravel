<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Helpers\DinhDangHelper;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
class DonHangResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $ttDon = DinhDangHelper::trangThaiDonHang($this->order_status);
        $ttThanhToan = DinhDangHelper::trangThaiThanhToan($this->payment_status);

        return [
            'id' => (int) $this->id,
            'ma_don_hang' => $this->order_code,
            'nguoi_nhan' => $this->recipient_name,
            'so_dien_thoai' => $this->recipient_phone,
            'dia_chi_giao' => $this->shipping_address,
            'ghi_chu' => $this->note,
            'tam_tinh' => (float) $this->subtotal,
            'tam_tinh_hien_thi' => DinhDangHelper::tienVnd($this->subtotal),
            'giam_gia' => (float) $this->discount_amount,
            'giam_gia_hien_thi' => DinhDangHelper::tienVnd($this->discount_amount),
            'phi_van_chuyen' => (float) $this->shipping_fee,
            'tong_thanh_toan' => (float) $this->total_amount,
            'tong_thanh_toan_hien_thi' => DinhDangHelper::tienVnd($this->total_amount),
            'trang_thai_don' => $this->order_status,
            'trang_thai_don_nhan' => $ttDon['nhan'],
            'trang_thai_don_lop' => $ttDon['lop'],
            'phuong_thuc_thanh_toan' => $this->payment_method,
            'phuong_thuc_thanh_toan_nhan' => DinhDangHelper::phuongThucThanhToan($this->payment_method),
            'trang_thai_thanh_toan' => $this->payment_status,
            'trang_thai_thanh_toan_nhan' => $ttThanhToan['nhan'],
            'trang_thai_thanh_toan_lop' => $ttThanhToan['lop'],
            'ngay_dat' => $this->ordered_at?->format('d/m/Y H:i'),
            'ly_do_huy' => $this->cancel_reason,
            'san_pham' => $this->whenLoaded('items', fn () => $this->items->map(static fn ($it): array => [
                'id' => (int) $it->id,
                'variant_id' => (int) $it->variant_id,
                'ten_san_pham' => $it->product_name,
                'ten_bien_the' => $it->variant_name,
                'sku' => $it->sku,
                'so_luong' => (int) $it->quantity,
                'don_gia' => (float) $it->unit_price,
                'don_gia_hien_thi' => DinhDangHelper::tienVnd($it->unit_price),
                'thanh_tien' => (float) $it->line_total,
                'thanh_tien_hien_thi' => DinhDangHelper::tienVnd($it->line_total),
            ])->values()->all()),
        ];
    }
}
