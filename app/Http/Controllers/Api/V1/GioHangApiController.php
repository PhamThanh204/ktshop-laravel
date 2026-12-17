<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ThemGioHangRequest;
use App\Http\Resources\GioHangResource;
use App\Services\GioHangService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class GioHangApiController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly GioHangService $gioHangService,
    ) {}

    /**
     * GET /api/v1/gio-hang
     */
    public function danhSach(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return $this->phanHoiThanhCong(
                duLieu: [
                    'tong_so_luong' => 0,
                    'tam_tinh' => 0,
                    'tam_tinh_hien_thi' => '0₫',
                    'tong_tiet_kiem' => 0,
                    'tong_tiet_kiem_hien_thi' => '0₫',
                    'phi_van_chuyen' => 0,
                    'phi_van_chuyen_hien_thi' => 'Miễn phí',
                    'tong_thanh_toan' => 0,
                    'tong_thanh_toan_hien_thi' => '0₫',
                    'danh_sach' => [],
                ],
                thongBao: 'Vui lòng đăng nhập để đồng bộ giỏ hàng.'
            );
        }

        $gioHang = $this->gioHangService->layGioHang($user);

        return $this->phanHoiThanhCong(
            duLieu: (new GioHangResource($gioHang))->resolve(),
            thongBao: 'Tải giỏ hàng thành công.'
        );
    }

    /**
     * POST /api/v1/gio-hang/them
     */
    public function them(ThemGioHangRequest $request): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return $this->phanHoiLoi(
                thongBao: 'Vui lòng đăng nhập tài khoản KT Shop để thêm sản phẩm vào giỏ hàng.',
                maTrangThai: 401
            );
        }

        try {
            $gioHang = $this->gioHangService->themVaoGio(
                $user,
                (int) $request->validated('variant_id'),
                (int) ($request->validated('quantity') ?? 1)
            );

            return $this->phanHoiThanhCong(
                duLieu: (new GioHangResource($gioHang))->resolve(),
                thongBao: 'Đã thêm sản phẩm vào giỏ hàng thành công.'
            );
        } catch (RuntimeException $e) {
            return $this->phanHoiLoi($e->getMessage(), $e->getCode() ?: 422);
        }
    }

    /**
     * PATCH /api/v1/gio-hang/{itemId}
     */
    public function capNhat(Request $request, int $itemId): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return $this->phanHoiLoi('Vui lòng đăng nhập để cập nhật giỏ hàng.', 401);
        }

        $duLieu = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:20'],
        ], [
            'quantity.required' => 'Vui lòng nhập số lượng.',
            'quantity.max' => 'Số lượng tối đa mỗi sản phẩm là 20.',
        ]);

        try {
            $gioHang = $this->gioHangService->capNhatSoLuong($user, $itemId, (int) $duLieu['quantity']);

            return $this->phanHoiThanhCong(
                duLieu: (new GioHangResource($gioHang))->resolve(),
                thongBao: 'Đã cập nhật số lượng sản phẩm.'
            );
        } catch (RuntimeException $e) {
            return $this->phanHoiLoi($e->getMessage(), $e->getCode() ?: 422);
        }
    }

    /**
     * DELETE /api/v1/gio-hang/{itemId}
     */
    public function xoa(Request $request, int $itemId): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return $this->phanHoiLoi('Vui lòng đăng nhập để thao tác giỏ hàng.', 401);
        }

        $gioHang = $this->gioHangService->xoaKhoiGio($user, $itemId);

        return $this->phanHoiThanhCong(
            duLieu: (new GioHangResource($gioHang))->resolve(),
            thongBao: 'Đã xóa sản phẩm khỏi giỏ hàng.'
        );
    }
}
