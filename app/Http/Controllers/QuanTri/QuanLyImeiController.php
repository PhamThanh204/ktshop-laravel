<?php

declare(strict_types=1);

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Models\ProductImei;
use App\Models\Warehouse;
use App\Repositories\KhoImeiRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuanLyImeiController extends Controller
{
    public function __construct(private readonly KhoImeiRepository $khoImeiRepo) {}

    public function index(Request $request): View
    {
        return view('quan_tri.imei.index', [
            'danhSachImei' => $this->khoImeiRepo->layDanhSachImeiQuanTri($request->query(), 25),
            'khoHang' => Warehouse::query()->orderBy('id')->get(),
            'boLoc' => $request->query(),
        ]);
    }

    public function capNhatTrangThai(Request $request, int $id): RedirectResponse
    {
        $imei = ProductImei::query()->findOrFail($id);
        $duLieu = $request->validate([
            'status' => ['required', 'in:in_stock,reserved,sold,warranty,defective,returned_to_supplier'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $imei->update([
            'status' => $duLieu['status'],
            'note' => $duLieu['note'] ?? $imei->note,
        ]);

        return back()->with('thanh_cong', "Đã cập nhật trạng thái IMEI {$imei->imei}.");
    }
}
