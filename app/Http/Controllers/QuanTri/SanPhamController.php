<?php

declare(strict_types=1);

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductFeature;
use App\Models\ProductImage;
use App\Models\ProductSpecification;
use App\Models\ProductVariant;
use App\Models\SpecAttribute;
use App\Services\CacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SanPhamController extends Controller
{
    public function __construct(private readonly CacheService $cacheService) {}

    public function index(Request $request): View
    {
        $tuKhoa = trim((string) $request->query('tu_khoa', ''));
        $sanPham = Product::query()
            ->with(['category:id,name', 'brand:id,name', 'primaryImage:id,product_id,image_url'])
            ->withCount('variants')
            ->withSum('variants', 'stock_quantity')
            ->when($tuKhoa !== '', static function ($q) use ($tuKhoa): void {
                $like = $q->getConnection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
                $q->where('name', $like, '%'.$tuKhoa.'%');
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('quan_tri.san_pham.index', [
            'sanPham' => $sanPham,
            'tuKhoa' => $tuKhoa,
            'danhMuc' => Category::query()->orderBy('sort_order')->get(),
            'thuongHieu' => Brand::query()->orderBy('name')->get(),
        ]);
    }

    public function taoMoi(): View
    {
        return view('quan_tri.san_pham.form', [
            'sanPham' => null,
            'danhMuc' => Category::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'thuongHieu' => Brand::query()->where('is_active', true)->orderBy('name')->get(),
            'thongSoAttr' => SpecAttribute::query()->orderBy('sort_order')->get(),
            'tinhNang' => ProductFeature::query()->where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function luu(Request $request): RedirectResponse
    {
        $duLieu = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => ['required', 'integer', 'exists:brands,id'],
            'warranty_months' => ['required', 'integer', 'min:0', 'max:60'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'status' => ['required', 'in:draft,active,discontinued'],
            'sku' => ['required', 'string', 'max:64', 'unique:product_variants,sku'],
            'variant_name' => ['required', 'string', 'max:200'],
            'color' => ['nullable', 'string', 'max:60'],
            'color_group' => ['nullable', 'string', 'max:30'],
            'ram' => ['nullable', 'string', 'max:60'],
            'ram_gb' => ['nullable', 'integer', 'min:1'],
            'storage' => ['nullable', 'string', 'max:60'],
            'storage_gb' => ['nullable', 'integer', 'min:1'],
            'original_price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'image_url' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Vui lòng nhập tên sản phẩm.',
            'sku.required' => 'Vui lòng nhập mã SKU cho biến thể mặc định.',
            'sku.unique' => 'Mã SKU này đã tồn tại.',
        ]);

        $product = DB::transaction(function () use ($request, $duLieu): Product {
            $slug = Str::slug($duLieu['name']);
            if (Product::query()->where('slug', $slug)->exists()) {
                $slug .= '-'.random_int(100, 999);
            }

            $p = Product::query()->create([
                'category_id' => (int) $duLieu['category_id'],
                'brand_id' => (int) $duLieu['brand_id'],
                'name' => trim($duLieu['name']),
                'slug' => $slug,
                'short_description' => $duLieu['short_description'] ?? null,
                'description' => $duLieu['description'] ?? null,
                'warranty_months' => (int) $duLieu['warranty_months'],
                'is_featured' => $request->boolean('is_featured'),
                'status' => $duLieu['status'],
            ]);

            $ramGb = ! empty($duLieu['ram_gb']) ? (int) $duLieu['ram_gb'] : 8;
            $storageGb = ! empty($duLieu['storage_gb']) ? (int) $duLieu['storage_gb'] : 256;
            $ramLabel = ($duLieu['ram'] ?? null) ?: ($ramGb.'GB');
            $storageLabel = ($duLieu['storage'] ?? null) ?: ($storageGb >= 1024 ? ($storageGb / 1024).'TB' : $storageGb.'GB');

            $v = ProductVariant::query()->create([
                'product_id' => $p->id,
                'sku' => strtoupper(trim($duLieu['sku'])),
                'variant_name' => trim($duLieu['variant_name']),
                'color' => ($duLieu['color'] ?? null) ?: 'Đen',
                'color_group' => ($duLieu['color_group'] ?? null) ?: 'Đen',
                'ram' => $ramLabel,
                'ram_gb' => $ramGb,
                'storage' => $storageLabel,
                'storage_gb' => $storageGb,
                'original_price' => (float) $duLieu['original_price'],
                'sale_price' => (float) $duLieu['sale_price'],
                'cost_price' => (float) $duLieu['cost_price'],
                'stock_quantity' => 0,
                'is_default' => true,
                'status' => 'active',
            ]);

            ProductImage::query()->create([
                'product_id' => $p->id,
                'variant_id' => $v->id,
                'image_url' => ($duLieu['image_url'] ?? null) ?: '/hinh_anh/san_pham/placeholder-phone.png',
                'alt_text' => $p->name,
                'is_primary' => true,
                'sort_order' => 1,
            ]);

            $this->dongBoThongSoVaTinhNang($p, $request);

            return $p;
        });

        $this->cacheService->xoaCacheSanPham();

        return redirect("/quan-tri/san-pham/{$product->id}/sua")
            ->with('thanh_cong', "Đã tạo sản phẩm {$product->name}. Bạn có thể thêm biến thể hoặc nhập kho IMEI ngay.");
    }

    public function sua(int $id): View
    {
        $sanPham = Product::query()
            ->with(['variants', 'specifications', 'features', 'images'])
            ->findOrFail($id);

        return view('quan_tri.san_pham.form', [
            'sanPham' => $sanPham,
            'danhMuc' => Category::query()->orderBy('sort_order')->get(),
            'thuongHieu' => Brand::query()->orderBy('name')->get(),
            'thongSoAttr' => SpecAttribute::query()->orderBy('sort_order')->get(),
            'tinhNang' => ProductFeature::query()->orderBy('sort_order')->get(),
        ]);
    }

    public function capNhat(Request $request, int $id): RedirectResponse
    {
        $sanPham = Product::query()->findOrFail($id);
        $duLieu = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => ['required', 'integer', 'exists:brands,id'],
            'warranty_months' => ['required', 'integer', 'min:0', 'max:60'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'status' => ['required', 'in:draft,active,discontinued'],
        ]);

        DB::transaction(function () use ($sanPham, $duLieu, $request): void {
            $sanPham->update([
                'category_id' => (int) $duLieu['category_id'],
                'brand_id' => (int) $duLieu['brand_id'],
                'name' => trim($duLieu['name']),
                'short_description' => $duLieu['short_description'] ?? null,
                'description' => $duLieu['description'] ?? null,
                'warranty_months' => (int) $duLieu['warranty_months'],
                'is_featured' => $request->boolean('is_featured'),
                'status' => $duLieu['status'],
            ]);

            $this->dongBoThongSoVaTinhNang($sanPham, $request);
        });

        $this->cacheService->xoaCacheSanPham();

        return back()->with('thanh_cong', "Đã cập nhật thông tin sản phẩm {$sanPham->name}.");
    }

    public function themBienThe(Request $request, int $id): RedirectResponse
    {
        $sanPham = Product::query()->findOrFail($id);
        $duLieu = $request->validate([
            'sku' => ['required', 'string', 'max:64', 'unique:product_variants,sku'],
            'variant_name' => ['required', 'string', 'max:200'],
            'color' => ['nullable', 'string', 'max:60'],
            'color_group' => ['nullable', 'string', 'max:30'],
            'ram' => ['nullable', 'string', 'max:60'],
            'ram_gb' => ['nullable', 'integer', 'min:1'],
            'storage' => ['nullable', 'string', 'max:60'],
            'storage_gb' => ['nullable', 'integer', 'min:1'],
            'original_price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['required', 'numeric', 'min:0'],
        ]);

        $ramGb = ! empty($duLieu['ram_gb']) ? (int) $duLieu['ram_gb'] : null;
        $storageGb = ! empty($duLieu['storage_gb']) ? (int) $duLieu['storage_gb'] : null;

        ProductVariant::query()->create(array_merge($duLieu, [
            'product_id' => $sanPham->id,
            'sku' => strtoupper(trim($duLieu['sku'])),
            'ram' => ($duLieu['ram'] ?? null) ?: ($ramGb ? $ramGb.'GB' : null),
            'storage' => ($duLieu['storage'] ?? null) ?: ($storageGb ? ($storageGb >= 1024 ? ($storageGb / 1024).'TB' : $storageGb.'GB') : null),
            'stock_quantity' => 0,
            'is_default' => false,
            'status' => 'active',
        ]));

        $this->cacheService->xoaCacheSanPham();

        return back()->with('thanh_cong', 'Đã thêm phiên bản biến thể mới.');
    }

    private function dongBoThongSoVaTinhNang(Product $product, Request $request): void
    {
        $featureIds = array_map('intval', (array) $request->input('features', []));
        $product->features()->sync($featureIds);

        $specs = (array) $request->input('specs', []);
        foreach ($specs as $attrId => $row) {
            $val = trim((string) ($row['spec_value'] ?? ''));
            if ($val === '') {
                continue;
            }
            $num = isset($row['numeric_value']) && $row['numeric_value'] !== '' ? (float) $row['numeric_value'] : null;
            ProductSpecification::query()->updateOrCreate(
                ['product_id' => $product->id, 'attribute_id' => (int) $attrId],
                ['spec_value' => $val, 'numeric_value' => $num]
            );
        }
    }
}
