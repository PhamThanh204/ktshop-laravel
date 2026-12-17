<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\BienTheResource;
use App\Http\Resources\SanPhamResource;
use App\Repositories\SanPhamRepository;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SanPhamApiController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly SanPhamRepository $sanPhamRepo,
    ) {}

    /**
     * GET /api/v1/san-pham/tim-kiem?q=...&gioi_han=6&loai_tru=1,2&goi_y=1&gia_tham_chieu=25000000
     */
    public function timKiem(Request $request): JsonResponse
    {
        $tuKhoa = (string) ($request->query('q', $request->query('tu_khoa', '')));
        $gioiHan = max(1, min(20, (int) $request->query('gioi_han', 8)));
        $goiYMacDinh = filter_var($request->query('goi_y', false), FILTER_VALIDATE_BOOLEAN);
        $loaiTruRaw = (string) $request->query('loai_tru', '');
        $loaiTruIds = array_values(array_filter(
            array_map('intval', explode(',', $loaiTruRaw)),
            static fn (int $id): bool => $id > 0
        ));
        $giaThamChieu = $request->query('gia_tham_chieu') !== null && $request->query('gia_tham_chieu') !== ''
            ? (float) $request->query('gia_tham_chieu')
            : null;

        $ketQua = $this->sanPhamRepo->timKiemNhanh($tuKhoa, $gioiHan, $loaiTruIds, $giaThamChieu, $goiYMacDinh);

        return $this->phanHoiThanhCong(
            duLieu: SanPhamResource::collection($ketQua)->resolve(),
            thongBao: 'Tìm kiếm sản phẩm thành công.'
        );
    }

    /**
     * GET /api/v1/san-pham/loc
     */
    public function loc(Request $request): JsonResponse
    {
        $moiTrang = max(1, min(48, (int) $request->query('moi_trang', 16)));
        $boPhanTrang = $this->sanPhamRepo->locSanPhamDaTieuChi($request->query(), $moiTrang);

        return $this->phanHoiPhanTrang(
            boPhanTrang: $boPhanTrang,
            duLieu: SanPhamResource::collection($boPhanTrang->items())->resolve(),
            thongBao: 'Lọc danh sách sản phẩm thành công.'
        );
    }

    /**
     * GET /api/v1/san-pham/{id}/bien-the
     */
    public function bienThe(int $id): JsonResponse
    {
        $data = $this->sanPhamRepo->layBienTheCuaSanPham($id);

        return $this->phanHoiThanhCong(
            duLieu: [
                'san_pham' => [
                    'id' => (int) $data['san_pham']->id,
                    'ten' => $data['san_pham']->name,
                    'slug' => $data['san_pham']->slug,
                    'bao_hanh_thang' => (int) $data['san_pham']->warranty_months,
                ],
                'bien_the' => BienTheResource::collection($data['bien_the'])->resolve(),
                'hinh_anh' => $data['hinh_anh']->map(static fn ($img): array => [
                    'id' => (int) $img->id,
                    'variant_id' => $img->variant_id ? (int) $img->variant_id : null,
                    'url' => $img->image_url,
                    'alt' => $img->alt_text,
                    'chinh' => (bool) $img->is_primary,
                ])->values()->all(),
            ],
            thongBao: 'Tải danh sách biến thể sản phẩm thành công.'
        );
    }
}
