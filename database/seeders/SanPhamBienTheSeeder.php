<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductFeature;
use App\Models\ProductImage;
use App\Models\ProductSpecification;
use App\Models\ProductVariant;
use App\Models\SpecAttribute;
use Illuminate\Database\Seeder;

class SanPhamBienTheSeeder extends Seeder
{
    public function run(): void
    {
        $cats = Category::query()->pluck('id', 'slug');
        $brands = Brand::query()->pluck('id', 'slug');
        $attrs = SpecAttribute::query()->pluck('id', 'name');
        $feats = ProductFeature::query()->pluck('id', 'slug');

        $danhSach = [
            [
                'name' => 'iPhone 16 Pro Max',
                'slug' => 'iphone-16-pro-max',
                'cat' => 'dien-thoai-iphone',
                'brand' => 'apple',
                'warranty' => 12,
                'featured' => true,
                'sold' => 186,
                'short' => 'Khung Titan cấp 5, chip A18 Pro siêu mạnh, nút Điều Khiển Camera mới, màn hình 6.9 inch 120Hz.',
                'desc' => 'iPhone 16 Pro Max chính hãng VN/A sở hữu màn hình Super Retina XDR 6.9 inch lớn nhất lịch sử iPhone cùng viền siêu mỏng. Chip Apple A18 Pro tiến trình 3nm thế hệ hai mang lại hiệu năng đồ họa vượt trội cho mọi tựa game AAA và tác vụ Apple Intelligence. Hệ thống camera 48MP Fusion quay video 4K Dolby Vision 120fps đẳng cấp điện ảnh.',
                'specs' => [
                    'Kích thước màn hình' => ['6.9 inch', 6.9],
                    'Tần số quét' => ['120 Hz ProMotion', 120],
                    'Công nghệ màn hình' => ['Super Retina XDR OLED', null],
                    'Chipset / CPU' => ['Apple A18 Pro 6 nhân', null],
                    'Hệ điều hành' => ['iOS 18', null],
                    'Camera sau' => ['Chính 48MP + Góc rộng 48MP + Tele 5x 12MP', 48],
                    'Dung lượng pin' => ['4685 mAh', 4685],
                    'Công suất sạc nhanh' => ['45 W (MagSafe 25W)', 45],
                ],
                'features' => ['choi-game-cau-hinh-cao', 'chup-anh-quay-phim-dep', 'ho-tro-5g', 'khang-nuoc-bui-ip68', 'nfc', 'sac-khong-day', 'ho-tro-esim'],
                'variants' => [
                    ['sku' => 'IP16PM-256-TSM', 'name' => '256GB - Titan Sa Mạc', 'color' => 'Titan Sa Mạc', 'cg' => 'Vàng', 'ram' => '8GB', 'ram_gb' => 8, 'rom' => '256GB', 'rom_gb' => 256, 'orig' => 34990000, 'sale' => 32990000, 'cost' => 29500000, 'img' => '/hinh_anh/san_pham/iphone-16-pm-titan-sa-mac.png', 'def' => true],
                    ['sku' => 'IP16PM-256-TD', 'name' => '256GB - Titan Đen', 'color' => 'Titan Đen', 'cg' => 'Đen', 'ram' => '8GB', 'ram_gb' => 8, 'rom' => '256GB', 'rom_gb' => 256, 'orig' => 34990000, 'sale' => 32790000, 'cost' => 29400000, 'img' => '/hinh_anh/san_pham/iphone-16-pm-titan-den.png', 'def' => false],
                    ['sku' => 'IP16PM-512-TTN', 'name' => '512GB - Titan Tự Nhiên', 'color' => 'Titan Tự Nhiên', 'cg' => 'Xám', 'ram' => '8GB', 'ram_gb' => 8, 'rom' => '512GB', 'rom_gb' => 512, 'orig' => 40990000, 'sale' => 38990000, 'cost' => 35200000, 'img' => '/hinh_anh/san_pham/iphone-16-pm-titan-tu-nhien.png', 'def' => false],
                ],
            ],
            [
                'name' => 'iPhone 16',
                'slug' => 'iphone-16',
                'cat' => 'dien-thoai-iphone',
                'brand' => 'apple',
                'warranty' => 12,
                'featured' => true,
                'sold' => 142,
                'short' => 'Chip A18 thế hệ mới, Camera Control tiện lợi, màu sắc trẻ trung, hỗ trợ Apple Intelligence.',
                'desc' => 'iPhone 16 mang đến bước nhảy vọt hiệu năng với chip A18 và cụm camera đặt dọc hỗ trợ quay không gian Spatial Video. Thiết kế nhôm chuẩn hàng không vũ trụ kết hợp mặt kính Ceramic Shield bền bỉ cùng nút Tác Vụ đa năng.',
                'specs' => [
                    'Kích thước màn hình' => ['6.1 inch', 6.1],
                    'Tần số quét' => ['60 Hz', 60],
                    'Công nghệ màn hình' => ['Super Retina XDR OLED', null],
                    'Chipset / CPU' => ['Apple A18 6 nhân', null],
                    'Hệ điều hành' => ['iOS 18', null],
                    'Camera sau' => ['Chính 48MP Fusion + Góc rộng 12MP', 48],
                    'Dung lượng pin' => ['3561 mAh', 3561],
                    'Công suất sạc nhanh' => ['30 W', 30],
                ],
                'features' => ['chup-anh-quay-phim-dep', 'mong-nhe', 'ho-tro-5g', 'khang-nuoc-bui-ip68', 'nfc', 'sac-khong-day', 'ho-tro-esim'],
                'variants' => [
                    ['sku' => 'IP16-128-XLL', 'name' => '128GB - Xanh Lưu Ly', 'color' => 'Xanh Lưu Ly', 'cg' => 'Xanh', 'ram' => '8GB', 'ram_gb' => 8, 'rom' => '128GB', 'rom_gb' => 128, 'orig' => 22990000, 'sale' => 21490000, 'cost' => 19100000, 'img' => '/hinh_anh/san_pham/iphone-16-xanh-luu-ly.png', 'def' => true],
                    ['sku' => 'IP16-256-HP', 'name' => '256GB - Hồng Phấn', 'color' => 'Hồng Phấn', 'cg' => 'Hồng', 'ram' => '8GB', 'ram_gb' => 8, 'rom' => '256GB', 'rom_gb' => 256, 'orig' => 25990000, 'sale' => 24490000, 'cost' => 21900000, 'img' => '/hinh_anh/san_pham/iphone-16-hong-phan.png', 'def' => false],
                ],
            ],
            [
                'name' => 'iPhone 15',
                'slug' => 'iphone-15',
                'cat' => 'dien-thoai-iphone',
                'brand' => 'apple',
                'warranty' => 12,
                'featured' => false,
                'sold' => 215,
                'short' => 'Dynamic Island hiện đại, cổng USB-C tiện lợi, camera 48MP sắc nét, giá cực tốt.',
                'desc' => 'iPhone 15 là lựa chọn cân bằng hoàn hảo giữa thiết kế sang trọng, Dynamic Island thông minh, cổng sạc USB-C phổ biến và camera chính 48MP chụp ảnh chân dung xuất sắc.',
                'specs' => [
                    'Kích thước màn hình' => ['6.1 inch', 6.1],
                    'Tần số quét' => ['60 Hz', 60],
                    'Công nghệ màn hình' => ['Super Retina XDR OLED', null],
                    'Chipset / CPU' => ['Apple A16 Bionic', null],
                    'Hệ điều hành' => ['iOS 18', null],
                    'Camera sau' => ['Chính 48MP + Góc rộng 12MP', 48],
                    'Dung lượng pin' => ['3349 mAh', 3349],
                    'Công suất sạc nhanh' => ['20 W', 20],
                ],
                'features' => ['chup-anh-quay-phim-dep', 'mong-nhe', 'ho-tro-5g', 'khang-nuoc-bui-ip68', 'nfc', 'sac-khong-day', 'ho-tro-esim'],
                'variants' => [
                    ['sku' => 'IP15-128-DEN', 'name' => '128GB - Đen', 'color' => 'Đen', 'cg' => 'Đen', 'ram' => '6GB', 'ram_gb' => 6, 'rom' => '128GB', 'rom_gb' => 128, 'orig' => 19990000, 'sale' => 18290000, 'cost' => 16200000, 'img' => '/hinh_anh/san_pham/iphone-15-den.png', 'def' => true],
                    ['sku' => 'IP15-256-XD', 'name' => '256GB - Xanh Dương', 'color' => 'Xanh Dương', 'cg' => 'Xanh', 'ram' => '6GB', 'ram_gb' => 6, 'rom' => '256GB', 'rom_gb' => 256, 'orig' => 22990000, 'sale' => 21190000, 'cost' => 18800000, 'img' => '/hinh_anh/san_pham/iphone-15-xanh-duong.png', 'def' => false],
                ],
            ],
            [
                'name' => 'Samsung Galaxy S25 Ultra 5G',
                'slug' => 'samsung-galaxy-s25-ultra-5g',
                'cat' => 'dien-thoai-android',
                'brand' => 'samsung',
                'warranty' => 12,
                'featured' => true,
                'sold' => 164,
                'short' => 'Quyền năng Galaxy AI, Snapdragon 8 Elite for Galaxy, camera 200MP + bút S-Pen tích hợp.',
                'desc' => 'Samsung Galaxy S25 Ultra 5G định nghĩa lại chuẩn mực flagship Android với khung Titan bo góc mềm mại hơn, màn hình Dynamic AMOLED 2X 6.9 inch chống chói thế hệ mới, cảm biến 200MP zoom quang học 5x và bút S-Pen ghi chú tức thì.',
                'specs' => [
                    'Kích thước màn hình' => ['6.9 inch', 6.9],
                    'Tần số quét' => ['120 Hz LTPO', 120],
                    'Công nghệ màn hình' => ['Dynamic AMOLED 2X', null],
                    'Chipset / CPU' => ['Snapdragon 8 Elite for Galaxy', null],
                    'Hệ điều hành' => ['Android 15 (One UI 7)', null],
                    'Camera sau' => ['Chính 200MP + Siêu rộng 50MP + Tele 50MP + 10MP', 200],
                    'Dung lượng pin' => ['5000 mAh', 5000],
                    'Công suất sạc nhanh' => ['45 W', 45],
                ],
                'features' => ['choi-game-cau-hinh-cao', 'chup-anh-quay-phim-dep', 'pin-trau', 'ho-tro-5g', 'khang-nuoc-bui-ip68', 'nfc', 'sac-khong-day', 'ho-tro-esim'],
                'variants' => [
                    ['sku' => 'S25U-12-256-XT', 'name' => '12GB/256GB - Xám Titan', 'color' => 'Xám Titan', 'cg' => 'Xám', 'ram' => '12GB', 'ram_gb' => 12, 'rom' => '256GB', 'rom_gb' => 256, 'orig' => 33990000, 'sale' => 30990000, 'cost' => 27200000, 'img' => '/hinh_anh/san_pham/s25-ultra-xam-titan.png', 'def' => true],
                    ['sku' => 'S25U-12-512-DT', 'name' => '12GB/512GB - Đen Titan', 'color' => 'Đen Titan', 'cg' => 'Đen', 'ram' => '12GB', 'ram_gb' => 12, 'rom' => '512GB', 'rom_gb' => 512, 'orig' => 37490000, 'sale' => 34490000, 'cost' => 30500000, 'img' => '/hinh_anh/san_pham/s25-ultra-den-titan.png', 'def' => false],
                    ['sku' => 'S25U-12-1TB-BT', 'name' => '12GB/1TB - Bạc Titan', 'color' => 'Bạc Titan', 'cg' => 'Trắng', 'ram' => '12GB', 'ram_gb' => 12, 'rom' => '1TB', 'rom_gb' => 1024, 'orig' => 44790000, 'sale' => 41990000, 'cost' => 37500000, 'img' => '/hinh_anh/san_pham/s25-ultra-bac-titan.png', 'def' => false],
                ],
            ],
            [
                'name' => 'Samsung Galaxy Z Fold6 5G',
                'slug' => 'samsung-galaxy-z-fold6-5g',
                'cat' => 'dien-thoai-gap-cao-cap',
                'brand' => 'samsung',
                'warranty' => 12,
                'featured' => true,
                'sold' => 68,
                'short' => 'Siêu phẩm màn hình gập 7.6 inch, bản lề Flex siêu bền, đa nhiệm như máy tính bảng mini.',
                'desc' => 'Galaxy Z Fold6 5G mang lại trải nghiệm làm việc đa nhiệm đỉnh cao với màn hình chính 7.6 inch độ sáng 2600 nits, trọng lượng nhẹ chỉ 239g và trọn bộ tính năng Galaxy AI phiên dịch trực tiếp hai màn hình.',
                'specs' => [
                    'Kích thước màn hình' => ['7.6 inch (Mở) / 6.3 inch (Phụ)', 7.6],
                    'Tần số quét' => ['120 Hz', 120],
                    'Công nghệ màn hình' => ['Dynamic AMOLED 2X', null],
                    'Chipset / CPU' => ['Snapdragon 8 Gen 3 for Galaxy', null],
                    'Hệ điều hành' => ['Android 14 (One UI 6.1.1)', null],
                    'Camera sau' => ['Chính 50MP + Góc rộng 12MP + Tele 10MP', 50],
                    'Dung lượng pin' => ['4400 mAh', 4400],
                    'Công suất sạc nhanh' => ['25 W', 25],
                ],
                'features' => ['choi-game-cau-hinh-cao', 'ho-tro-5g', 'nfc', 'sac-khong-day', 'ho-tro-esim', 'dien-thoai-gap'],
                'variants' => [
                    ['sku' => 'ZF6-12-256-XM', 'name' => '12GB/256GB - Xám Metal', 'color' => 'Xám Metal', 'cg' => 'Xám', 'ram' => '12GB', 'ram_gb' => 12, 'rom' => '256GB', 'rom_gb' => 256, 'orig' => 43990000, 'sale' => 38990000, 'cost' => 34800000, 'img' => '/hinh_anh/san_pham/zfold6-xam-metal.png', 'def' => true],
                    ['sku' => 'ZF6-12-512-XN', 'name' => '12GB/512GB - Xanh Navy', 'color' => 'Xanh Navy', 'cg' => 'Xanh', 'ram' => '12GB', 'ram_gb' => 12, 'rom' => '512GB', 'rom_gb' => 512, 'orig' => 47990000, 'sale' => 42990000, 'cost' => 38200000, 'img' => '/hinh_anh/san_pham/zfold6-xanh-navy.png', 'def' => false],
                ],
            ],
            [
                'name' => 'Samsung Galaxy A55 5G',
                'slug' => 'samsung-galaxy-a55-5g',
                'cat' => 'dien-thoai-pin-trau-5g',
                'brand' => 'samsung',
                'warranty' => 12,
                'featured' => false,
                'sold' => 198,
                'short' => 'Khung viền kim loại sang trọng, kháng nước IP67, màn Super AMOLED 120Hz, pin 5000mAh.',
                'desc' => 'Galaxy A55 5G dẫn đầu phân khúc tầm trung nhờ khung nhôm cao cấp, kính Gorilla Glass Victus+, chip Exynos 1480 mát mẻ ổn định và bảo mật Samsung Knox Vault.',
                'specs' => [
                    'Kích thước màn hình' => ['6.6 inch', 6.6],
                    'Tần số quét' => ['120 Hz', 120],
                    'Công nghệ màn hình' => ['Super AMOLED', null],
                    'Chipset / CPU' => ['Exynos 1480 8 nhân', null],
                    'Hệ điều hành' => ['Android 14', null],
                    'Camera sau' => ['Chính 50MP OIS + Góc rộng 12MP + Macro 5MP', 50],
                    'Dung lượng pin' => ['5000 mAh', 5000],
                    'Công suất sạc nhanh' => ['25 W', 25],
                ],
                'features' => ['pin-trau', 'chup-anh-quay-phim-dep', 'ho-tro-5g', 'nfc', 'ho-tro-esim'],
                'variants' => [
                    ['sku' => 'A55-8-128-XB', 'name' => '8GB/128GB - Xanh Băng', 'color' => 'Xanh Băng', 'cg' => 'Xanh', 'ram' => '8GB', 'ram_gb' => 8, 'rom' => '128GB', 'rom_gb' => 128, 'orig' => 9990000, 'sale' => 8690000, 'cost' => 7500000, 'img' => '/hinh_anh/san_pham/a55-xanh-bang.png', 'def' => true],
                    ['sku' => 'A55-12-256-TL', 'name' => '12GB/256GB - Tím Lilac', 'color' => 'Tím Lilac', 'cg' => 'Tím', 'ram' => '12GB', 'ram_gb' => 12, 'rom' => '256GB', 'rom_gb' => 256, 'orig' => 11990000, 'sale' => 10490000, 'cost' => 9100000, 'img' => '/hinh_anh/san_pham/a55-tim-lilac.png', 'def' => false],
                ],
            ],
            [
                'name' => 'Xiaomi 14 Ultra 5G',
                'slug' => 'xiaomi-14-ultra-5g',
                'cat' => 'dien-thoai-android',
                'brand' => 'xiaomi',
                'warranty' => 24,
                'featured' => true,
                'sold' => 94,
                'short' => 'Cụm 4 camera Leica 50MP cảm biến 1 inch khẩu độ biến thiên, sạc nhanh 90W, RAM 16GB.',
                'desc' => 'Xiaomi 14 Ultra 5G là đỉnh cao nhiếp ảnh di động hợp tác cùng Leica với thấu kính Summilux khẩu độ vô cấp f/1.63–f/4.0, màn hình WQHD+ 120Hz cong 4 cạnh nhẹ và bảo hành chính hãng 24 tháng.',
                'specs' => [
                    'Kích thước màn hình' => ['6.73 inch', 6.73],
                    'Tần số quét' => ['120 Hz LTPO', 120],
                    'Công nghệ màn hình' => ['AMOLED WQHD+', null],
                    'Chipset / CPU' => ['Snapdragon 8 Gen 3', null],
                    'Hệ điều hành' => ['Android 14 (HyperOS)', null],
                    'Camera sau' => ['4 Camera Leica 50MP (Cảm biến 1 inch)', 50],
                    'Dung lượng pin' => ['5000 mAh', 5000],
                    'Công suất sạc nhanh' => ['90 W (Không dây 80W)', 90],
                ],
                'features' => ['choi-game-cau-hinh-cao', 'chup-anh-quay-phim-dep', 'pin-trau', 'ho-tro-5g', 'khang-nuoc-bui-ip68', 'nfc', 'sac-khong-day'],
                'variants' => [
                    ['sku' => 'XM14U-16-512-DD', 'name' => '16GB/512GB - Đen Da Vegan', 'color' => 'Đen Da Vegan', 'cg' => 'Đen', 'ram' => '16GB', 'ram_gb' => 16, 'rom' => '512GB', 'rom_gb' => 512, 'orig' => 32990000, 'sale' => 28990000, 'cost' => 25600000, 'img' => '/hinh_anh/san_pham/xiaomi-14-ultra-den.png', 'def' => true],
                    ['sku' => 'XM14U-16-512-TS', 'name' => '16GB/512GB - Trắng Sứ', 'color' => 'Trắng Sứ', 'cg' => 'Trắng', 'ram' => '16GB', 'ram_gb' => 16, 'rom' => '512GB', 'rom_gb' => 512, 'orig' => 32990000, 'sale' => 29490000, 'cost' => 25900000, 'img' => '/hinh_anh/san_pham/xiaomi-14-ultra-trang.png', 'def' => false],
                ],
            ],
            [
                'name' => 'Xiaomi Redmi Note 14 Pro 5G',
                'slug' => 'xiaomi-redmi-note-14-pro-5g',
                'cat' => 'dien-thoai-pin-trau-5g',
                'brand' => 'xiaomi',
                'warranty' => 18,
                'featured' => true,
                'sold' => 245,
                'short' => 'Camera AI 200MP chống rung OIS, màn hình AMOLED 1.5K 120Hz, kháng nước IP68, pin 5110mAh.',
                'desc' => 'Redmi Note 14 Pro 5G sở hữu độ bền chuẩn flagship với kính Gorilla Glass Victus 2, kháng nước bụi IP68 hiếm có trong tầm giá dưới 10 triệu cùng camera 200MP sắc nét.',
                'specs' => [
                    'Kích thước màn hình' => ['6.67 inch', 6.67],
                    'Tần số quét' => ['120 Hz', 120],
                    'Công nghệ màn hình' => ['AMOLED 1.5K', null],
                    'Chipset / CPU' => ['MediaTek Dimensity 7300-Ultra', null],
                    'Hệ điều hành' => ['Android 14 (HyperOS)', null],
                    'Camera sau' => ['Chính 200MP OIS + Góc rộng 8MP + Macro 2MP', 200],
                    'Dung lượng pin' => ['5110 mAh', 5110],
                    'Công suất sạc nhanh' => ['45 W', 45],
                ],
                'features' => ['chup-anh-quay-phim-dep', 'pin-trau', 'ho-tro-5g', 'khang-nuoc-bui-ip68', 'nfc'],
                'variants' => [
                    ['sku' => 'RN14P-8-256-TOH', 'name' => '8GB/256GB - Tím Oải Hương', 'color' => 'Tím Oải Hương', 'cg' => 'Tím', 'ram' => '8GB', 'ram_gb' => 8, 'rom' => '256GB', 'rom_gb' => 256, 'orig' => 9490000, 'sale' => 8290000, 'cost' => 7100000, 'img' => '/hinh_anh/san_pham/redmi-note14-pro-tim.png', 'def' => true],
                    ['sku' => 'RN14P-12-512-DN', 'name' => '12GB/512GB - Đen Nửa Đêm', 'color' => 'Đen Nửa Đêm', 'cg' => 'Đen', 'ram' => '12GB', 'ram_gb' => 12, 'rom' => '512GB', 'rom_gb' => 512, 'orig' => 10990000, 'sale' => 9690000, 'cost' => 8400000, 'img' => '/hinh_anh/san_pham/redmi-note14-pro-den.png', 'def' => false],
                ],
            ],
            [
                'name' => 'OPPO Find X8 Pro 5G',
                'slug' => 'oppo-find-x8-pro-5g',
                'cat' => 'dien-thoai-android',
                'brand' => 'oppo',
                'warranty' => 12,
                'featured' => true,
                'sold' => 76,
                'short' => 'Camera kép tiềm vọng Hasselblad, pin Silicon-Carbon 5910mAh, sạc nhanh 80W, chip Dimensity 9400.',
                'desc' => 'OPPO Find X8 Pro 5G nổi bật với hệ thống 2 ống kính tele tiềm vọng chuẩn Hasselblad cho khả năng chụp chân dung xóa phông nghệ thuật và zoom xa sắc nét. Pin 5910mAh siêu bền bỉ suốt 2 ngày.',
                'specs' => [
                    'Kích thước màn hình' => ['6.78 inch', 6.78],
                    'Tần số quét' => ['120 Hz LTPO', 120],
                    'Công nghệ màn hình' => ['AMOLED ProXDR', null],
                    'Chipset / CPU' => ['MediaTek Dimensity 9400', null],
                    'Hệ điều hành' => ['Android 15 (ColorOS 15)', null],
                    'Camera sau' => ['4 Camera 50MP Hasselblad (2 Tele Tiềm Vọng)', 50],
                    'Dung lượng pin' => ['5910 mAh', 5910],
                    'Công suất sạc nhanh' => ['80 W SUPERVOOC', 80],
                ],
                'features' => ['choi-game-cau-hinh-cao', 'chup-anh-quay-phim-dep', 'pin-trau', 'ho-tro-5g', 'khang-nuoc-bui-ip68', 'nfc', 'sac-khong-day', 'ho-tro-esim'],
                'variants' => [
                    ['sku' => 'OPFX8P-16-512-T', 'name' => '16GB/512GB - Trắng Ngọc Trai', 'color' => 'Trắng Ngọc Trai', 'cg' => 'Trắng', 'ram' => '16GB', 'ram_gb' => 16, 'rom' => '512GB', 'rom_gb' => 512, 'orig' => 29990000, 'sale' => 27990000, 'cost' => 24600000, 'img' => '/hinh_anh/san_pham/oppo-find-x8-pro-trang.png', 'def' => true],
                    ['sku' => 'OPFX8P-16-512-D', 'name' => '16GB/512GB - Đen Không Gian', 'color' => 'Đen Không Gian', 'cg' => 'Đen', 'ram' => '16GB', 'ram_gb' => 16, 'rom' => '512GB', 'rom_gb' => 512, 'orig' => 29990000, 'sale' => 27990000, 'cost' => 24600000, 'img' => '/hinh_anh/san_pham/oppo-find-x8-pro-den.png', 'def' => false],
                ],
            ],
            [
                'name' => 'OPPO Reno12 5G',
                'slug' => 'oppo-reno12-5g',
                'cat' => 'dien-thoai-android',
                'brand' => 'oppo',
                'warranty' => 12,
                'featured' => false,
                'sold' => 132,
                'short' => 'Chuyên gia chân dung AI xóa vật thể thông minh, mỏng nhẹ chỉ 7.6mm, sạc nhanh 80W.',
                'desc' => 'OPPO Reno12 5G gây ấn tượng mạnh với mặt lưng gợn sóng bạc thời trang, bộ công cụ chỉnh sửa ảnh AI Studio độc quyền, RAM 12GB mượt mà và sạc nhanh SUPERVOOC 80W đầy pin trong 46 phút.',
                'specs' => [
                    'Kích thước màn hình' => ['6.7 inch', 6.7],
                    'Tần số quét' => ['120 Hz', 120],
                    'Công nghệ màn hình' => ['AMOLED cong 3D', null],
                    'Chipset / CPU' => ['MediaTek Dimensity 7300-Energy', null],
                    'Hệ điều hành' => ['Android 14 (ColorOS 14)', null],
                    'Camera sau' => ['Chính 50MP OIS + Góc rộng 8MP + Macro 2MP', 50],
                    'Dung lượng pin' => ['5000 mAh', 5000],
                    'Công suất sạc nhanh' => ['80 W SUPERVOOC', 80],
                ],
                'features' => ['chup-anh-quay-phim-dep', 'mong-nhe', 'pin-trau', 'ho-tro-5g', 'nfc'],
                'variants' => [
                    ['sku' => 'OPR12-12-256-B', 'name' => '12GB/256GB - Bạc Vũ Trụ', 'color' => 'Bạc Vũ Trụ', 'cg' => 'Trắng', 'ram' => '12GB', 'ram_gb' => 12, 'rom' => '256GB', 'rom_gb' => 256, 'orig' => 12990000, 'sale' => 11490000, 'cost' => 9800000, 'img' => '/hinh_anh/san_pham/oppo-reno12-bac.png', 'def' => true],
                    ['sku' => 'OPR12-12-512-N', 'name' => '12GB/512GB - Nâu Cà Phê', 'color' => 'Nâu Cà Phê', 'cg' => 'Vàng', 'ram' => '12GB', 'ram_gb' => 12, 'rom' => '512GB', 'rom_gb' => 512, 'orig' => 13990000, 'sale' => 12690000, 'cost' => 10900000, 'img' => '/hinh_anh/san_pham/oppo-reno12-nau.png', 'def' => false],
                ],
            ],
            [
                'name' => 'Vivo X200 Pro 5G',
                'slug' => 'vivo-x200-pro-5g',
                'cat' => 'dien-thoai-android',
                'brand' => 'vivo',
                'warranty' => 12,
                'featured' => true,
                'sold' => 84,
                'short' => 'Camera Tele ZEISS APO 200MP siêu sắc nét, pin khủng 6000mAh, sạc nhanh 90W.',
                'desc' => 'Vivo X200 Pro 5G chinh phục giới nhiếp ảnh di động nhờ ống kính tiềm vọng ZEISS APO 200MP chuyên trị sân khấu và chân dung xa, đi kèm viên pin BlueVolt 6000mAh dung lượng vượt trội.',
                'specs' => [
                    'Kích thước màn hình' => ['6.78 inch', 6.78],
                    'Tần số quét' => ['120 Hz LTPO', 120],
                    'Công nghệ màn hình' => ['AMOLED Zeiss Master', null],
                    'Chipset / CPU' => ['MediaTek Dimensity 9400', null],
                    'Hệ điều hành' => ['Android 15 (Funtouch OS 15)', null],
                    'Camera sau' => ['Tele ZEISS 200MP + Chính 50MP + Góc rộng 50MP', 200],
                    'Dung lượng pin' => ['6000 mAh', 6000],
                    'Công suất sạc nhanh' => ['90 W', 90],
                ],
                'features' => ['chup-anh-quay-phim-dep', 'pin-trau', 'choi-game-cau-hinh-cao', 'ho-tro-5g', 'khang-nuoc-bui-ip68', 'nfc', 'sac-khong-day'],
                'variants' => [
                    ['sku' => 'VX200P-16-512-X', 'name' => '16GB/512GB - Xám Titan', 'color' => 'Xám Titan', 'cg' => 'Xám', 'ram' => '16GB', 'ram_gb' => 16, 'rom' => '512GB', 'rom_gb' => 512, 'orig' => 28990000, 'sale' => 26990000, 'cost' => 23800000, 'img' => '/hinh_anh/san_pham/vivo-x200-pro-xam.png', 'def' => true],
                    ['sku' => 'VX200P-16-512-XD', 'name' => '16GB/512GB - Xanh Đại Dương', 'color' => 'Xanh Đại Dương', 'cg' => 'Xanh', 'ram' => '16GB', 'ram_gb' => 16, 'rom' => '512GB', 'rom_gb' => 512, 'orig' => 28990000, 'sale' => 26990000, 'cost' => 23800000, 'img' => '/hinh_anh/san_pham/vivo-x200-pro-xanh.png', 'def' => false],
                ],
            ],
            [
                'name' => 'ASUS ROG Phone 9 Pro 5G',
                'slug' => 'asus-rog-phone-9-pro-5g',
                'cat' => 'dien-thoai-choi-game',
                'brand' => 'asus',
                'warranty' => 12,
                'featured' => true,
                'sold' => 59,
                'short' => 'Quái vật Gaming màn hình 185Hz, AirTrigger cảm ứng lực, pin 5800mAh, RAM lên tới 24GB.',
                'desc' => 'ASUS ROG Phone 9 Pro 5G trang bị vi xử lý Snapdragon 8 Elite ép xung tối đa cùng hệ thống tản nhiệt GameCool 9 360 độ, màn hình LED AniMe Vision mặt lưng độc đáo và tần số quét 185Hz siêu mượt.',
                'specs' => [
                    'Kích thước màn hình' => ['6.78 inch', 6.78],
                    'Tần số quét' => ['185 Hz LTPO', 185],
                    'Công nghệ màn hình' => ['Samsung E6 AMOLED', null],
                    'Chipset / CPU' => ['Snapdragon 8 Elite', null],
                    'Hệ điều hành' => ['Android 15 (ROG UI)', null],
                    'Camera sau' => ['Chính 50MP Gimbal OIS + Tele 32MP + Góc rộng 13MP', 50],
                    'Dung lượng pin' => ['5800 mAh', 5800],
                    'Công suất sạc nhanh' => ['65 W HyperCharge', 65],
                ],
                'features' => ['choi-game-cau-hinh-cao', 'pin-trau', 'ho-tro-5g', 'khang-nuoc-bui-ip68', 'nfc', 'sac-khong-day'],
                'variants' => [
                    ['sku' => 'ROG9P-16-512-DP', 'name' => '16GB/512GB - Đen Phantom', 'color' => 'Đen Phantom', 'cg' => 'Đen', 'ram' => '16GB', 'ram_gb' => 16, 'rom' => '512GB', 'rom_gb' => 512, 'orig' => 27990000, 'sale' => 25990000, 'cost' => 22900000, 'img' => '/hinh_anh/san_pham/rog-phone-9-pro-den.png', 'def' => true],
                    ['sku' => 'ROG9P-24-1TB-CB', 'name' => '24GB/1TB - Đen Chiến Binh', 'color' => 'Đen Chiến Binh', 'cg' => 'Đen', 'ram' => '24GB', 'ram_gb' => 24, 'rom' => '1TB', 'rom_gb' => 1024, 'orig' => 34990000, 'sale' => 32490000, 'cost' => 28900000, 'img' => '/hinh_anh/san_pham/rog-phone-9-pro-chien-binh.png', 'def' => false],
                ],
            ],
            [
                'name' => 'Realme GT 6 5G',
                'slug' => 'realme-gt-6-5g',
                'cat' => 'dien-thoai-choi-game',
                'brand' => 'realme',
                'warranty' => 12,
                'featured' => false,
                'sold' => 118,
                'short' => 'Sát thủ phân khúc cận cao cấp: Snapdragon 8s Gen 3, màn sáng 6000 nits, sạc siêu tốc 120W.',
                'desc' => 'Realme GT 6 5G phá đảo hiệu năng tầm giá 13 triệu nhờ chip Snapdragon 8s Gen 3, pin 5500mAh đi kèm sạc nhanh SUPERVOOC 120W nạp 50% chỉ trong 10 phút và buồng hơi tản nhiệt kép lớn nhất phân khúc.',
                'specs' => [
                    'Kích thước màn hình' => ['6.78 inch', 6.78],
                    'Tần số quét' => ['120 Hz LTPO', 120],
                    'Công nghệ màn hình' => ['LTPO AMOLED 6000 nits', null],
                    'Chipset / CPU' => ['Snapdragon 8s Gen 3', null],
                    'Hệ điều hành' => ['Android 14 (Realme UI 5.0)', null],
                    'Camera sau' => ['Chính 50MP Sony LYT-808 OIS + Tele 50MP + 8MP', 50],
                    'Dung lượng pin' => ['5500 mAh', 5500],
                    'Công suất sạc nhanh' => ['120 W SUPERVOOC', 120],
                ],
                'features' => ['choi-game-cau-hinh-cao', 'pin-trau', 'ho-tro-5g', 'nfc'],
                'variants' => [
                    ['sku' => 'RGT6-12-256-XB', 'name' => '12GB/256GB - Xanh Bạc', 'color' => 'Xanh Bạc', 'cg' => 'Xanh', 'ram' => '12GB', 'ram_gb' => 12, 'rom' => '256GB', 'rom_gb' => 256, 'orig' => 14990000, 'sale' => 13290000, 'cost' => 11400000, 'img' => '/hinh_anh/san_pham/realme-gt6-xanh.png', 'def' => true],
                    ['sku' => 'RGT6-16-512-BG', 'name' => '16GB/512GB - Bạc Gương', 'color' => 'Bạc Gương', 'cg' => 'Xám', 'ram' => '16GB', 'ram_gb' => 16, 'rom' => '512GB', 'rom_gb' => 512, 'orig' => 16990000, 'sale' => 14990000, 'cost' => 12900000, 'img' => '/hinh_anh/san_pham/realme-gt6-bac.png', 'def' => false],
                ],
            ],
            [
                'name' => 'HONOR Magic V3 5G',
                'slug' => 'honor-magic-v3-5g',
                'cat' => 'dien-thoai-gap-cao-cap',
                'brand' => 'honor',
                'warranty' => 12,
                'featured' => true,
                'sold' => 51,
                'short' => 'Điện thoại gập siêu mỏng 9.2mm nhẹ 226g, pin Silicon-Carbon 5150mAh, sạc 66W, kháng nước IPX8.',
                'desc' => 'HONOR Magic V3 5G thiết lập kỷ lục mới về độ mỏng cho điện thoại màn hình gập ngang với thân máy chỉ 9.2mm khi gập, pin 5150mAh bền bỉ cùng bản lề thép siêu bền chịu tới 500.000 lần gập mở.',
                'specs' => [
                    'Kích thước màn hình' => ['7.92 inch (Mở) / 6.43 inch (Phụ)', 7.92],
                    'Tần số quét' => ['120 Hz LTPO', 120],
                    'Công nghệ màn hình' => ['OLED gập bảo vệ mắt 4320Hz PWM', null],
                    'Chipset / CPU' => ['Snapdragon 8 Gen 3', null],
                    'Hệ điều hành' => ['Android 14 (MagicOS 8.0)', null],
                    'Camera sau' => ['Chính 50MP + Tele Tiềm Vọng 50MP + Góc rộng 40MP', 50],
                    'Dung lượng pin' => ['5150 mAh', 5150],
                    'Công suất sạc nhanh' => ['66 W (Không dây 50W)', 66],
                ],
                'features' => ['mong-nhe', 'pin-trau', 'chup-anh-quay-phim-dep', 'ho-tro-5g', 'nfc', 'sac-khong-day', 'ho-tro-esim', 'dien-thoai-gap'],
                'variants' => [
                    ['sku' => 'HMV3-12-512-XR', 'name' => '12GB/512GB - Xanh Rêu', 'color' => 'Xanh Rêu', 'cg' => 'Xanh', 'ram' => '12GB', 'ram_gb' => 12, 'rom' => '512GB', 'rom_gb' => 512, 'orig' => 39990000, 'sale' => 36990000, 'cost' => 32900000, 'img' => '/hinh_anh/san_pham/honor-magic-v3-xanh.png', 'def' => true],
                    ['sku' => 'HMV3-12-512-DD', 'name' => '12GB/512GB - Đỏ Đô', 'color' => 'Đỏ Đô', 'cg' => 'Hồng', 'ram' => '12GB', 'ram_gb' => 12, 'rom' => '512GB', 'rom_gb' => 512, 'orig' => 39990000, 'sale' => 36990000, 'cost' => 32900000, 'img' => '/hinh_anh/san_pham/honor-magic-v3-do.png', 'def' => false],
                ],
            ],
        ];

        foreach ($danhSach as $sp) {
            $product = Product::query()->updateOrCreate(
                ['slug' => $sp['slug']],
                [
                    'category_id' => $cats[$sp['cat']],
                    'brand_id' => $brands[$sp['brand']],
                    'name' => $sp['name'],
                    'short_description' => $sp['short'],
                    'description' => $sp['desc'],
                    'warranty_months' => $sp['warranty'],
                    'is_featured' => $sp['featured'],
                    'status' => 'active',
                    'sold_count' => $sp['sold'],
                ]
            );

            // Thông số kỹ thuật có numeric_value chuẩn hóa
            foreach ($sp['specs'] as $tenAttr => [$giaTri, $so]) {
                if (isset($attrs[$tenAttr])) {
                    ProductSpecification::query()->updateOrCreate(
                        ['product_id' => $product->id, 'attribute_id' => $attrs[$tenAttr]],
                        ['spec_value' => $giaTri, 'numeric_value' => $so]
                    );
                }
            }

            // Tính năng & nhu cầu
            $featureIds = [];
            foreach ($sp['features'] as $fSlug) {
                if (isset($feats[$fSlug])) {
                    $featureIds[] = $feats[$fSlug];
                }
            }
            $product->features()->sync($featureIds);

            // Biến thể & hình ảnh theo màu sắc
            foreach ($sp['variants'] as $idx => $v) {
                $variant = ProductVariant::query()->updateOrCreate(
                    ['sku' => $v['sku']],
                    [
                        'product_id' => $product->id,
                        'variant_name' => $v['name'],
                        'color' => $v['color'],
                        'color_group' => $v['cg'],
                        'ram' => $v['ram'],
                        'ram_gb' => $v['ram_gb'],
                        'storage' => $v['rom'],
                        'storage_gb' => $v['rom_gb'],
                        'original_price' => $v['orig'],
                        'sale_price' => $v['sale'],
                        'cost_price' => $v['cost'],
                        'is_default' => $v['def'],
                        'status' => 'active',
                    ]
                );

                ProductImage::query()->updateOrCreate(
                    ['product_id' => $product->id, 'variant_id' => $variant->id, 'image_url' => $v['img']],
                    [
                        'alt_text' => "{$product->name} {$v['name']}",
                        'is_primary' => $idx === 0,
                        'sort_order' => $idx + 1,
                    ]
                );
            }
        }
    }
}
