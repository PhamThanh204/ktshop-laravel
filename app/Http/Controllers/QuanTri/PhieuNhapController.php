<?php

declare(strict_types=1);

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Models\ImportReceipt;
use App\Models\ProductVariant;
use App\Models\Supplier;
use App\Models\Warehouse;
use Illuminate\View\View;

class PhieuNhapController extends Controller
{
    public function index(): View
    {
        $phieuNhap = ImportReceipt::query()
            ->with(['supplier:id,name', 'warehouse:id,name', 'creator:id,full_name'])
            ->orderByDesc('import_date')
            ->paginate(15);

        return view('quan_tri.phieu_nhap.index', ['phieuNhap' => $phieuNhap]);
    }

    public function taoMoi(): View
    {
        return view('quan_tri.phieu_nhap.tao_moi', [
            'nhaCungCap' => Supplier::query()->where('status', 'active')->orderBy('name')->get(),
            'khoHang' => Warehouse::query()->where('is_active', true)->orderBy('id')->get(),
            'bienThe' => ProductVariant::query()
                ->with('product:id,name')
                ->where('status', '!=', 'inactive')
                ->orderBy('product_id')
                ->get(),
        ]);
    }

    public function chiTiet(int $id): View
    {
        $phieu = ImportReceipt::query()
            ->with(['supplier', 'warehouse', 'creator:id,full_name', 'items.variant.product', 'items.imeis'])
            ->findOrFail($id);

        return view('quan_tri.phieu_nhap.chi_tiet', ['phieu' => $phieu]);
    }
}
