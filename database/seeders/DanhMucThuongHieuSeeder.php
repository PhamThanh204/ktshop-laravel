<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\BannerQuangCao;
use App\Models\Brand;
use App\Models\Category;
use App\Models\ProductFeature;
use App\Models\SpecAttribute;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class DanhMucThuongHieuSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Điện thoại iPhone', 'slug' => 'dien-thoai-iphone', 'description' => 'iPhone chính hãng VN/A bảo hành Apple Việt Nam', 'sort_order' => 1],
            ['name' => 'Điện thoại Android', 'slug' => 'dien-thoai-android', 'description' => 'Flagship và tầm trung Samsung, Xiaomi, OPPO, Vivo, Realme', 'sort_order' => 2],
            ['name' => 'Điện thoại Gập cao cấp', 'slug' => 'dien-thoai-gap-cao-cap', 'description' => 'Galaxy Z Fold, HONOR Magic V siêu mỏng nhẹ', 'sort_order' => 3],
            ['name' => 'Điện thoại Chơi game', 'slug' => 'dien-thoai-choi-game', 'description' => 'Chip flagship, tản nhiệt buồng hơi, màn hình 144Hz–165Hz', 'sort_order' => 4],
            ['name' => 'Điện thoại Pin trâu 5G', 'slug' => 'dien-thoai-pin-trau-5g', 'description' => 'Pin từ 5000mAh–6000mAh, sạc siêu nhanh, kết nối 5G tốc độ cao', 'sort_order' => 5],
        ];

        foreach ($categories as $cat) {
            Category::query()->updateOrCreate(
                ['slug' => $cat['slug']],
                array_merge($cat, ['is_active' => true])
            );
        }

        $brands = [
            ['name' => 'Apple', 'slug' => 'apple', 'logo_url' => '/hinh_anh/thuong_hieu/apple.png', 'country' => 'Hoa Kỳ'],
            ['name' => 'Samsung', 'slug' => 'samsung', 'logo_url' => '/hinh_anh/thuong_hieu/samsung.png', 'country' => 'Hàn Quốc'],
            ['name' => 'Xiaomi', 'slug' => 'xiaomi', 'logo_url' => '/hinh_anh/thuong_hieu/xiaomi.png', 'country' => 'Trung Quốc'],
            ['name' => 'OPPO', 'slug' => 'oppo', 'logo_url' => '/hinh_anh/thuong_hieu/oppo.png', 'country' => 'Trung Quốc'],
            ['name' => 'Vivo', 'slug' => 'vivo', 'logo_url' => '/hinh_anh/thuong_hieu/vivo.png', 'country' => 'Trung Quốc'],
            ['name' => 'Realme', 'slug' => 'realme', 'logo_url' => '/hinh_anh/thuong_hieu/realme.png', 'country' => 'Trung Quốc'],
            ['name' => 'HONOR', 'slug' => 'honor', 'logo_url' => '/hinh_anh/thuong_hieu/honor.png', 'country' => 'Trung Quốc'],
            ['name' => 'ASUS', 'slug' => 'asus', 'logo_url' => '/hinh_anh/thuong_hieu/asus.png', 'country' => 'Đài Loan'],
        ];

        foreach ($brands as $b) {
            Brand::query()->updateOrCreate(
                ['slug' => $b['slug']],
                array_merge($b, ['is_active' => true, 'description' => "Điện thoại {$b['name']} phân phối chính hãng tại KT Shop"])
            );
        }

        // Đảm bảo đầy đủ 8 thuộc tính thông số chuẩn (idempotent với Phần 8 của SQL gốc)
        $specAttrs = [
            ['group_name' => 'Màn hình', 'name' => 'Kích thước màn hình', 'unit' => 'inch', 'data_type' => 'number', 'is_filterable' => true, 'sort_order' => 1],
            ['group_name' => 'Màn hình', 'name' => 'Tần số quét', 'unit' => 'Hz', 'data_type' => 'number', 'is_filterable' => true, 'sort_order' => 2],
            ['group_name' => 'Màn hình', 'name' => 'Công nghệ màn hình', 'unit' => null, 'data_type' => 'select', 'is_filterable' => true, 'sort_order' => 3],
            ['group_name' => 'Hiệu năng', 'name' => 'Chipset / CPU', 'unit' => null, 'data_type' => 'select', 'is_filterable' => true, 'sort_order' => 4],
            ['group_name' => 'Hiệu năng', 'name' => 'Hệ điều hành', 'unit' => null, 'data_type' => 'select', 'is_filterable' => true, 'sort_order' => 5],
            ['group_name' => 'Camera', 'name' => 'Camera sau', 'unit' => 'MP', 'data_type' => 'number', 'is_filterable' => false, 'sort_order' => 6],
            ['group_name' => 'Pin & Sạc', 'name' => 'Dung lượng pin', 'unit' => 'mAh', 'data_type' => 'number', 'is_filterable' => true, 'sort_order' => 7],
            ['group_name' => 'Pin & Sạc', 'name' => 'Công suất sạc nhanh', 'unit' => 'W', 'data_type' => 'number', 'is_filterable' => true, 'sort_order' => 8],
        ];

        foreach ($specAttrs as $sa) {
            SpecAttribute::query()->updateOrCreate(
                ['group_name' => $sa['group_name'], 'name' => $sa['name']],
                $sa
            );
        }

        // Đảm bảo đầy đủ 10 tính năng / nhu cầu
        $features = [
            ['name' => 'Chơi game / Cấu hình cao', 'slug' => 'choi-game-cau-hinh-cao', 'feature_group' => 'usage', 'sort_order' => 1],
            ['name' => 'Chụp ảnh & Quay phim đẹp', 'slug' => 'chup-anh-quay-phim-dep', 'feature_group' => 'usage', 'sort_order' => 2],
            ['name' => 'Pin trâu', 'slug' => 'pin-trau', 'feature_group' => 'usage', 'sort_order' => 3],
            ['name' => 'Mỏng nhẹ', 'slug' => 'mong-nhe', 'feature_group' => 'usage', 'sort_order' => 4],
            ['name' => 'Hỗ trợ 5G', 'slug' => 'ho-tro-5g', 'feature_group' => 'special', 'sort_order' => 5],
            ['name' => 'Kháng nước & bụi IP68', 'slug' => 'khang-nuoc-bui-ip68', 'feature_group' => 'special', 'sort_order' => 6],
            ['name' => 'NFC', 'slug' => 'nfc', 'feature_group' => 'special', 'sort_order' => 7],
            ['name' => 'Sạc không dây', 'slug' => 'sac-khong-day', 'feature_group' => 'special', 'sort_order' => 8],
            ['name' => 'Hỗ trợ eSIM', 'slug' => 'ho-tro-esim', 'feature_group' => 'special', 'sort_order' => 9],
            ['name' => 'Điện thoại gập', 'slug' => 'dien-thoai-gap', 'feature_group' => 'special', 'sort_order' => 10],
        ];

        foreach ($features as $f) {
            ProductFeature::query()->updateOrCreate(
                ['slug' => $f['slug']],
                array_merge($f, ['is_active' => true])
            );
        }

        // Bảng banners bổ trợ chuẩn giao diện Thế Giới Di Động
        if (Schema::hasTable('banners')) {
            $banners = [
                [
                    'title' => 'iPhone 16 Pro Max Chính Hãng VN/A',
                    'subtitle' => 'Giảm ngay 2.000.000₫ • Trả góp 0% • Giao nhanh 2 giờ',
                    'image_url' => '/hinh_anh/banner/hero-iphone-16-pro-max.png',
                    'link_url' => '/san-pham/iphone-16-pro-max',
                    'position' => 'hero_slider',
                    'badge_text' => 'MỚI RA MẮT',
                    'bg_color' => '#18181B',
                    'sort_order' => 1,
                ],
                [
                    'title' => 'Samsung Galaxy S25 Ultra 5G',
                    'subtitle' => 'Galaxy AI toàn diện • Camera 200MP • Giảm tới 3 triệu',
                    'image_url' => '/hinh_anh/banner/hero-galaxy-s25-ultra.png',
                    'link_url' => '/san-pham/samsung-galaxy-s25-ultra-5g',
                    'position' => 'hero_slider',
                    'badge_text' => 'GALAXY AI',
                    'bg_color' => '#0F172A',
                    'sort_order' => 2,
                ],
                [
                    'title' => 'Xiaomi 14 Ultra 5G Leica',
                    'subtitle' => 'Ống kính Leica Summilux • RAM 16GB/512GB • Giá sốc',
                    'image_url' => '/hinh_anh/banner/hero-xiaomi-14-ultra.png',
                    'link_url' => '/san-pham/xiaomi-14-ultra-5g',
                    'position' => 'hero_slider',
                    'badge_text' => 'LEICA PRO',
                    'bg_color' => '#111827',
                    'sort_order' => 3,
                ],
                [
                    'title' => 'Flash Sale Cuối Tuần — Giá Rẻ Quá',
                    'subtitle' => 'Nhập mã KTSHOP500 giảm thêm 500.000₫ cho mọi đơn từ 8 triệu',
                    'image_url' => '/hinh_anh/banner/hero-flash-sale-cuoi-tuan.png',
                    'link_url' => '/dien-thoai?giam_gia=1',
                    'position' => 'hero_slider',
                    'badge_text' => 'FLASH SALE',
                    'bg_color' => '#B91C1C',
                    'sort_order' => 4,
                ],
                [
                    'title' => 'Thu cũ đổi mới trợ giá tới 3 triệu',
                    'subtitle' => 'Lên đời flagship tiết kiệm tối đa',
                    'image_url' => '/hinh_anh/banner/side-thu-cu-doi-moi.png',
                    'link_url' => '/dien-thoai?sap_xep=giam_sau',
                    'position' => 'hero_side',
                    'badge_text' => 'THU CŨ',
                    'bg_color' => '#FEF3C7',
                    'sort_order' => 1,
                ],
                [
                    'title' => 'Thanh toán QR payOS & Tra bảo hành IMEI',
                    'subtitle' => 'Xác nhận tự động 3 giây • Bảo hành điện tử minh bạch',
                    'image_url' => '/hinh_anh/banner/side-tra-gop-0-phan-tram.png',
                    'link_url' => '/bao-hanh',
                    'position' => 'hero_side',
                    'badge_text' => 'PAYOS QR',
                    'bg_color' => '#EFF6FF',
                    'sort_order' => 2,
                ],
                [
                    'title' => 'Cam kết 100% chính hãng — Quản lý kho IMEI điện tử',
                    'subtitle' => '1 đổi 1 trong 30 ngày, miễn phí giao nhanh đơn từ 2 triệu',
                    'image_url' => '/hinh_anh/banner/strip-bao-hanh-imei.png',
                    'link_url' => '/so-sanh',
                    'position' => 'promo_strip',
                    'badge_text' => 'CHÍNH HÃNG',
                    'bg_color' => '#111827',
                    'sort_order' => 1,
                ],
            ];

            foreach ($banners as $bn) {
                BannerQuangCao::query()->updateOrCreate(
                    ['image_url' => $bn['image_url']],
                    array_merge($bn, ['is_active' => true])
                );
            }
        }
    }
}
