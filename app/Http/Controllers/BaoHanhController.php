<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Repositories\DonHangRepository;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BaoHanhController extends Controller
{
    public function __construct(
        private readonly DonHangRepository $donHangRepo,
    ) {}

    public function index(Request $request): View
    {
        $tuKhoa = trim((string) $request->query('tu_khoa', ''));
        $ketQua = $tuKhoa !== '' ? $this->donHangRepo->traCuuBaoHanh($tuKhoa) : [];

        return view('bao_hanh.index', [
            'tuKhoa' => $tuKhoa,
            'ketQua' => $ketQua,
        ]);
    }
}
