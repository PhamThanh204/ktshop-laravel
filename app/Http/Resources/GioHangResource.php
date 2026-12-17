<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Helpers\DinhDangHelper;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GioHangResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $items = collect($this->resource['items'] ?? [])->map(static function ($item): array {
            $v = $item->variant;
            $p = $v?->product;
            $anh = $v?->images?->first()?->image_url
                ?? $p?->primaryImage?->image_url
                ?? '/hinh_anh/san_pham/placeholder-phone.png';
            $giaBan = (float) ($v?->sale_price ?? 0);
            $giaGoc = (float) ($v?->original_price ?? 0);
            $thanhTien = $giaBan * (int) $item->quantity;

            return [
                'id' => (int) $item->id,
                'variant_id' => (int) $item->variant_id,
                'product_id' => (int) ($p?->id ?? 0),
                'ten_san_pham' => $p?->name ?? 'Sản phẩm',
                'slug' => $p?->slug ?? '',
                'url' => $p ? url("/san-pham/{$p->slug}") : '#',
                'ten_bien_the' => $v?->variant_name ?? '',
                'sku' => $v?->sku ?? '',
                'mau_sac' => $v?->color,
                'ram' => $v?->ram,
                'bo_nho' => $v?->storage,
                'anh' => $anh,
                'so_luong' => (int) $item->quantity,
                'ton_kho' => (int) ($v?->stock_quantity ?? 0),
                'gia_goc' => $giaGoc,
                'gia_goc_hien_thi' => DinhDangHelper::tienVnd($giaGoc),
                'gia_ban' => $giaBan,
                'gia_ban_hien_thi' => DinhDangHelper::tienVnd($giaBan),
                'thanh_tien' => $thanhTien,
                'thanh_tien_hien_thi' => DinhDangHelper::tienVnd($thanhTien),
            ];
        })->values()->all();

        $tamTinh = (float) ($this->resource['tam_tinh'] ?? 0);
        $phiVanChuyen = (float) ($this->resource['phi_van_chuyen'] ?? 0);
        $tongThanhToan = (float) ($this->resource['tong_thanh_toan'] ?? 0);
        $tongTietKiem = (float) ($this->resource['tong_tiet_kiem'] ?? 0);

        return [
            'tong_so_luong' => (int) ($this->resource['tong_so_luong'] ?? 0),
            'tam_tinh' => $tamTinh,
            'tam_tinh_hien_thi' => DinhDangHelper::tienVnd($tamTinh),
            'tong_tiet_kiem' => $tongTietKiem,
            'tong_tiet_kiem_hien_thi' => DinhDangHelper::tienVnd($tongTietKiem),
            'phi_van_chuyen' => $phiVanChuyen,
            'phi_van_chuyen_hien_thi' => $phiVanChuyen > 0 ? DinhDangHelper::tienVnd($phiVanChuyen) : 'Miễn phí',
            'tong_thanh_toan' => $tongThanhToan,
            'tong_thanh_toan_hien_thi' => DinhDangHelper::tienVnd($tongThanhToan),
            'danh_sach' => $items,
        ];
    }
}
