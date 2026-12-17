<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;

final class CacheService
{
    public const KEY_DANH_MUC = 'ktshop:danh_muc_hoat_dong';

    public const KEY_THUONG_HIEU = 'ktshop:thuong_hieu_hoat_dong';

    public const KEY_BO_LOC = 'ktshop:bo_loc_san_pham';

    public const KEY_TRANG_CHU = 'ktshop:du_lieu_trang_chu';

    public const KEY_BANNER_PREFIX = 'ktshop:banners:';

    public const KEY_DASHBOARD = 'ktshop:admin_dashboard_overview';

    public const KEY_XEM_NHIEU_PREFIX = 'ktshop:san_pham_xem_nhieu:';

    public const KEY_DE_XUAT_PREFIX = 'ktshop:san_pham_de_xuat:';

    /**
     * Xóa cache danh mục và bộ lọc khi danh mục thay đổi.
     */
    public function xoaCacheDanhMuc(): void
    {
        Cache::forget(self::KEY_DANH_MUC);
        Cache::forget(self::KEY_BO_LOC);
        Cache::forget(self::KEY_TRANG_CHU);
    }

    /**
     * Xóa cache thương hiệu và bộ lọc khi hãng thay đổi.
     */
    public function xoaCacheThuongHieu(): void
    {
        Cache::forget(self::KEY_THUONG_HIEU);
        Cache::forget(self::KEY_BO_LOC);
        Cache::forget(self::KEY_TRANG_CHU);
    }

    /**
     * Xóa cache sản phẩm và dữ liệu trang chủ khi sản phẩm / biến thể / đánh giá thay đổi.
     */
    public function xoaCacheSanPham(): void
    {
        Cache::forget(self::KEY_BO_LOC);
        Cache::forget(self::KEY_TRANG_CHU);
        Cache::forget(self::KEY_DASHBOARD);
        foreach ([4, 8, 12] as $limit) {
            Cache::forget(self::KEY_XEM_NHIEU_PREFIX.$limit);
            Cache::forget(self::KEY_DE_XUAT_PREFIX.$limit);
        }
    }

    /**
     * Xóa cache banner theo mọi vị trí hiển thị.
     */
    public function xoaCacheBanner(): void
    {
        foreach (['hero_slider', 'hero_side', 'promo_strip', 'category_banner', 'tat_ca'] as $viTri) {
            Cache::forget(self::KEY_BANNER_PREFIX.$viTri);
        }
    }

    /**
     * Xóa cache thống kê dashboard khi đơn hàng hoặc kho IMEI thay đổi.
     */
    public function xoaCacheThongKe(): void
    {
        Cache::forget(self::KEY_DASHBOARD);
        Cache::forget(self::KEY_TRANG_CHU);
    }

    /**
     * Làm mới toàn bộ cache ứng dụng.
     */
    public function xoaTatCaCache(): void
    {
        $this->xoaCacheDanhMuc();
        $this->xoaCacheThuongHieu();
        $this->xoaCacheSanPham();
        $this->xoaCacheBanner();
        $this->xoaCacheThongKe();
    }
}
