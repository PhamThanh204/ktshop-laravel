<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Services\GioHangService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GioHangController extends Controller
{
    public function __construct(
        private readonly GioHangService $gioHangService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $gioHang = $user !== null
            ? $this->gioHangService->layGioHang($user)
            : [
                'items' => collect(),
                'tong_so_luong' => 0,
                'tam_tinh' => 0.0,
                'tong_tiet_kiem' => 0.0,
                'phi_van_chuyen' => 0.0,
                'tong_thanh_toan' => 0.0,
            ];

        $maGiamGiaGoiY = Coupon::query()
            ->where('is_active', true)
            ->where('start_at', '<=', now())
            ->where('end_at', '>=', now())
            ->orderBy('min_order_amount')
            ->limit(4)
            ->get();

        return view('gio_hang.index', [
            'gioHang' => $gioHang,
            'maGiamGiaGoiY' => $maGiamGiaGoiY,
        ]);
    }
}
