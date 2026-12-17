<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Services\CacheService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ThongKeRepository
{
    /**
     * Lấy chỉ số KPI tổng quan từ View SQL Server v_dashboard_overview.
     *
     * @return array<string, mixed>
     */
    public function layTongQuanDashboard(): array
    {
        return Cache::remember(
            CacheService::KEY_DASHBOARD,
            300,
            static function (): array {
                $row = DB::table('v_dashboard_overview')->first();

                return [
                    'tong_khach_hang' => (int) ($row->total_customers ?? 0),
                    'san_pham_dang_ban' => (int) ($row->total_active_products ?? 0),
                    'tong_don_hang' => (int) ($row->total_orders ?? 0),
                    'don_cho_xac_nhan' => (int) ($row->pending_orders ?? 0),
                    'tong_doanh_thu' => (float) ($row->total_revenue ?? 0),
                    'loi_nhuan_gop' => (float) ($row->gross_profit ?? 0),
                    'tong_imei_trong_kho' => (int) ($row->total_imeis_in_stock ?? 0),
                ];
            }
        );
    }

    /**
     * Lấy doanh thu theo ngày từ View SQL Server v_revenue_by_day.
     */
    public function layDoanhThuTheoNgay(int $soNgay = 30): Collection
    {
        $tuNgay = now()->subDays($soNgay)->toDateString();

        return DB::table('v_revenue_by_day')
            ->where('order_date', '>=', $tuNgay)
            ->orderBy('order_date')
            ->get()
            ->map(static fn (object $r): array => [
                'ngay' => (string) $r->order_date,
                'so_don' => (int) $r->total_orders,
                'doanh_thu' => (float) $r->revenue,
                'giam_gia' => (float) $r->total_discount,
            ]);
    }

    /**
     * Lấy top sản phẩm bán chạy từ View SQL Server v_top_selling_products.
     */
    public function laySanPhamBanChay(int $gioiHan = 8): Collection
    {
        return DB::table('v_top_selling_products')
            ->orderByDesc('total_quantity_sold')
            ->orderByDesc('total_revenue')
            ->limit($gioiHan)
            ->get()
            ->map(static fn (object $r): array => [
                'product_id' => (int) $r->product_id,
                'ten_san_pham' => (string) $r->product_name,
                'thuong_hieu' => (string) $r->brand_name,
                'danh_muc' => (string) $r->category_name,
                'so_luong_ban' => (int) $r->total_quantity_sold,
                'doanh_thu' => (float) $r->total_revenue,
            ]);
    }

    /**
     * Lấy biến thể sắp hết hàng (<= 5 máy) từ View SQL Server v_low_stock_variants.
     */
    public function layBienTheTonKhoThap(int $gioiHan = 10): Collection
    {
        return DB::table('v_low_stock_variants')
            ->orderBy('stock_quantity')
            ->limit($gioiHan)
            ->get()
            ->map(static fn (object $r): array => [
                'variant_id' => (int) $r->variant_id,
                'sku' => (string) $r->sku,
                'ten_san_pham' => (string) $r->product_name,
                'ten_bien_the' => (string) $r->variant_name,
                'ton_kho' => (int) $r->stock_quantity,
                'trang_thai' => (string) $r->status,
            ]);
    }

    /**
     * Phân bổ đơn hàng theo trạng thái.
     */
    public function layPhanBoTrangThaiDonHang(): Collection
    {
        return DB::table('orders')
            ->selectRaw('order_status, COUNT(*) as so_luong, COALESCE(SUM(total_amount), 0) as tong_tien')
            ->groupBy('order_status')
            ->get();
    }
}
