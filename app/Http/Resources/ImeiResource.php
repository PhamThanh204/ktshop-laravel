<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Helpers\DinhDangHelper;
use App\Models\ProductImei;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ProductImei */
class ImeiResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $tt = DinhDangHelper::trangThaiImei($this->status);

        return [
            'id' => (int) $this->id,
            'variant_id' => (int) $this->variant_id,
            'warehouse_id' => (int) $this->warehouse_id,
            'imei' => $this->imei,
            'serial_number' => $this->serial_number,
            'gia_von' => (float) $this->cost_price,
            'gia_von_hien_thi' => DinhDangHelper::tienVnd($this->cost_price),
            'trang_thai' => $this->status,
            'trang_thai_nhan' => $tt['nhan'],
            'trang_thai_lop' => $tt['lop'],
            'ngay_bat_dau_bh' => $this->warranty_start_date?->format('d/m/Y'),
            'ngay_ket_thuc_bh' => $this->warranty_end_date?->format('d/m/Y'),
            'ghi_chu' => $this->note,
            'kho' => $this->whenLoaded('warehouse', fn () => [
                'id' => (int) $this->warehouse->id,
                'ma' => $this->warehouse->code,
                'ten' => $this->warehouse->name,
            ]),
            'bien_the' => $this->whenLoaded('variant', fn () => [
                'id' => (int) $this->variant->id,
                'sku' => $this->variant->sku,
                'ten' => $this->variant->variant_name,
                'san_pham' => $this->variant->relationLoaded('product') ? $this->variant->product?->name : null,
            ]),
        ];
    }
}
