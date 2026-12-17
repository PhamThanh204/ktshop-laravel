<?php

declare(strict_types=1);

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\CacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DanhMucController extends Controller
{
    public function __construct(private readonly CacheService $cacheService) {}

    public function index(): View
    {
        $danhMuc = Category::query()
            ->with('parent:id,name')
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('quan_tri.danh_muc', ['danhMuc' => $danhMuc]);
    }

    public function luu(Request $request): RedirectResponse
    {
        $duLieu = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], ['name.required' => 'Vui lòng nhập tên danh mục.']);

        $slug = Str::slug($duLieu['name']);
        if (Category::query()->where('slug', $slug)->exists()) {
            $slug .= '-'.random_int(10, 99);
        }

        Category::query()->create([
            'parent_id' => $duLieu['parent_id'] ?? null,
            'name' => trim($duLieu['name']),
            'slug' => $slug,
            'description' => $duLieu['description'] ?? null,
            'sort_order' => (int) ($duLieu['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->cacheService->xoaCacheDanhMuc();

        return back()->with('thanh_cong', 'Đã thêm danh mục mới.');
    }

    public function capNhat(Request $request, int $id): RedirectResponse
    {
        $cat = Category::query()->findOrFail($id);
        $duLieu = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $cat->update([
            'name' => trim($duLieu['name']),
            'sort_order' => (int) ($duLieu['sort_order'] ?? $cat->sort_order),
            'is_active' => $request->boolean('is_active', false),
        ]);

        $this->cacheService->xoaCacheDanhMuc();

        return back()->with('thanh_cong', "Đã cập nhật danh mục {$cat->name}.");
    }

    public function xoa(int $id): RedirectResponse
    {
        $cat = Category::query()->withCount('products')->findOrFail($id);
        if ($cat->products_count > 0) {
            return back()->with('loi', 'Không thể xóa danh mục đang có sản phẩm. Hãy ẩn danh mục thay vì xóa.');
        }
        $cat->delete();
        $this->cacheService->xoaCacheDanhMuc();

        return back()->with('thanh_cong', 'Đã xóa danh mục thành công.');
    }
}
