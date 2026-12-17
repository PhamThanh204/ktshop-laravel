<?php

declare(strict_types=1);

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Repositories\ThongKeRepository;
use Illuminate\View\View;

class BangDieuKhienController extends Controller
{
    public function __construct(
        private readonly ThongKeRepository $thongKeRepo,
    ) {}

    public function index(): View
    {
        $tongQuan = $this->thongKeRepo->layTongQuanDashboard();
        $doanhThuNgay = $this->thongKeRepo->layDoanhThuTheoNgay(30);
        $banChay = $this->thongKeRepo->laySanPhamBanChay(6);
        $tonThap = $this->thongKeRepo->layBienTheTonKhoThap(8);
        $donMoiNhat = Order::query()
            ->with('user:id,full_name,email')
            ->orderByDesc('ordered_at')
            ->limit(6)
            ->get();

        return view('quan_tri.bang_dieu_khien', [
            'tongQuan' => $tongQuan,
            'doanhThuNgay' => $doanhThuNgay,
            'banChay' => $banChay,
            'tonThap' => $tonThap,
            'donMoiNhat' => $donMoiNhat,
        ]);
    }
}
