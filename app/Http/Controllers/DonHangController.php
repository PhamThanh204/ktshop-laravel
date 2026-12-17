<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Repositories\DonHangRepository;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DonHangController extends Controller
{
    public function __construct(
        private readonly DonHangRepository $donHangRepo,
    ) {}

    public function danhSach(Request $request): View
    {
        $trangThai = $request->query('trang_thai');
        $donHang = $this->donHangRepo->layDanhSachCuaNguoiDung(
            (int) $request->user()->id,
            is_string($trangThai) ? $trangThai : null,
            10
        );

        return view('don_hang.danh_sach', [
            'donHang' => $donHang,
            'trangThaiHienTai' => $trangThai,
        ]);
    }

    public function chiTiet(Request $request, string $maDon): View
    {
        $user = $request->user();
        $order = $this->donHangRepo->layChiTietTheoMaDon(
            $maDon,
            $user->laQuanTri() ? null : (int) $user->id
        );

        if ($order === null) {
            abort(404, 'Không tìm thấy đơn hàng.');
        }

        return view('don_hang.chi_tiet', [
            'order' => $order,
        ]);
    }
}
