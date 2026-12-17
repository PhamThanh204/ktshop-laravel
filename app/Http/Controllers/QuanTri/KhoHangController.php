<?php

declare(strict_types=1);

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KhoHangController extends Controller
{
    public function index(): View
    {
        $khoHang = Warehouse::query()
            ->with('manager:id,full_name')
            ->withCount(['imeis as imei_ton_kho' => static fn ($q) => $q->where('status', 'in_stock')])
            ->withCount(['imeis as imei_da_ban' => static fn ($q) => $q->where('status', 'sold')])
            ->orderBy('id')
            ->get();

        return view('quan_tri.kho_hang', ['khoHang' => $khoHang]);
    }

    public function luu(Request $request): RedirectResponse
    {
        $duLieu = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:warehouses,code'],
            'name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        Warehouse::query()->create(array_merge($duLieu, [
            'code' => mb_strtoupper(trim($duLieu['code'])),
            'manager_id' => $request->user()->id,
            'is_active' => true,
        ]));

        return back()->with('thanh_cong', 'Đã thêm kho hàng mới.');
    }
}
