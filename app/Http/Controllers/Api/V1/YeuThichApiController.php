<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\SanPhamResource;
use App\Services\YeuThichVaGoiYService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class YeuThichApiController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly YeuThichVaGoiYService $yeuThichGoiYService,
    ) {}

    /**
     * GET /api/v1/yeu-thich
     */
    public function danhSach(Request $request): JsonResponse
    {
        $ids = $this->yeuThichGoiYService->layDanhSachIdYeuThich($request->user(), $request);
        $sanPhams = $this->yeuThichGoiYService->laySanPhamYeuThich($request->user(), $request);

        return $this->phanHoiThanhCong([
            'danh_sach_id' => $ids,
            'so_luong' => count($ids),
            'san_pham' => SanPhamResource::collection($sanPhams)->resolve(),
        ], 'Tải danh sách sản phẩm yêu thích thành công.');
    }

    /**
     * POST /api/v1/yeu-thich/toggle và POST /api/v1/yeu-thich/chuyen-doi
     */
    public function toggle(Request $request): JsonResponse
    {
        $duLieu = $request->validate([
            'product_id' => ['required', 'integer', 'min:1'],
            'variant_id' => ['nullable', 'integer', 'min:1'],
        ], [
            'product_id.required' => 'Thiếu mã sản phẩm cần yêu thích.',
        ]);

        $ketQua = $this->yeuThichGoiYService->chuyenDoiYeuThich(
            $request->user(),
            $request,
            (int) $duLieu['product_id'],
            isset($duLieu['variant_id']) ? (int) $duLieu['variant_id'] : null
        );

        if (! ($ketQua['tim_thay'] ?? false)) {
            return $this->phanHoiLoi('Không tìm thấy sản phẩm.', 404);
        }

        return $this->phanHoiThanhCong([
            'product_id' => $ketQua['product_id'],
            'da_yeu_thich' => $ketQua['da_yeu_thich'],
            'so_luong' => $ketQua['so_luong'],
            'danh_sach_id' => $ketQua['danh_sach_id'],
        ], (string) $ketQua['thong_bao']);
    }

    /**
     * POST /api/v1/yeu-thich/dong-bo (đồng bộ danh sách yêu thích từ localStorage khi khách đăng nhập)
     */
    public function dongBoLocal(Request $request): JsonResponse
    {
        $duLieu = $request->validate([
            'product_ids' => ['required', 'array', 'max:50'],
            'product_ids.*' => ['integer', 'min:1'],
        ]);

        $user = $request->user();
        if ($user !== null) {
            $this->yeuThichGoiYService->gopKhiDangNhap($user, $request, $duLieu['product_ids']);
        }

        $ids = $this->yeuThichGoiYService->layDanhSachIdYeuThich($user, $request);

        return $this->phanHoiThanhCong([
            'danh_sach_id' => $ids,
            'so_luong' => count($ids),
        ], 'Đồng bộ danh sách yêu thích thành công.');
    }

    /**
     * GET /api/v1/san-pham/xem-nhieu
     */
    public function xemNhieu(Request $request): JsonResponse
    {
        $gioiHan = max(1, min(16, (int) $request->query('gioi_han', 8)));
        $ds = $this->yeuThichGoiYService->laySanPhamXemNhieuNhat($gioiHan);

        return $this->phanHoiThanhCong(
            SanPhamResource::collection($ds)->resolve(),
            'Tải danh sách điện thoại xem nhiều nhất thành công.'
        );
    }

    /**
     * GET /api/v1/da-xem
     */
    public function daXem(Request $request): JsonResponse
    {
        $gioiHan = max(1, min(16, (int) $request->query('gioi_han', 8)));
        $ds = $this->yeuThichGoiYService->laySanPhamDaXem($request->user(), $request, null, $gioiHan);

        return $this->phanHoiThanhCong(
            SanPhamResource::collection($ds)->resolve(),
            'Tải lịch sử sản phẩm đã xem thành công.'
        );
    }

    /**
     * DELETE /api/v1/da-xem
     */
    public function xoaDaXem(Request $request): JsonResponse
    {
        $this->yeuThichGoiYService->xoaLichSuDaXem($request->user(), $request);

        return $this->phanHoiThanhCong(null, 'Đã xóa lịch sử sản phẩm đã xem.');
    }

    /**
     * GET /api/v1/de-xuat
     */
    public function deXuat(Request $request): JsonResponse
    {
        $gioiHan = max(1, min(16, (int) $request->query('gioi_han', 8)));
        $ds = $this->yeuThichGoiYService->layDeXuatDanhChoBan($request->user(), $request, null, $gioiHan);

        return $this->phanHoiThanhCong(
            SanPhamResource::collection($ds)->resolve(),
            'Tải danh sách đề xuất dành riêng cho bạn thành công.'
        );
    }
}
