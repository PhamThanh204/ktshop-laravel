<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductViewCounter;
use App\Models\User;
use App\Models\UserWishlist;
use Illuminate\Database\Seeder;

class LuotXemYeuThichSeeder extends Seeder
{
    public function run(): void
    {
        $luotXemTheoSlug = [
            'iphone-16-pro-max' => 4820,
            'samsung-galaxy-s25-ultra-5g' => 4390,
            'iphone-16-pro' => 3610,
            'iphone-16' => 3180,
            'xiaomi-15-ultra' => 2890,
            'xiaomi-14-ultra-5g' => 2840,
            'samsung-galaxy-z-fold6-5g' => 2620,
            'oppo-find-x8-pro' => 2450,
            'samsung-galaxy-s25-plus-5g' => 2290,
            'vivo-x200-pro' => 2140,
            'xiaomi-redmi-note-14-pro-5g' => 3470,
            'samsung-galaxy-a55-5g' => 2960,
            'realme-gt-7-pro' => 1870,
            'oppo-reno13-5g' => 1950,
            'xiaomi-14t-pro-5g' => 2310,
            'iphone-15' => 2740,
            'samsung-galaxy-a35-5g' => 2190,
        ];

        $products = Product::query()->with('defaultVariant')->get();
        foreach ($products as $index => $product) {
            $macDinh = $luotXemTheoSlug[$product->slug] ?? (1150 + (($index * 271) % 1900));
            $hienTai = ProductViewCounter::query()->find($product->id);
            if ($hienTai === null) {
                ProductViewCounter::query()->create([
                    'product_id' => $product->id,
                    'view_count' => $macDinh,
                    'updated_at' => now(),
                ]);
            } elseif ($hienTai->view_count < 100) {
                $hienTai->update([
                    'view_count' => $macDinh,
                    'updated_at' => now(),
                ]);
            }
        }

        // Seed mẫu yêu thích cho tài khoản khách hàng test (idempotent)
        $khach = User::query()->where('email', 'customer@ktshop.local')->first();
        if ($khach !== null) {
            $topSanPham = $products->sortByDesc('sold_count')->take(3);
            foreach ($topSanPham as $sp) {
                UserWishlist::query()->firstOrCreate(
                    ['user_id' => $khach->id, 'product_id' => $sp->id],
                    [
                        'variant_id' => $sp->defaultVariant?->id,
                        'created_at' => now(),
                    ]
                );
            }
        }
    }
}
