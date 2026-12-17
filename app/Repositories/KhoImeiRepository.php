<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Order;
use App\Models\ProductImei;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class KhoImeiRepository
{
    /**
     * Kiểm tra trùng lặp hàng loạt danh sách IMEI chỉ bằng 1 truy vấn whereIn.
     *
     * @param  array<int, string>  $danhSachImei
     * @return array<string, mixed>
     */
    public function kiemTraImeiTrung(array $danhSachImei): array
    {
        $sach = array_values(array_filter(
            array_map(static fn (string $v): string => trim($v), $danhSachImei),
            static fn (string $v): bool => $v !== ''
        ));

        $demTrongInput = array_count_values($sach);
        $trungTrongDanhSach = array_values(array_keys(array_filter($demTrongInput, static fn (int $c): bool => $c > 1)));

        $khongHopLe = array_values(array_filter(
            $sach,
            static fn (string $imei): bool => ! preg_match('/^[A-Za-z0-9\-]{8,30}$/', $imei)
        ));

        $duyNhat = array_values(array_unique($sach));
        $daTonTaiDb = [];

        if ($duyNhat !== []) {
            foreach (array_chunk($duyNhat, 500) as $lo) {
                $timThay = ProductImei::query()
                    ->whereIn('imei', $lo)
                    ->pluck('imei')
                    ->all();
                $daTonTaiDb = array_merge($daTonTaiDb, $timThay);
            }
        }

        $hopLe = array_values(array_diff($duyNhat, $daTonTaiDb, $khongHopLe));

        return [
            'tong_nhap' => count($sach),
            'hop_le_count' => count($hopLe),
            'hop_le' => $hopLe,
            'trung_trong_db' => $daTonTaiDb,
            'trung_trong_danh_sach' => $trungTrongDanhSach,
            'sai_dinh_dang' => $khongHopLe,
            'co_loi' => $daTonTaiDb !== [] || $trungTrongDanhSach !== [] || $khongHopLe !== [],
        ];
    }

    /**
     * Lấy danh sách IMEI đang sẵn sàng trong kho (tận dụng idx_imeis_variant_wh_status).
     */
    public function layImeiKhaDung(int $variantId, ?int $warehouseId = null, ?string $tuKhoa = null, int $gioiHan = 100): Collection
    {
        return ProductImei::query()
            ->select(['id', 'variant_id', 'warehouse_id', 'imei', 'serial_number', 'cost_price', 'status', 'created_at'])
            ->where('variant_id', $variantId)
            ->where('status', 'in_stock')
            ->when($warehouseId !== null, static fn (Builder $q) => $q->where('warehouse_id', $warehouseId))
            ->when($tuKhoa !== null && trim($tuKhoa) !== '', static function (Builder $q) use ($tuKhoa): void {
                $mau = '%'.trim($tuKhoa).'%';
                $like = $q->getConnection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
                $q->where(static fn (Builder $sub) => $sub->where('imei', $like, $mau)->orWhere('serial_number', $like, $mau));
            })
            ->with('warehouse:id,code,name')
            ->orderBy('id')
            ->limit($gioiHan)
            ->get();
    }

    /**
     * Chèn hàng loạt bản ghi IMEI theo lô an toàn cho SQL Server (tránh vượt giới hạn 2100 tham số).
     *
     * @param  array<int, array<string, mixed>>  $banGhiImeis
     */
    public function chenHangLoatImei(array $banGhiImeis, int $kichThuocLo = 100): void
    {
        foreach (array_chunk($banGhiImeis, $kichThuocLo) as $lo) {
            ProductImei::query()->insert($lo);
        }
    }

    /**
     * Danh sách tra cứu & quản lý kho IMEI phía Admin.
     *
     * @param  array<string, mixed>  $boLoc
     */
    public function layDanhSachImeiQuanTri(array $boLoc, int $moiTrang = 20): LengthAwarePaginator
    {
        $tuKhoa = trim((string) ($boLoc['tu_khoa'] ?? ''));

        return ProductImei::query()
            ->with([
                'variant:id,product_id,sku,variant_name,color,ram,storage',
                'variant.product:id,name,slug',
                'warehouse:id,code,name',
            ])
            ->when($tuKhoa !== '', static function (Builder $q) use ($tuKhoa): void {
                $mau = '%'.$tuKhoa.'%';
                $like = $q->getConnection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
                $q->where(static function (Builder $sub) use ($mau, $like): void {
                    $sub->where('imei', $like, $mau)
                        ->orWhere('serial_number', $like, $mau)
                        ->orWhereHas('variant', static fn (Builder $v) => $v->where('sku', $like, $mau)->orWhere('variant_name', $like, $mau));
                });
            })
            ->when(! empty($boLoc['warehouse_id']), static fn (Builder $q) => $q->where('warehouse_id', (int) $boLoc['warehouse_id']))
            ->when(! empty($boLoc['variant_id']), static fn (Builder $q) => $q->where('variant_id', (int) $boLoc['variant_id']))
            ->when(! empty($boLoc['status']), static fn (Builder $q) => $q->where('status', (string) $boLoc['status']))
            ->orderByDesc('id')
            ->paginate($moiTrang)
            ->withQueryString();
    }

    /**
     * Lấy các đơn hàng đã xác nhận / đang đóng gói sẵn sàng gắn IMEI xuất kho.
     */
    public function layDonHangCanXuatKho(): Collection
    {
        return Order::query()
            ->select(['id', 'order_code', 'recipient_name', 'recipient_phone', 'order_status', 'payment_status', 'total_amount', 'ordered_at'])
            ->whereIn('order_status', ['pending', 'confirmed', 'packing'])
            ->with([
                'items:id,order_id,variant_id,product_name,variant_name,sku,quantity,unit_price',
                'items.exportReceiptItems.exportImeis:id,export_receipt_item_id,imei_id',
            ])
            ->orderByDesc('ordered_at')
            ->limit(50)
            ->get();
    }
}
