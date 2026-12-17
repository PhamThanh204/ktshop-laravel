<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DonHangRepository
{
    /**
     * Danh sách đơn hàng của khách hàng.
     */
    public function layDanhSachCuaNguoiDung(int $userId, ?string $trangThai = null, int $moiTrang = 10): LengthAwarePaginator
    {
        return Order::query()
            ->where('user_id', $userId)
            ->when($trangThai !== null && $trangThai !== '', static fn (Builder $q) => $q->where('order_status', $trangThai))
            ->with([
                'items.variant.product.primaryImage:id,product_id,image_url',
                'latestPayment',
            ])
            ->orderByDesc('ordered_at')
            ->paginate($moiTrang)
            ->withQueryString();
    }

    /**
     * Chi tiết đơn hàng theo mã đơn (order_code).
     */
    public function layChiTietTheoMaDon(string $orderCode, ?int $userId = null): ?Order
    {
        return Order::query()
            ->where('order_code', $orderCode)
            ->when($userId !== null, static fn (Builder $q) => $q->where('user_id', $userId))
            ->with([
                'user:id,full_name,email,phone',
                'coupon:id,code,name',
                'items.variant.product.primaryImage:id,product_id,image_url',
                'items.review',
                'items.exportReceiptItems.exportImeis.imei',
                'payments',
                'statusHistory.changer:id,full_name,role',
            ])
            ->first();
    }

    /**
     * Chi tiết đơn hàng theo ID.
     */
    public function layChiTietTheoId(int $orderId, ?int $userId = null): ?Order
    {
        return Order::query()
            ->where('id', $orderId)
            ->when($userId !== null, static fn (Builder $q) => $q->where('user_id', $userId))
            ->with([
                'user:id,full_name,email,phone',
                'coupon:id,code,name',
                'items.variant.product.primaryImage:id,product_id,image_url',
                'items.exportReceiptItems.exportImeis.imei',
                'payments',
                'statusHistory.changer:id,full_name,role',
                'exportReceipts.items.exportImeis.imei',
            ])
            ->first();
    }

    /**
     * Danh sách đơn hàng cho khu vực Quản trị (lọc theo từ khóa, trạng thái, thanh toán).
     *
     * @param  array<string, mixed>  $boLoc
     */
    public function layDanhSachQuanTri(array $boLoc, int $moiTrang = 15): LengthAwarePaginator
    {
        $tuKhoa = trim((string) ($boLoc['tu_khoa'] ?? ''));

        return Order::query()
            ->with([
                'user:id,full_name,email,phone',
                'latestPayment:id,order_id,status,payment_method,paid_at',
            ])
            ->withCount('items')
            ->when($tuKhoa !== '', static function (Builder $q) use ($tuKhoa): void {
                $mau = '%'.$tuKhoa.'%';
                $like = $q->getConnection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
                $q->where(static function (Builder $sub) use ($mau, $like): void {
                    $sub->where('order_code', $like, $mau)
                        ->orWhere('recipient_name', $like, $mau)
                        ->orWhere('recipient_phone', $like, $mau);
                });
            })
            ->when(! empty($boLoc['order_status']), static fn (Builder $q) => $q->where('order_status', $boLoc['order_status']))
            ->when(! empty($boLoc['payment_status']), static fn (Builder $q) => $q->where('payment_status', $boLoc['payment_status']))
            ->when(! empty($boLoc['payment_method']), static fn (Builder $q) => $q->where('payment_method', $boLoc['payment_method']))
            ->orderByDesc('ordered_at')
            ->paginate($moiTrang)
            ->withQueryString();
    }

    /**
     * Tra cứu bảo hành điện tử theo IMEI, Serial, Số điện thoại mua hàng hoặc Mã đơn hàng.
     *
     * @return array<int, array<string, mixed>>
     */
    public function traCuuBaoHanh(string $tuKhoa): array
    {
        $sach = trim($tuKhoa);
        if ($sach === '') {
            return [];
        }

        $rows = DB::table('product_imeis as pi')
            ->join('product_variants as pv', 'pv.id', '=', 'pi.variant_id')
            ->join('products as p', 'p.id', '=', 'pv.product_id')
            ->join('brands as b', 'b.id', '=', 'p.brand_id')
            ->leftJoin('export_receipt_imeis as eri', 'eri.imei_id', '=', 'pi.id')
            ->leftJoin('export_receipt_items as erit', 'erit.id', '=', 'eri.export_receipt_item_id')
            ->leftJoin('export_receipts as er', 'er.id', '=', 'erit.export_receipt_id')
            ->leftJoin('orders as o', 'o.id', '=', 'er.order_id')
            ->select([
                'pi.id as imei_id',
                'pi.imei',
                'pi.serial_number',
                'pi.status as imei_status',
                'pi.warranty_start_date',
                'pi.warranty_end_date',
                'p.id as product_id',
                'p.name as product_name',
                'p.slug as product_slug',
                'p.warranty_months',
                'b.name as brand_name',
                'pv.variant_name',
                'pv.sku',
                'pv.color',
                'pv.ram',
                'pv.storage',
                'o.order_code',
                'o.recipient_name',
                'o.recipient_phone',
                'o.ordered_at',
            ])
            ->where(static function ($q) use ($sach): void {
                $q->where('pi.imei', $sach)
                    ->orWhere('pi.serial_number', $sach)
                    ->orWhere('o.order_code', $sach)
                    ->orWhere('o.recipient_phone', $sach);
            })
            ->orderByDesc('pi.updated_at')
            ->limit(20)
            ->get();

        $today = now()->startOfDay();

        return $rows->map(static function (object $r) use ($today): array {
            $conHan = false;
            $soNgayConLai = 0;

            if ($r->warranty_end_date !== null) {
                $endDate = \Illuminate\Support\Carbon::parse($r->warranty_end_date)->endOfDay();
                $conHan = $endDate->greaterThanOrEqualTo($today);
                $soNgayConLai = $conHan ? (int) $today->diffInDays($endDate) : 0;
            }

            $sdtChe = $r->recipient_phone
                ? substr((string) $r->recipient_phone, 0, 3).'****'.substr((string) $r->recipient_phone, -3)
                : null;

            return [
                'imei' => (string) $r->imei,
                'serial_number' => $r->serial_number,
                'trang_thai_imei' => (string) $r->imei_status,
                'san_pham' => (string) $r->product_name,
                'slug' => (string) $r->product_slug,
                'thuong_hieu' => (string) $r->brand_name,
                'bien_the' => (string) $r->variant_name,
                'sku' => (string) $r->sku,
                'mau_sac' => $r->color,
                'bao_hanh_thang' => (int) $r->warranty_months,
                'ngay_kich_hoat' => $r->warranty_start_date,
                'ngay_het_han' => $r->warranty_end_date,
                'con_bao_hanh' => $conHan,
                'so_ngay_con_lai' => $soNgayConLai,
                'ma_don_hang' => $r->order_code,
                'khach_hang' => $r->recipient_name,
                'so_dien_thoai_che' => $sdtChe,
                'ngay_mua' => $r->ordered_at,
            ];
        })->all();
    }
}
