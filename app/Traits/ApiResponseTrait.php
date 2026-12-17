<?php

declare(strict_types=1);

namespace App\Traits;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

trait ApiResponseTrait
{
    /**
     * Trả về phản hồi JSON thành công theo chuẩn thống nhất API v1.
     */
    protected function phanHoiThanhCong(
        mixed $duLieu = null,
        string $thongBao = 'Thao tác thành công.',
        int $maTrangThai = 200,
        ?array $phanTrang = null
    ): JsonResponse {
        return response()->json([
            'thanh_cong' => true,
            'ma_trang_thai' => $maTrangThai,
            'thong_bao' => $thongBao,
            'du_lieu' => $duLieu,
            'phan_trang' => $phanTrang,
            'loi' => null,
        ], $maTrangThai);
    }

    /**
     * Trả về phản hồi JSON kèm thông tin phân trang chuẩn hóa.
     */
    protected function phanHoiPhanTrang(
        LengthAwarePaginator $boPhanTrang,
        mixed $duLieu,
        string $thongBao = 'Tải danh sách thành công.'
    ): JsonResponse {
        return $this->phanHoiThanhCong(
            duLieu: $duLieu,
            thongBao: $thongBao,
            maTrangThai: 200,
            phanTrang: [
                'trang_hien_tai' => $boPhanTrang->currentPage(),
                'moi_trang' => $boPhanTrang->perPage(),
                'tong_so' => $boPhanTrang->total(),
                'tong_trang' => $boPhanTrang->lastPage(),
                'co_trang_sau' => $boPhanTrang->hasMorePages(),
            ]
        );
    }

    /**
     * Trả về phản hồi JSON lỗi theo chuẩn thống nhất API v1.
     */
    protected function phanHoiLoi(
        string $thongBao = 'Đã xảy ra lỗi trong quá trình xử lý.',
        int $maTrangThai = 400,
        mixed $loi = null
    ): JsonResponse {
        return response()->json([
            'thanh_cong' => false,
            'ma_trang_thai' => $maTrangThai,
            'thong_bao' => $thongBao,
            'du_lieu' => null,
            'phan_trang' => null,
            'loi' => $loi,
        ], $maTrangThai);
    }
}
