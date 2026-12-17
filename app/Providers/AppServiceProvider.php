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
            $request = request();
            $cacheAttr = 'ktshop.shared_view_data';

            if ($request->attributes->has($cacheAttr)) {
                $view->with($request->attributes->get($cacheAttr));

                return;
            }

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

                $soSanhData = $soSanhRepo->maTranRong();
                $coCookiePhien = $request->cookies->has((string) config('session.cookie'));
                if ($request->hasSession() && ($user !== null || $coCookiePhien)) {
                    $phien = $soSanhRepo->layPhienSoSanhHienTai($user?->id, $request->session()->getId());
                    if ($phien !== null) {
                        $soSanhData = $soSanhRepo->layMaTranSoSanh($phien);
                    }
                }

                $yeuThichIds = $yeuThichService->layDanhSachIdYeuThich($user, $request);

                $shared = [
                    'danhMucMenu' => $danhMucMenu,
                    'thuongHieuMenu' => $thuongHieuMenu,
                    'soLuongGioHang' => $soLuongGioHang,
                    'soSanhHeader' => $soSanhData,
                    'yeuThichIds' => $yeuThichIds,
                    'soLuongYeuThich' => count($yeuThichIds),
                ];
            } catch (\Throwable) {
                $shared = [
                    'danhMucMenu' => collect(),
                    'thuongHieuMenu' => collect(),
                    'soLuongGioHang' => 0,
                    'soSanhHeader' => ['comparison_id' => null, 'so_luong' => 0, 'san_pham' => [], 'nhom_thong_so' => [], 'tom_tat_noi_bat' => null],
                    'yeuThichIds' => [],
                    'soLuongYeuThich' => 0,
                ];
            }

            $request->attributes->set($cacheAttr, $shared);
            $view->with($shared);
        });
    }
}
