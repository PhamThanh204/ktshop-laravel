<?php

declare(strict_types=1);

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NhaCungCapController extends Controller
{
    public function index(): View
    {
        $nhaCungCap = Supplier::query()->withCount('importReceipts')->orderByDesc('id')->get();

        return view('quan_tri.nha_cung_cap', ['nhaCungCap' => $nhaCungCap]);
    }

    public function luu(Request $request): RedirectResponse
    {
        $duLieu = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:suppliers,code'],
            'name' => ['required', 'string', 'max:200'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'tax_code' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        Supplier::query()->create(array_merge($duLieu, [
            'code' => mb_strtoupper(trim($duLieu['code'])),
            'status' => 'active',
        ]));

        return back()->with('thanh_cong', 'Đã thêm nhà cung cấp mới.');
    }
}
