<?php

declare(strict_types=1);

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Services\CacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ThuongHieuController extends Controller
{
    public function __construct(private readonly CacheService $cacheService) {}

    public function index(): View
    {
        $thuongHieu = Brand::query()->withCount('products')->orderBy('id')->get();

        return view('quan_tri.thuong_hieu', ['thuongHieu' => $thuongHieu]);
    }

    public function luu(Request $request): RedirectResponse
    {
        $duLieu = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:brands,name'],
            'country' => ['nullable', 'string', 'max:100'],
            'logo_url' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ], [
            'name.required' => 'Vui lòng nhập tên thương hiệu.',
            'name.unique' => 'Thương hiệu này đã tồn tại.',
        ]);

        Brand::query()->create([
            'name' => trim($duLieu['name']),
            'slug' => Str::slug($duLieu['name']),
            'country' => $duLieu['country'] ?? null,
            'logo_url' => $duLieu['logo_url'] ?: '/hinh_anh/thuong_hieu/apple.png',
            'description' => $duLieu['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->cacheService->xoaCacheThuongHieu();

        return back()->with('thanh_cong', 'Đã thêm thương hiệu mới.');
    }

    public function capNhat(Request $request, int $id): RedirectResponse
    {
        $brand = Brand::query()->findOrFail($id);
        $duLieu = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:brands,name,'.$brand->id],
            'country' => ['nullable', 'string', 'max:100'],
        ]);

        $brand->update([
            'name' => trim($duLieu['name']),
            'country' => $duLieu['country'] ?? $brand->country,
            'is_active' => $request->boolean('is_active', false),
        ]);

        $this->cacheService->xoaCacheThuongHieu();

        return back()->with('thanh_cong', "Đã cập nhật thương hiệu {$brand->name}.");
    }

    public function xoa(int $id): RedirectResponse
    {
        $brand = Brand::query()->withCount('products')->findOrFail($id);
        if ($brand->products_count > 0) {
            return back()->with('loi', 'Không thể xóa thương hiệu đang gắn với sản phẩm.');
        }
        $brand->delete();
        $this->cacheService->xoaCacheThuongHieu();

        return back()->with('thanh_cong', 'Đã xóa thương hiệu.');
    }
}
