<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\NhapKhoImeiRequest;
use App\Http\Requests\XuatKhoImeiRequest;
use App\Http\Resources\DanhGiaResource;
use App\Http\Resources\DonHangResource;
use App\Http\Resources\ImeiResource;
use App\Models\Order;
use App\Models\ProductReview;
use App\Repositories\KhoImeiRepository;
use App\Repositories\ThongKeRepository;
use App\Services\DanhGiaService;
use App\Services\DatHangService;
use App\Services\KhoImeiService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class QuanTriApiController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly ThongKeRepository $thongKeRepo,
        private readonly KhoImeiRepository $khoImeiRepo,
        private readonly KhoImeiService $khoImeiService,
        private readonly DatHangService $datHangService,
        private readonly DanhGiaService $danhGiaService,
    ) {}

    /**
     * GET /api/v1/quan-tri/thong-ke
     */
    public function thongKe(Request $request): JsonResponse
    {
        $soNgay = max(7, min(90, (int) $request->query('so_ngay', 30)));

        return $this->phanHoiThanhCong(
            duLieu: [
                'tong_quan' => $this->thongKeRepo->layTongQuanDashboard(),
                'doanh_thu_theo_ngay' => $this->thongKeRepo->layDoanhThuTheoNgay($soNgay)->values()->all(),
                'san_pham_ban_chay' => $this->thongKeRepo->laySanPhamBanChay(8)->values()->all(),
                'ton_kho_thap' => $this->thongKeRepo->layBienTheTonKhoThap(10)->values()->all(),
                'phan_bo_don_hang' => $this->thongKeRepo->layPhanBoTrangThaiDonHang()->values()->all(),
            ],
            thongBao: 'Tải dữ liệu thống kê quản trị thành công.'
        );
    }

    /**
     * POST /api/v1/quan-tri/imei/kiem-tra-trung
     */
    public function kiemTraImeiTrung(Request $request): JsonResponse
    {
        $raw = $request->input('imeis', []);
        $danhSach = [];

        if (is_string($raw)) {
            $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
            foreach ($lines as $line) {
                $parts = explode(',', trim($line), 2);
                if (trim($parts[0]) !== '') {
                    $danhSach[] = trim($parts[0]);
                }
            }
        } elseif (is_array($raw)) {
            $danhSach = array_map(static fn ($v): string => trim((string) $v), $raw);
        }

        $ketQua = $this->khoImeiRepo->kiemTraImeiTrung($danhSach);

        return $this->phanHoiThanhCong(
            duLieu: $ketQua,
            thongBao: $ketQua['co_loi']
                ? 'Phát hiện IMEI trùng lặp hoặc sai định dạng.'
                : "Tất cả {$ketQua['hop_le_count']} mã IMEI đều hợp lệ và sẵn sàng nhập kho."
        );
    }

    /**
     * GET /api/v1/quan-tri/imei/kha-dung?variant_id=...&warehouse_id=...
     */
    public function imeiKhaDung(Request $request): JsonResponse
    {
        $variantId = (int) $request->query('variant_id', 0);
        if ($variantId <= 0) {
            return $this->phanHoiLoi('Thiếu tham số variant_id.', 422);
        }

        $warehouseId = $request->query('warehouse_id') ? (int) $request->query('warehouse_id') : null;
        $tuKhoa = $request->query('q') ? (string) $request->query('q') : null;
        $imeis = $this->khoImeiRepo->layImeiKhaDung($variantId, $warehouseId, $tuKhoa, 200);

        return $this->phanHoiThanhCong(
            duLieu: ImeiResource::collection($imeis)->resolve(),
            thongBao: 'Tải danh sách IMEI khả dụng thành công.'
        );
    }

    /**
     * GET /api/v1/quan-tri/don-hang/{id}/chi-tiet-xuat
     */
    public function chiTietDonCanXuat(Request $request, int $id): JsonResponse
    {
        $warehouseId = $request->query('warehouse_id') ? (int) $request->query('warehouse_id') : null;
        $order = Order::query()
            ->with(['items.exportReceiptItems.exportImeis'])
            ->findOrFail($id);

        $dongXuat = $order->items->map(function ($item) use ($warehouseId): array {
            $daXuat = $item->exportReceiptItems->sum(static fn ($eri) => $eri->exportImeis->count());
            $conCan = max(0, (int) $item->quantity - (int) $daXuat);
            $imeis = $this->khoImeiRepo->layImeiKhaDung((int) $item->variant_id, $warehouseId, null, 100);

            return [
                'order_item_id' => (int) $item->id,
                'variant_id' => (int) $item->variant_id,
                'product_name' => $item->product_name,
                'variant_name' => $item->variant_name,
                'sku' => $item->sku,
                'so_luong_dat' => (int) $item->quantity,
                'da_xuat' => (int) $daXuat,
                'con_can_xuat' => $conCan,
                'unit_price' => (float) $item->unit_price,
                'imei_kha_dung' => ImeiResource::collection($imeis)->resolve(),
            ];
        })->values()->all();

        return $this->phanHoiThanhCong([
            'order_id' => (int) $order->id,
            'order_code' => $order->order_code,
            'recipient_name' => $order->recipient_name,
            'items' => $dongXuat,
        ], 'Nạp chi tiết đơn hàng xuất kho thành công.');
    }

    /**
     * POST /api/v1/quan-tri/nhap-kho
     */
    public function nhapKho(NhapKhoImeiRequest $request): JsonResponse
    {
        try {
            $phieu = $this->khoImeiService->hoanTatPhieuNhapKhoImei($request->validated(), $request->user());

            return $this->phanHoiThanhCong(
                duLieu: [
                    'id' => (int) $phieu->id,
                    'receipt_code' => $phieu->receipt_code,
                    'total_quantity' => (int) $phieu->total_quantity,
                    'total_amount' => (float) $phieu->total_amount,
                    'redirect_url' => url("/quan-tri/phieu-nhap/{$phieu->id}"),
                ],
                thongBao: "Hoàn tất phiếu nhập kho {$phieu->receipt_code} với {$phieu->total_quantity} mã IMEI.",
                maTrangThai: 201
            );
        } catch (RuntimeException $e) {
            return $this->phanHoiLoi($e->getMessage(), $e->getCode() ?: 422);
        }
    }

    /**
     * POST /api/v1/quan-tri/xuat-kho
     */
    public function xuatKho(XuatKhoImeiRequest $request): JsonResponse
    {
        try {
            $phieu = $this->khoImeiService->hoanTatPhieuXuatKhoImei($request->validated(), $request->user());

            return $this->phanHoiThanhCong(
                duLieu: [
                    'id' => (int) $phieu->id,
                    'receipt_code' => $phieu->receipt_code,
                    'total_quantity' => (int) $phieu->total_quantity,
                    'total_amount' => (float) $phieu->total_amount,
                    'redirect_url' => url("/quan-tri/phieu-xuat/{$phieu->id}"),
                ],
                thongBao: "Hoàn tất phiếu xuất kho {$phieu->receipt_code} ({$phieu->total_quantity} máy đã gắn IMEI & kích hoạt bảo hành).",
                maTrangThai: 201
            );
        } catch (RuntimeException $e) {
            return $this->phanHoiLoi($e->getMessage(), $e->getCode() ?: 422);
        }
    }

    /**
     * PATCH /api/v1/quan-tri/don-hang/{id}/trang-thai
     */
    public function capNhatTrangThaiDon(Request $request, int $id): JsonResponse
    {
        $duLieu = $request->validate([
            'order_status' => ['required', 'in:pending,confirmed,packing,shipping,delivered,cancelled,returned'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'order_status.required' => 'Vui lòng chọn trạng thái đơn hàng.',
            'order_status.in' => 'Trạng thái đơn hàng không hợp lệ.',
        ]);

        $order = Order::query()->findOrFail($id);

        try {
            $donMoi = $this->datHangService->capNhatTrangThaiDonHang(
                $order,
                (string) $duLieu['order_status'],
                $duLieu['note'] ?? null,
                $request->user()
            );

            return $this->phanHoiThanhCong(
                duLieu: (new DonHangResource($donMoi))->resolve(),
                thongBao: "Đã cập nhật trạng thái đơn {$donMoi->order_code}."
            );
        } catch (RuntimeException $e) {
            return $this->phanHoiLoi($e->getMessage(), $e->getCode() ?: 422);
        }
    }

    /**
     * PATCH /api/v1/quan-tri/danh-gia/{id}/phan-hoi
     */
    public function phanHoiDanhGia(Request $request, int $id): JsonResponse
    {
        $duLieu = $request->validate([
            'admin_reply' => ['nullable', 'string', 'max:2000'],
            'status' => ['nullable', 'in:pending,approved,hidden'],
        ]);

        $review = ProductReview::query()->findOrFail($id);

        try {
            $ketQua = $this->danhGiaService->phanHoiDanhGia(
                $review,
                $duLieu['admin_reply'] ?? null,
                $duLieu['status'] ?? null
            );

            return $this->phanHoiThanhCong(
                duLieu: (new DanhGiaResource($ketQua))->resolve(),
                thongBao: 'Đã lưu phản hồi đánh giá thành công.'
            );
        } catch (RuntimeException $e) {
            return $this->phanHoiLoi($e->getMessage(), $e->getCode() ?: 422);
        }
    }
}
