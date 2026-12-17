<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Services\CacheService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! is_file(public_path('hinh_anh/bieu_tuong/logo-ktshop.png')) && is_file(__DIR__.'/tao_hinh_anh_svg.php')) {
            require_once __DIR__.'/tao_hinh_anh_svg.php';
            \TaoBoHinhAnhSvg::thucThi(public_path());
        }

        $this->call([
            NguoiDungSeeder::class,
            DanhMucThuongHieuSeeder::class,
            SanPhamBienTheSeeder::class,
            KhoImeiSeeder::class,
            DonHangDanhGiaSeeder::class,
            LuotXemYeuThichSeeder::class,
        ]);

        app(CacheService::class)->xoaTatCaCache();
    }
}
