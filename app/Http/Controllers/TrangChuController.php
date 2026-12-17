<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Repositories\SanPhamRepository;
use App\Services\YeuThichVaGoiYService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrangChuController extends Controller
{
    public function __construct(
        private readonly SanPhamRepository $sanPhamRepo,
        private readonly YeuThichVaGoiYService $yeuThichGoiYService,
    ) {}

    public function index(Request $request): View
    {
        $sanPhamTrangChu = $this->sanPhamRepo->laySanPhamTrangChu();
        $user = $request->user();

        return view('trang_chu', [
            'heroBanners' => $this->sanPhamRepo->layBannerTheoViTri('hero_slider'),
            'sideBanners' => $this->sanPhamRepo->layBannerTheoViTri('hero_side'),
            'stripBanners' => $this->sanPhamRepo->layBannerTheoViTri('promo_strip'),
            'danhMuc' => $this->sanPhamRepo->layDanhMucHoatDong(),
            'thuongHieu' => $this->sanPhamRepo->layThuongHieuHoatDong(),
            'giaSoc' => $sanPhamTrangChu['gia_soc'],
            'noiBat' => $sanPhamTrangChu['noi_bat'],
            'banChay' => $sanPhamTrangChu['ban_chay'],
            'moiRaMat' => $sanPhamTrangChu['moi_ra_mat'],
            'xemNhieu' => $this->yeuThichGoiYService->laySanPhamXemNhieuNhat(8),
            'daXem' => $this->yeuThichGoiYService->laySanPhamDaXem($user, $request, null, 8),
            'deXuat' => $this->yeuThichGoiYService->layDeXuatDanhChoBan($user, $request, null, 8),
        ]);
    }
}
