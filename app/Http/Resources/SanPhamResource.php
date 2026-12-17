<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Helpers\DinhDangHelper;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class SanPhamResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $macDinh = $this->defaultVariant ?? $this->variants->first();
        $giaGoc = (float) ($macDinh?->original_price ?? 0);
        $giaBan = (float) ($macDinh?->sale_price ?? 0);
        $anhChinh = $this->primaryImage?->image_url ?? '/hinh_anh/san_pham/placeholder-phone.png';

        $thongSoNhanh = [];
        if ($this->relationLoaded('specifications')) {
            foreach ($this->specifications as $spec) {
                $tenAttr = $spec->attribute?->name ?? '';
                if (in_array($tenAttr, ['Kích thước màn hình', 'Tần số quét', 'Chipset / CPU', 'Dung lượng pin', 'Công suất sạc nhanh'], true)) {
                    $thongSoNhanh[$tenAttr] = $spec->spec_value;
                }
            }
        }

        return [
            'id' => (int) $this->id,
            'ten' => $this->name,
            'slug' => $this->slug,
            'url' => url("/san-pham/{$this->slug}"),
            'mo_ta_ngan' => $this->short_description,
            'bao_hanh_thang' => (int) $this->warranty_months,
            'noi_bat' => (bool) $this->is_featured,
            'diem_danh_gia' => (float) $this->avg_rating,
            'so_danh_gia' => (int) $this->review_count,
            'da_ban' => (int) $this->sold_count,
            'anh_dai_dien' => $anhChinh,
            'thuong_hieu' => $this->whenLoaded('brand', fn () => [
                'id' => (int) $this->brand->id,
                'ten' => $this->brand->name,
                'slug' => $this->brand->slug,
                'logo' => $this->brand->logo_url,
            ]),
            'danh_muc' => $this->whenLoaded('category', fn () => [
                'id' => (int) $this->category->id,
                'ten' => $this->category->name,
                'slug' => $this->category->slug,
            ]),
            'gia_goc' => $giaGoc,
            'gia_goc_hien_thi' => DinhDangHelper::tienVnd($giaGoc),
            'gia_ban' => $giaBan,
            'gia_ban_hien_thi' => DinhDangHelper::tienVnd($giaBan),
            'phan_tram_giam' => DinhDangHelper::phanTramGiam($giaGoc, $giaBan),
            'bien_the_mac_dinh' => $macDinh ? (new BienTheResource($macDinh))->resolve() : null,
            'bien_the_tom_tat' => $this->relationLoaded('variants')
                ? $this->variants->map(static function ($v): array {
                    $g = (float) $v->original_price;
                    $b = (float) $v->sale_price;

                    return [
                        'id' => (int) $v->id,
                        'dung_luong' => $v->storage,
                        'mau_sac' => $v->color,
                        'gia_ban' => $b,
                        'gia_ban_hien_thi' => DinhDangHelper::tienVnd($b),
                        'gia_goc_hien_thi' => DinhDangHelper::tienVnd($g),
                        'phan_tram_giam' => DinhDangHelper::phanTramGiam($g, $b),
                        'ton_kho' => (int) $v->stock_quantity,
                    ];
                })->values()->all()
                : [],
            'danh_sach_bo_nho' => $this->relationLoaded('variants')
                ? $this->variants->pluck('storage')->filter()->unique()->values()->all()
                : [],
            'tong_ton_kho' => $this->relationLoaded('variants')
                ? (int) $this->variants->sum('stock_quantity')
                : (int) ($macDinh?->stock_quantity ?? 0),
            'thong_so_nhanh' => $thongSoNhanh,
            'tinh_nang' => $this->whenLoaded('features', fn () => $this->features->pluck('name')->values()->all()),
        ];
    }
}
