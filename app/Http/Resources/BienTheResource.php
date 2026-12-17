<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Helpers\DinhDangHelper;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ProductVariant */
class BienTheResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $giaGoc = (float) $this->original_price;
        $giaBan = (float) $this->sale_price;

        return [
            'id' => (int) $this->id,
            'product_id' => (int) $this->product_id,
            'sku' => $this->sku,
            'ten_bien_the' => $this->variant_name,
            'mau_sac' => $this->color,
            'nhom_mau' => $this->color_group,
            'ram' => $this->ram,
            'ram_gb' => $this->ram_gb,
            'bo_nho' => $this->storage,
            'storage_gb' => $this->storage_gb,
            'gia_goc' => $giaGoc,
            'gia_goc_hien_thi' => DinhDangHelper::tienVnd($giaGoc),
            'gia_ban' => $giaBan,
            'gia_ban_hien_thi' => DinhDangHelper::tienVnd($giaBan),
            'phan_tram_giam' => DinhDangHelper::phanTramGiam($giaGoc, $giaBan),
            'ton_kho' => (int) $this->stock_quantity,
            'con_hang' => $this->stock_quantity > 0 && $this->status === 'active',
            'mac_dinh' => (bool) $this->is_default,
            'trang_thai' => $this->status,
            'trang_thai_nhan' => DinhDangHelper::trangThaiSanPham($this->status)['nhan'],
        ];
    }
}
