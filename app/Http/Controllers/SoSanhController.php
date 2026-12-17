<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Repositories\SanPhamRepository;
use App\Repositories\SoSanhRepository;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SoSanhController extends Controller
{
    public function __construct(
        private readonly SoSanhRepository $soSanhRepo,
        private readonly SanPhamRepository $sanPhamRepo,
    ) {}

    public function index(Request $request): View
    {
        $soSanh = $this->soSanhRepo->layPhienSoSanhHienTai(
            $request->user()?->id,
            $request->hasSession() ? $request->session()->getId() : ''
        );

        $maTran = $soSanh !== null
            ? $this->soSanhRepo->layMaTranSoSanh($soSanh)
            : $this->soSanhRepo->maTranRong();
        $dangSoSanhIds = array_values(array_filter(array_map(
            static fn (array $sp): int => (int) ($sp['product_id'] ?? 0),
            $maTran['san_pham'] ?? []
        )));

        $giaThamChieu = isset($maTran['san_pham'][0]['bien_the_dang_chon']['gia_ban'])
            ? (float) $maTran['san_pham'][0]['bien_the_dang_chon']['gia_ban']
            : null;

        $goiY = $this->sanPhamRepo->timKiemNhanh('', 8, $dangSoSanhIds, $giaThamChieu, true);
        if ($goiY->isEmpty()) {
            $goiY = $this->sanPhamRepo->laySanPhamTrangChu()['noi_bat']->take(8);
        }

        return view('so_sanh.index', [
            'maTran' => $maTran,
            'goiY' => $goiY,
        ]);
    }
}
