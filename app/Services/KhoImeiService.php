<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ExportReceipt;
use App\Models\ExportReceiptImei;
use App\Models\ExportReceiptItem;
use App\Models\ImportReceipt;
use App\Models\ImportReceiptItem;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductImei;
use App\Models\ProductVariant;
use App\Models\User;
use App\Repositories\KhoImeiRepository;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class KhoImeiService
{
    public function __construct(
        private readonly KhoImeiRepository $khoImeiRepo,
        private readonly CacheService $cacheService,
        private readonly XacThucOtpService $otpService,
    ) {}

    /**
     * Lập và hoàn tất phiếu nhập kho hàng loạt IMEI (Bulk insert trong 1 DB::transaction).
     *
     * @param  array<string, mixed>  $duLieu
     */
    public function hoanTatPhieuNhapKhoImei(array $duLieu, User $quanTri): ImportReceipt
    {
        $itemsInput = $duLieu['items'] ?? [];
        if (! is_array($itemsInput) || $itemsInput === []) {
            throw new RuntimeException('Phiếu nhập kho cần ít nhất 1 dòng sản phẩm kèm danh sách IMEI.', 422);
        }

        // Gom toàn bộ IMEI từ mọi dòng để kiểm tra trùng bằng 1 câu whereIn duy nhất
        $tatCaImei = [];
        $dongDaParse = [];

        foreach ($itemsInput as $idx => $dong) {
            $variantId = (int) ($dong['variant_id'] ?? 0);
            $unitCost = (float) ($dong['unit_cost'] ?? 0);
            $danhSachImeiThô = $this->tachDanhSachImei($dong['imeis'] ?? '');

            if ($variantId <= 0 || $danhSachImeiThô === []) {
                throw new RuntimeException('Dòng #'.($idx + 1).' thiếu biến thể hoặc danh sách IMEI.', 422);
            }

            foreach ($danhSachImeiThô as $cap) {
                $tatCaImei[] = $cap['imei'];
            }

            $dongDaParse[] = [
                'variant_id' => $variantId,
                'unit_cost' => $unitCost,
                'imeis' => $danhSachImeiThô,
            ];
        }

        $kiemTra = $this->khoImeiRepo->kiemTraImeiTrung($tatCaImei);
        if ($kiemTra['co_loi']) {
            $chiTiet = [];
            if ($kiemTra['trung_trong_db'] !== []) {
                $chiTiet[] = 'Đã tồn tại trong kho: '.implode(', ', array_slice($kiemTra['trung_trong_db'], 0, 5));
            }
            if ($kiemTra['trung_trong_danh_sach'] !== []) {
                $chiTiet[] = 'Trùng lặp trong phiếu nhập: '.implode(', ', array_slice($kiemTra['trung_trong_danh_sach'], 0, 5));
            }
            if ($kiemTra['sai_dinh_dang'] !== []) {
                $chiTiet[] = 'Sai định dạng IMEI: '.implode(', ', array_slice($kiemTra['sai_dinh_dang'], 0, 5));
            }
            throw new RuntimeException('Không thể lưu phiếu nhập kho. '.implode(' | ', $chiTiet), 422);
        }

        $phieu = DB::transaction(function () use ($duLieu, $dongDaParse, $quanTri): ImportReceipt {
            $maPhieu = 'PN'.date('ymdHis').random_int(10, 99);
            $warehouseId = (int) $duLieu['warehouse_id'];

            $receipt = ImportReceipt::query()->create([
                'receipt_code' => $maPhieu,
                'supplier_id' => (int) $duLieu['supplier_id'],
                'warehouse_id' => $warehouseId,
                'created_by' => $quanTri->id,
                'import_date' => now(),
                'total_quantity' => 0,
                'total_amount' => 0,
                'status' => 'completed',
                'note' => isset($duLieu['note']) ? trim((string) $duLieu['note']) : null,
            ]);

            $tongSoLuong = 0;
            $tongTien = 0.0;
            $banGhiBulkImeis = [];
            $now = now();

            foreach ($dongDaParse as $dong) {
                $qty = count($dong['imeis']);
                $lineTotal = $qty * $dong['unit_cost'];
                $tongSoLuong += $qty;
                $tongTien += $lineTotal;

                $item = ImportReceiptItem::query()->create([
                    'import_receipt_id' => $receipt->id,
                    'variant_id' => $dong['variant_id'],
                    'quantity' => $qty,
                    'unit_cost' => $dong['unit_cost'],
                    'line_total' => $lineTotal,
                ]);

                foreach ($dong['imeis'] as $cap) {
                    $banGhiBulkImeis[] = [
                        'variant_id' => $dong['variant_id'],
                        'warehouse_id' => $warehouseId,
                        'imei' => $cap['imei'],
                        'serial_number' => $cap['serial'],
                        'import_receipt_item_id' => $item->id,
                        'cost_price' => $dong['unit_cost'],
                        'status' => 'in_stock',
                        'note' => "Nhập từ phiếu {$maPhieu}",
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                // Cộng tồn kho và cập nhật giá vốn biến thể
                $variant = ProductVariant::query()->lockForUpdate()->findOrFail($dong['variant_id']);
                $variant->update([
                    'stock_quantity' => $variant->stock_quantity + $qty,
                    'cost_price' => $dong['unit_cost'] > 0 ? $dong['unit_cost'] : $variant->cost_price,
                    'status' => $variant->status === 'out_of_stock' ? 'active' : $variant->status,
                ]);
            }

            // Chèn hàng loạt theo lô 100 dòng
            $this->khoImeiRepo->chenHangLoatImei($banGhiBulkImeis, 100);

            $receipt->update([
                'total_quantity' => $tongSoLuong,
                'total_amount' => $tongTien,
            ]);

            return $receipt->load(['supplier', 'warehouse', 'items.variant.product']);
        });

        $this->cacheService->xoaCacheSanPham();
        $this->cacheService->xoaCacheThongKe();

        // Tự động gửi Email Chứng nhận bảo hành điện tử & Mã IMEI 15 số khi xuất kho bán hàng gắn đơn
        if ($exportType === 'sale' && $phieu->order_id !== null) {
            $donHangMoi = Order::query()->find((int) $phieu->order_id);
            if ($donHangMoi !== null) {
                $this->otpService->guiEmailChungNhanBaoHanh($donHangMoi);
            }
        }

        return $phieu;
    }

    /**
     * Lập và hoàn tất phiếu xuất kho gắn IMEI (khóa kiểm tra in_stock theo tập hợp, kích hoạt bảo hành điện tử, trừ tồn kho).
     *
     * @param  array<string, mixed>  $duLieu
     */
    public function hoanTatPhieuXuatKhoImei(array $duLieu, User $quanTri): ExportReceipt
    {
        $itemsInput = $duLieu['items'] ?? [];
        if (! is_array($itemsInput) || $itemsInput === []) {
            throw new RuntimeException('Phiếu xuất kho cần ít nhất 1 dòng sản phẩm kèm danh sách IMEI.', 422);
        }

        $exportType = (string) ($duLieu['export_type'] ?? 'sale');
        $warehouseId = (int) $duLieu['warehouse_id'];
        $orderId = ! empty($duLieu['order_id']) ? (int) $duLieu['order_id'] : null;

        $tatCaImeiIds = [];
        foreach ($itemsInput as $dong) {
            $ids = array_map('intval', (array) ($dong['imei_ids'] ?? []));
            $tatCaImeiIds = array_merge($tatCaImeiIds, $ids);
        }
        $tatCaImeiIds = array_values(array_unique(array_filter($tatCaImeiIds)));

        if ($tatCaImeiIds === []) {
            throw new RuntimeException('Vui lòng chọn ít nhất 1 mã IMEI để xuất kho.', 422);
        }

        $trangThaiImeiDich = match ($exportType) {
            'warranty' => 'warranty',
            'return_supplier' => 'returned_to_supplier',
            'damaged' => 'defective',
            default => 'sold',
        };

        $phieu = DB::transaction(function () use ($duLieu, $itemsInput, $tatCaImeiIds, $exportType, $warehouseId, $orderId, $trangThaiImeiDich, $quanTri): ExportReceipt {
            // 1 truy vấn tập hợp kiểm tra toàn bộ IMEI đang in_stock đúng kho
            $imeisHopLe = ProductImei::query()
                ->whereIn('id', $tatCaImeiIds)
                ->where('status', 'in_stock')
                ->where('warehouse_id', $warehouseId)
                ->with('variant.product:id,warranty_months')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($imeisHopLe->count() !== count($tatCaImeiIds)) {
                throw new RuntimeException('Một số mã IMEI không còn ở trạng thái sẵn sàng (in_stock) trong kho đã chọn. Vui lòng tải lại danh sách IMEI.', 422);
            }

            $maPhieu = 'PX'.date('ymdHis').random_int(10, 99);

            $receipt = ExportReceipt::query()->create([
                'receipt_code' => $maPhieu,
                'warehouse_id' => $warehouseId,
                'order_id' => $orderId,
                'export_type' => $exportType,
                'created_by' => $quanTri->id,
                'export_date' => now(),
                'total_quantity' => 0,
                'total_amount' => 0,
                'status' => 'completed',
                'note' => isset($duLieu['note']) ? trim((string) $duLieu['note']) : null,
            ]);

            $tongSoLuong = 0;
            $tongTien = 0.0;
            $bulkExportImeis = [];
            $today = now()->toDateString();
            $now = now();
            $soLuongTheoBienThe = [];
            $soLuongTheoSanPham = [];

            foreach ($itemsInput as $dong) {
                $variantId = (int) $dong['variant_id'];
                $orderItemId = ! empty($dong['order_item_id']) ? (int) $dong['order_item_id'] : null;
                $imeiIds = array_values(array_unique(array_map('intval', (array) ($dong['imei_ids'] ?? []))));

                if ($imeiIds === []) {
                    continue;
                }

                foreach ($imeiIds as $imeiId) {
                    $imeiModel = $imeisHopLe->get($imeiId);
                    if ($imeiModel === null || (int) $imeiModel->variant_id !== $variantId) {
                        throw new RuntimeException("Mã IMEI #{$imeiId} không thuộc biến thể đã chọn.", 422);
                    }
                }

                $firstVariant = $imeisHopLe->get($imeiIds[0])->variant;
                $unitPrice = isset($dong['unit_price']) && (float) $dong['unit_price'] > 0
                    ? (float) $dong['unit_price']
                    : (float) $firstVariant->sale_price;

                $qty = count($imeiIds);
                $lineTotal = $qty * $unitPrice;
                $tongSoLuong += $qty;
                $tongTien += $lineTotal;

                $expItem = ExportReceiptItem::query()->create([
                    'export_receipt_id' => $receipt->id,
                    'variant_id' => $variantId,
                    'order_item_id' => $orderItemId,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ]);

                foreach ($imeiIds as $imeiId) {
                    $bulkExportImeis[] = [
                        'export_receipt_item_id' => $expItem->id,
                        'imei_id' => $imeiId,
                        'created_at' => $now,
                    ];
                }

                $soLuongTheoBienThe[$variantId] = ($soLuongTheoBienThe[$variantId] ?? 0) + $qty;
                $productId = (int) $firstVariant->product_id;
                $soLuongTheoSanPham[$productId] = ($soLuongTheoSanPham[$productId] ?? 0) + $qty;

                // Cập nhật hàng loạt trạng thái IMEI + bảo hành điện tử theo từng dòng biến thể
                $warrantyMonths = (int) ($firstVariant->product?->warranty_months ?? 12);
                $capNhatImei = [
                    'status' => $trangThaiImeiDich,
                    'updated_at' => $now,
                ];
                if ($exportType === 'sale') {
                    $capNhatImei['warranty_start_date'] = $today;
                    $capNhatImei['warranty_end_date'] = now()->addMonths($warrantyMonths)->toDateString();
                }

                ProductImei::query()->whereIn('id', $imeiIds)->update($capNhatImei);
            }

            if ($bulkExportImeis !== []) {
                foreach (array_chunk($bulkExportImeis, 200) as $lo) {
                    ExportReceiptImei::query()->insert($lo);
                }
            }

            // Trừ tồn kho biến thể & tăng lượt bán sản phẩm
            foreach ($soLuongTheoBienThe as $vId => $soTru) {
                $variant = ProductVariant::query()->lockForUpdate()->findOrFail($vId);
                $tonMoi = max(0, $variant->stock_quantity - $soTru);
                $variant->update([
                    'stock_quantity' => $tonMoi,
                    'status' => $tonMoi === 0 ? 'out_of_stock' : $variant->status,
                ]);
            }

            if ($exportType === 'sale') {
                foreach ($soLuongTheoSanPham as $pId => $soBan) {
                    Product::query()->where('id', $pId)->increment('sold_count', $soBan);
                }
            }

            $receipt->update([
                'total_quantity' => $tongSoLuong,
                'total_amount' => $tongTien,
            ]);

            // Nếu xuất kho gắn với đơn hàng, tự động cập nhật sang Đang đóng gói (packing)
            if ($orderId !== null) {
                $order = Order::query()->find($orderId);
                if ($order !== null && in_array($order->order_status, ['pending', 'confirmed'], true)) {
                    $oldStatus = $order->order_status;
                    $order->update([
                        'order_status' => 'packing',
                        'confirmed_at' => $order->confirmed_at ?? now(),
                    ]);
                    OrderStatusHistory::query()->create([
                        'order_id' => $order->id,
                        'old_status' => $oldStatus,
                        'new_status' => 'packing',
                        'note' => "Đã xuất kho {$tongSoLuong} máy gắn IMEI theo phiếu {$maPhieu}.",
                        'changed_by' => $quanTri->id,
                    ]);
                }
            }

            return $receipt->load(['warehouse', 'order', 'items.variant.product', 'items.exportImeis.imei']);
        });

        $this->cacheService->xoaCacheSanPham();
        $this->cacheService->xoaCacheThongKe();

        // Tự động gửi Email Chứng nhận bảo hành điện tử & Mã IMEI 15 số khi xuất kho bán hàng gắn đơn
        if ($exportType === 'sale' && $phieu->order_id !== null) {
            $donHangMoi = Order::query()->find((int) $phieu->order_id);
            if ($donHangMoi !== null) {
                $this->otpService->guiEmailChungNhanBaoHanh($donHangMoi);
            }
        }

        return $phieu;
    }

    /**
     * Tách chuỗi danh sách IMEI (mỗi dòng 1 IMEI hoặc định dạng "IMEI,SERIAL").
     *
     * @return array<int, array{imei: string, serial: ?string}>
     */
    private function tachDanhSachImei(string|array $dauVao): array
    {
        $dongList = is_array($dauVao)
            ? $dauVao
            : (preg_split('/\r\n|\r|\n/', $dauVao) ?: []);

        $ketQua = [];
        foreach ($dongList as $dong) {
            if (is_array($dong)) {
                $imei = trim((string) ($dong['imei'] ?? ''));
                $serial = isset($dong['serial_number']) && trim((string) $dong['serial_number']) !== ''
                    ? trim((string) $dong['serial_number'])
                    : null;
            } else {
                $sach = trim((string) $dong);
                if ($sach === '') {
                    continue;
                }
                $tach = array_map('trim', explode(',', $sach, 2));
                $imei = $tach[0] ?? '';
                $serial = isset($tach[1]) && $tach[1] !== '' ? $tach[1] : null;
            }

            if ($imei !== '') {
                $ketQua[] = ['imei' => $imei, 'serial' => $serial];
            }
        }

        return $ketQua;
    }
}
