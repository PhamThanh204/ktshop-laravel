<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Repositories\SoSanhRepository;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class SoSanhApiController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly SoSanhRepository $soSanhRepo,
    ) {}

    /**
     * GET /api/v1/so-sanh
     */
    public function danhSach(Request $request): JsonResponse
    {
        $soSanh = $this->soSanhRepo->layPhienSoSanhHienTai(
            $request->user()?->id,
            $request->hasSession() ? $request->session()->getId() : ''
        );

        return $this->phanHoiThanhCong(
            duLieu: $soSanh !== null
                ? $this->soSanhRepo->layMaTranSoSanh($soSanh)
                : $this->soSanhRepo->maTranRong(),
            thongBao: 'Tải danh sách so sánh thành công.'
        );
    }

    /**
     * POST /api/v1/so-sanh/them
     */
    public function them(Request $request): JsonResponse
    {
        $duLieu = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
        ], [
            'product_id.required' => 'Thiếu mã sản phẩm cần so sánh.',
            'product_id.exists' => 'Sản phẩm không tồn tại.',
        ]);

        $soSanh = $this->soSanhRepo->layHoacTaoPhienSoSanh(
            $request->user()?->id,
            $request->session()->getId()
        );

        try {
            $this->soSanhRepo->themSanPham(
                $soSanh,
                (int) $duLieu['product_id'],
                isset($duLieu['variant_id']) ? (int) $duLieu['variant_id'] : null
            );

            return $this->phanHoiThanhCong(
                duLieu: $this->soSanhRepo->layMaTranSoSanh($soSanh),
                thongBao: 'Đã thêm sản phẩm vào danh sách so sánh.',
                maTrangThai: 201
            );
        } catch (RuntimeException $e) {
            return $this->phanHoiLoi(
                thongBao: $e->getMessage(),
                maTrangThai: $e->getCode() >= 400 && $e->getCode() < 600 ? (int) $e->getCode() : 422
            );
        }
    }

    /**
     * PATCH /api/v1/so-sanh/{id}/bien-the
     */
    public function doiBienThe(Request $request, int $id): JsonResponse
    {
        $duLieu = $request->validate([
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
        ], [
            'variant_id.required' => 'Vui lòng chọn biến thể cần đổi.',
        ]);

        $soSanh = $this->soSanhRepo->layHoacTaoPhienSoSanh(
            $request->user()?->id,
            $request->session()->getId()
        );

        try {
            $this->soSanhRepo->doiBienThe($soSanh, $id, (int) $duLieu['variant_id']);

            return $this->phanHoiThanhCong(
                duLieu: $this->soSanhRepo->layMaTranSoSanh($soSanh),
                thongBao: 'Đã cập nhật phiên bản máy trên bảng so sánh.'
            );
        } catch (RuntimeException $e) {
            return $this->phanHoiLoi(
                thongBao: $e->getMessage(),
                maTrangThai: $e->getCode() >= 400 && $e->getCode() < 600 ? (int) $e->getCode() : 422
            );
        }
    }

    /**
     * DELETE /api/v1/so-sanh/{id}
     */
    public function xoa(Request $request, int $id): JsonResponse
    {
        $soSanh = $this->soSanhRepo->layHoacTaoPhienSoSanh(
            $request->user()?->id,
            $request->session()->getId()
        );

        $this->soSanhRepo->xoaSanPham($soSanh, $id);

        return $this->phanHoiThanhCong(
            duLieu: $this->soSanhRepo->layMaTranSoSanh($soSanh),
            thongBao: 'Đã xóa sản phẩm khỏi danh sách so sánh.'
        );
    }
}
