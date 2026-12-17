<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Helpers\DinhDangHelper;
use App\Models\ProductReview;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ProductReview */
class DanhGiaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $tt = DinhDangHelper::trangThaiDanhGia($this->status);

        return [
            'id' => (int) $this->id,
            'product_id' => (int) $this->product_id,
            'so_sao' => (int) $this->rating,
            'tieu_de' => $this->title,
            'noi_dung' => $this->comment,
            'hinh_anh' => $this->images_json ?? [],
            'da_mua_tai_shop' => (bool) $this->is_verified_purchase,
            'trang_thai' => $this->status,
            'trang_thai_nhan' => $tt['nhan'],
            'phan_hoi_quan_tri' => $this->admin_reply,
            'ngay_phan_hoi' => $this->replied_at?->format('d/m/Y H:i'),
            'ngay_tao' => $this->created_at?->format('d/m/Y H:i'),
            'nguoi_danh_gia' => $this->whenLoaded('user', fn () => [
                'id' => (int) $this->user->id,
                'ho_ten' => $this->user->full_name,
                'anh_dai_dien' => $this->user->avatar_url,
            ]),
            'bien_the' => $this->whenLoaded('variant', fn () => $this->variant ? [
                'id' => (int) $this->variant->id,
                'ten' => $this->variant->variant_name,
                'mau_sac' => $this->variant->color,
                'bo_nho' => $this->variant->storage,
            ] : null),
        ];
    }
}
