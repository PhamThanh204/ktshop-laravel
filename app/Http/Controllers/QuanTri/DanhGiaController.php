<?php

declare(strict_types=1);

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Models\ProductReview;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DanhGiaController extends Controller
{
    public function index(Request $request): View
    {
        $danhGia = ProductReview::query()
            ->with(['product:id,name,slug', 'user:id,full_name,email', 'variant:id,variant_name'])
            ->when($request->filled('status'), static fn ($q) => $q->where('status', $request->query('status')))
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('quan_tri.danh_gia', [
            'danhGia' => $danhGia,
            'trangThaiLoc' => $request->query('status'),
        ]);
    }
}
