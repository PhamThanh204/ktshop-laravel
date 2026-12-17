<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\TaoDanhGiaRequest;
use App\Http\Resources\DanhGiaResource;
use App\Models\ProductReview;
use App\Repositories\DonHangRepository;
use App\Services\DanhGiaService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BaoHanhDanhGiaApiController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly DonHangRepository $donHangRepo,
        private readonly DanhGiaService $danhGiaService,
    ) {}

    /**
     * GET /api/v1/bao-hanh/tra-cuu?tu_khoa=...
     */
    public function traCuuBaoHanh(Request $request): JsonResponse
    {
        $tuKhoa = trim((string) ($request->query('tu_khoa', $request->query('q', ''))));
        if ($tuKhoa === '') {
            return $this->phanHoiLoi('Vui lòng nhập số IMEI (15 số), Serial, Mã đơn hàng hoặc SĐT mua hàng.', 422);
        }

        $ketQua = $this->donHangRepo->traCuuBaoHanh($tuKhoa);

        return $this->phanHoiThanhCong(
            duLieu: $ketQua,
            thongBao: count($ketQua) > 0
                ? 'Tìm thấy '.count($ketQua).' thông tin bảo hành điện tử.'
                : 'Không tìm thấy thiết bị bảo hành nào khớp với từ khóa đã nhập.'
        );
    }

    /**
     * GET /api/v1/san-pham/{id}/danh-gia?sao=...
     */
    public function danhSachDanhGia(Request $request, int $id): JsonResponse
    {
        $sao = $request->query('sao');
        $coAnh = filter_var($request->query('co_anh', false), FILTER_VALIDATE_BOOLEAN);

        $query = ProductReview::query()
            ->where('product_id', $id)
            ->where('status', 'approved')
            ->with([
                'user:id,full_name,avatar_url',
                'variant:id,variant_name,color,storage',
            ])
            ->when($sao !== null && $sao !== '', static fn ($q) => $q->where('rating', (int) $sao))
            ->when($coAnh, static fn ($q) => $q->whereNotNull('images_json')->where('images_json', '!=', '[]'))
            ->orderByDesc('created_at');

        $boPhanTrang = $query->paginate(8);

        $phanBo = ProductReview::query()
            ->where('product_id', $id)
            ->where('status', 'approved')
            ->selectRaw('rating, COUNT(*) as so_luong')
            ->groupBy('rating')
            ->pluck('so_luong', 'rating');

        $thongKeSao = [];
        for ($i = 5; $i >= 1; $i--) {
            $thongKeSao[(string) $i] = (int) ($phanBo[$i] ?? 0);
        }

        return $this->phanHoiPhanTrang(
            boPhanTrang: $boPhanTrang,
            duLieu: [
                'thong_ke_sao' => $thongKeSao,
                'danh_sach' => DanhGiaResource::collection($boPhanTrang->items())->resolve(),
            ],
            thongBao: 'Tải danh sách đánh giá thành công.'
        );
    }

    /**
     * POST /api/v1/danh-gia
     */
    public function taoDanhGia(TaoDanhGiaRequest $request): JsonResponse
    {
        $review = $this->danhGiaService->taoDanhGia($request->user(), $request->validated());

        return $this->phanHoiThanhCong(
            duLieu: (new DanhGiaResource($review))->resolve(),
            thongBao: 'Cảm ơn bạn đã gửi đánh giá sản phẩm!',
            maTrangThai: 201
        );
    }
}
