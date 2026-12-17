<?php

declare(strict_types=1);

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Models\ExportReceipt;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use App\Repositories\KhoImeiRepository;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PhieuXuatController extends Controller
{
    public function __construct(private readonly KhoImeiRepository $khoImeiRepo) {}

    public function index(): View
    {
        $phieuXuat = ExportReceipt::query()
            ->with(['warehouse:id,name', 'order:id,order_code,recipient_name', 'creator:id,full_name'])
            ->orderByDesc('export_date')
            ->paginate(15);

        return view('quan_tri.phieu_xuat.index', ['phieuXuat' => $phieuXuat]);
    }

    public function taoMoi(Request $request): View
    {
        return view('quan_tri.phieu_xuat.tao_moi', [
            'khoHang' => Warehouse::query()->where('is_active', true)->orderBy('id')->get(),
            'donCanXuat' => $this->khoImeiRepo->layDonHangCanXuatKho(),
            'bienThe' => ProductVariant::query()
                ->with('product:id,name')
                ->where('stock_quantity', '>', 0)
                ->orderBy('product_id')
                ->get(),
            'orderIdMacDinh' => $request->query('order_id') ? (int) $request->query('order_id') : null,
        ]);
    }

    public function chiTiet(int $id): View
    {
        $phieu = ExportReceipt::query()
            ->with(['warehouse', 'order', 'creator:id,full_name', 'items.variant.product', 'items.exportImeis.imei'])
            ->findOrFail($id);

        return view('quan_tri.phieu_xuat.chi_tiet', ['phieu' => $phieu]);
    }
}
