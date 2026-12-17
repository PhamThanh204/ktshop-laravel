<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\CartItem;
use App\Repositories\SanPhamRepository;
use App\Repositories\SoSanhRepository;
use App\Services\YeuThichVaGoiYService;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('vi');
        Paginator::useBootstrapFive();

        if ($this->app->environment('production') || request()->header('X-Forwarded-Proto') === 'https') {
            URL::forceScheme('https');
        }

        View::composer(['bo_cuc.khach_hang', 'thanh_phan.*', 'san_pham.*', 'trang_chu', 'tai_khoan.*'], static function ($view): void {
            try {
                $sanPhamRepo = app(SanPhamRepository::class);
                $soSanhRepo = app(SoSanhRepository::class);
                $yeuThichService = app(YeuThichVaGoiYService::class);

                $danhMucMenu = $sanPhamRepo->layDanhMucHoatDong();
                $thuongHieuMenu = $sanPhamRepo->layThuongHieuHoatDong();

                $soLuongGioHang = 0;
                $user = Auth::user();
                if ($user !== null) {
                    $soLuongGioHang = (int) CartItem::query()
                        ->whereHas('cart', static fn ($q) => $q->where('user_id', $user->id))
                        ->sum('quantity');
                }

                $soSanhData = ['so_luong' => 0, 'san_pham' => []];
                if (request()->hasSession()) {
                    $phien = $soSanhRepo->layHoacTaoPhienSoSanh($user?->id, request()->session()->getId());
                    $soSanhData = $soSanhRepo->layMaTranSoSanh($phien);
                }

                $yeuThichIds = $yeuThichService->layDanhSachIdYeuThich($user, request());

                $view->with([
                    'danhMucMenu' => $danhMucMenu,
                    'thuongHieuMenu' => $thuongHieuMenu,
                    'soLuongGioHang' => $soLuongGioHang,
                    'soSanhHeader' => $soSanhData,
                    'yeuThichIds' => $yeuThichIds,
                    'soLuongYeuThich' => count($yeuThichIds),
                ]);
            } catch (\Throwable) {
                $view->with([
                    'danhMucMenu' => collect(),
                    'thuongHieuMenu' => collect(),
                    'soLuongGioHang' => 0,
                    'soSanhHeader' => ['so_luong' => 0, 'san_pham' => []],
                    'yeuThichIds' => [],
                    'soLuongYeuThich' => 0,
                ]);
            }
        });
    }
}
