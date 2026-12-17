<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ImportReceipt;
use App\Models\ImportReceiptItem;
use App\Models\ProductImei;
use App\Models\ProductVariant;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class KhoImeiSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        // 1. Nhà cung cấp chính hãng Việt Nam
        $suppliersData = [
            ['code' => 'NCC_FPTSYNNEX', 'name' => 'Công ty TNHH Phân Phối Synnex FPT', 'contact_person' => 'Nguyễn Văn Hùng', 'phone' => '02873006666', 'email' => 'sales@synnexfpt.com', 'tax_code' => '0101248141', 'address' => 'Lô B3, KCN Tân Bình, TP.HCM'],
            ['code' => 'NCC_DIGIWORLD', 'name' => 'Công ty CP Thế Giới Số (Digiworld)', 'contact_person' => 'Trần Minh Tuấn', 'phone' => '02839290059', 'email' => 'b2b@dgw.com.vn', 'tax_code' => '0302861742', 'address' => '195-197 Nguyễn Thái Bình, Quận 1, TP.HCM'],
            ['code' => 'NCC_VIETTEL', 'name' => 'Công ty TNHH MTV TM & XNK Viettel', 'contact_person' => 'Lê Hoài Nam', 'phone' => '02462660198', 'email' => 'phanphoi@viettel.com.vn', 'tax_code' => '0104831030', 'address' => 'Số 1 Giang Văn Minh, Ba Đình, Hà Nội'],
            ['code' => 'NCC_PETROSETCO', 'name' => 'Công ty CP Phân Phối PSD (Petrosetco)', 'contact_person' => 'Phạm Thu Hà', 'phone' => '02839115578', 'email' => 'contact@psd.com.vn', 'tax_code' => '0305482862', 'address' => 'Phòng 207, 1-5 Lê Duẩn, Quận 1, TP.HCM'],
        ];

        $suppliers = [];
        foreach ($suppliersData as $s) {
            $suppliers[$s['code']] = Supplier::query()->updateOrCreate(
                ['code' => $s['code']],
                array_merge($s, ['status' => 'active'])
            );
        }

        // 2. Hệ thống kho hàng
        $khoChinh = Warehouse::query()->updateOrCreate(
            ['code' => 'KHO_CHINH'],
            [
                'name' => 'Kho Trung Tâm KT Shop TP.HCM',
                'address' => '128 Trần Quang Khải, Quận 1, TP. Hồ Chí Minh',
                'phone' => '02838000001',
                'manager_id' => $admin->id,
                'is_active' => true,
            ]
        );

        $khoHaNoi = Warehouse::query()->updateOrCreate(
            ['code' => 'KHO_HANOI'],
            [
                'name' => 'Kho Miền Bắc KT Shop Hà Nội',
                'address' => '241 Xuân Thủy, Quận Cầu Giấy, Hà Nội',
                'phone' => '02438000002',
                'manager_id' => $admin->id,
                'is_active' => true,
            ]
        );

        // 3. Phiếu nhập kho chuẩn kèm IMEI 15 số duy nhất (chạy lại an toàn)
        if (! ImportReceipt::query()->where('receipt_code', 'PN20261201001')->exists()) {
            $variants = ProductVariant::query()->with('product.brand')->orderBy('id')->get();
            $receipt1 = ImportReceipt::query()->create([
                'receipt_code' => 'PN20261201001',
                'supplier_id' => $suppliers['NCC_FPTSYNNEX']->id,
                'warehouse_id' => $khoChinh->id,
                'created_by' => $admin->id,
                'import_date' => now()->subDays(18),
                'total_quantity' => 0,
                'total_amount' => 0,
                'status' => 'completed',
                'note' => 'Nhập lô hàng đầu tháng 12 chính hãng nguyên seal',
            ]);

            $receipt2 = ImportReceipt::query()->create([
                'receipt_code' => 'PN20261205002',
                'supplier_id' => $suppliers['NCC_DIGIWORLD']->id,
                'warehouse_id' => $khoHaNoi->id,
                'created_by' => $admin->id,
                'import_date' => now()->subDays(10),
                'total_quantity' => 0,
                'total_amount' => 0,
                'status' => 'completed',
                'note' => 'Bổ sung tồn kho chi nhánh Miền Bắc chuẩn bị Flash Sale',
            ]);

            $r1Qty = 0;
            $r1Amt = 0.0;
            $r2Qty = 0;
            $r2Amt = 0.0;
            $bulkImeis = [];
            $now = now();
            $imeiCounter = 100001;

            foreach ($variants as $idx => $variant) {
                // Một số biến thể có tồn kho thấp (3-4 máy) để hiển thị cảnh báo trên View v_low_stock_variants
                $qtyKho1 = ($idx % 7 === 0) ? 3 : 6;
                $qtyKho2 = ($idx % 7 === 0) ? 0 : 2;

                $item1 = ImportReceiptItem::query()->create([
                    'import_receipt_id' => $receipt1->id,
                    'variant_id' => $variant->id,
                    'quantity' => $qtyKho1,
                    'unit_cost' => $variant->cost_price,
                    'line_total' => $qtyKho1 * (float) $variant->cost_price,
                ]);
                $r1Qty += $qtyKho1;
                $r1Amt += $qtyKho1 * (float) $variant->cost_price;

                for ($i = 0; $i < $qtyKho1; $i++) {
                    $imeiStr = '358694202'.str_pad((string) $imeiCounter, 6, '0', STR_PAD_LEFT);
                    $serialStr = 'SNKT'.str_pad((string) $imeiCounter, 8, '0', STR_PAD_LEFT);
                    $imeiCounter++;
                    $bulkImeis[] = [
                        'variant_id' => $variant->id,
                        'warehouse_id' => $khoChinh->id,
                        'imei' => $imeiStr,
                        'serial_number' => $serialStr,
                        'import_receipt_item_id' => $item1->id,
                        'cost_price' => $variant->cost_price,
                        'status' => 'in_stock',
                        'note' => 'Nhập từ phiếu PN20261201001',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if ($qtyKho2 > 0) {
                    $item2 = ImportReceiptItem::query()->create([
                        'import_receipt_id' => $receipt2->id,
                        'variant_id' => $variant->id,
                        'quantity' => $qtyKho2,
                        'unit_cost' => $variant->cost_price,
                        'line_total' => $qtyKho2 * (float) $variant->cost_price,
                    ]);
                    $r2Qty += $qtyKho2;
                    $r2Amt += $qtyKho2 * (float) $variant->cost_price;

                    for ($i = 0; $i < $qtyKho2; $i++) {
                        $imeiStr = '358694202'.str_pad((string) $imeiCounter, 6, '0', STR_PAD_LEFT);
                        $serialStr = 'SNKT'.str_pad((string) $imeiCounter, 8, '0', STR_PAD_LEFT);
                        $imeiCounter++;
                        $bulkImeis[] = [
                            'variant_id' => $variant->id,
                            'warehouse_id' => $khoHaNoi->id,
                            'imei' => $imeiStr,
                            'serial_number' => $serialStr,
                            'import_receipt_item_id' => $item2->id,
                            'cost_price' => $variant->cost_price,
                            'status' => 'in_stock',
                            'note' => 'Nhập từ phiếu PN20261205002',
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }

                $variant->update([
                    'stock_quantity' => $qtyKho1 + $qtyKho2,
                    'status' => 'active',
                ]);
            }

            foreach (array_chunk($bulkImeis, 100) as $lo) {
                ProductImei::query()->insert($lo);
            }

            $receipt1->update(['total_quantity' => $r1Qty, 'total_amount' => $r1Amt]);
            $receipt2->update(['total_quantity' => $r2Qty, 'total_amount' => $r2Amt]);
        }

        // 4. Tự động nhập bổ sung IMEI cho mọi biến thể mới chưa có IMEI (giữ nguyên phiếu cũ & đơn hàng đã có)
        $bienTheThieu = ProductVariant::query()
            ->whereDoesntHave('imeis')
            ->orderBy('id')
            ->get();

        if ($bienTheThieu->isEmpty()) {
            return;
        }

        $now = now();
        $soPhieu = 'PN20261217'.str_pad((string) (ImportReceipt::query()->count() + 1), 3, '0', STR_PAD_LEFT);
        $receiptBoSung = ImportReceipt::query()->create([
            'receipt_code' => $soPhieu,
            'supplier_id' => $suppliers['NCC_PETROSETCO']->id,
            'warehouse_id' => $khoChinh->id,
            'created_by' => $admin->id,
            'import_date' => $now,
            'total_quantity' => 0,
            'total_amount' => 0,
            'status' => 'completed',
            'note' => 'Nhập bổ sung tồn kho & IMEI cho các mẫu điện thoại mới',
        ]);

        $maxImei = (string) (ProductImei::query()
            ->where('imei', 'like', '358694202%')
            ->max('imei') ?? '358694202200000');
        $counter = max(200001, (int) substr($maxImei, 9) + 1);

        $tongSl = 0;
        $tongTien = 0.0;
        $bulkBoSung = [];

        foreach ($bienTheThieu as $variant) {
            $qty = 6;
            $item = ImportReceiptItem::query()->create([
                'import_receipt_id' => $receiptBoSung->id,
                'variant_id' => $variant->id,
                'quantity' => $qty,
                'unit_cost' => $variant->cost_price,
                'line_total' => $qty * (float) $variant->cost_price,
            ]);
            $tongSl += $qty;
            $tongTien += $qty * (float) $variant->cost_price;

            for ($i = 0; $i < $qty; $i++) {
                $khoId = $i < 4 ? $khoChinh->id : $khoHaNoi->id;
                $imeiStr = '358694202'.str_pad((string) $counter, 6, '0', STR_PAD_LEFT);
                $serialStr = 'SNKT'.str_pad((string) $counter, 8, '0', STR_PAD_LEFT);
                $counter++;
                $bulkBoSung[] = [
                    'variant_id' => $variant->id,
                    'warehouse_id' => $khoId,
                    'imei' => $imeiStr,
                    'serial_number' => $serialStr,
                    'import_receipt_item_id' => $item->id,
                    'cost_price' => $variant->cost_price,
                    'status' => 'in_stock',
                    'note' => "Nhập bổ sung từ phiếu {$soPhieu}",
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            $variant->update([
                'stock_quantity' => $qty,
                'status' => 'active',
            ]);
        }

        foreach (array_chunk($bulkBoSung, 100) as $lo) {
            ProductImei::query()->insert($lo);
        }

        $receiptBoSung->update(['total_quantity' => $tongSl, 'total_amount' => $tongTien]);
    }
}
