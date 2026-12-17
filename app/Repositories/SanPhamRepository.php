<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\BannerQuangCao;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductFeature;
use App\Models\ProductVariant;
use App\Models\SpecAttribute;
use App\Services\CacheService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class SanPhamRepository
{
    private const WHITELIST_SAP_XEP = [
        'noi_bat',
        'ban_chay',
        'moi_nhat',
        'gia_tang',
        'gia_giam',
        'giam_sau',
        'danh_gia_cao',
    ];

    /**
     * Lấy danh sách danh mục đang hoạt động (có cache).
     */
    public function layDanhMucHoatDong(): Collection
    {
        return Cache::remember(
            CacheService::KEY_DANH_MUC,
            (int) config('ktshop.cache_ttl.danh_muc', 1800),
            static fn (): Collection => Category::query()
                ->select(['id', 'parent_id', 'name', 'slug', 'description', 'image_url', 'sort_order'])
                ->where('is_active', true)
                ->withCount(['products' => static fn (Builder $q) => $q->where('status', 'active')])
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
        );
    }

    /**
     * Lấy danh sách thương hiệu đang hoạt động (có cache).
     */
    public function layThuongHieuHoatDong(): Collection
    {
        return Cache::remember(
            CacheService::KEY_THUONG_HIEU,
            (int) config('ktshop.cache_ttl.thuong_hieu', 1800),
            static fn (): Collection => Brand::query()
                ->select(['id', 'name', 'slug', 'logo_url', 'country'])
                ->where('is_active', true)
                ->withCount(['products' => static fn (Builder $q) => $q->where('status', 'active')])
                ->orderBy('id')
                ->get()
        );
    }

    /**
     * Lấy banner quảng cáo theo vị trí (nạp 1 lần toàn bộ banner đang chạy vào cache rồi lọc trong PHP).
     */
    public function layBannerTheoViTri(string $viTri = 'hero_slider'): Collection
    {
        $tatCa = Cache::remember(
            CacheService::KEY_BANNER_PREFIX.'tat_ca',
            (int) config('ktshop.cache_ttl.banner', 600),
            static function (): Collection {
                $now = now();

                return BannerQuangCao::query()
                    ->select(['id', 'title', 'subtitle', 'image_url', 'link_url', 'position', 'badge_text', 'bg_color', 'sort_order'])
                    ->where('is_active', true)
                    ->where(static fn (Builder $q) => $q->whereNull('start_at')->orWhere('start_at', '<=', $now))
                    ->where(static fn (Builder $q) => $q->whereNull('end_at')->orWhere('end_at', '>=', $now))
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get();
            }
        );

        if ($viTri === 'tat_ca') {
            return $tatCa;
        }

        return $tatCa->where('position', $viTri)->values();
    }

    /**
     * Tổng hợp tùy chọn bộ lọc động chuẩn điện thoại (có cache).
     *
     * @return array<string, mixed>
     */
    public function layBoLocHoatDong(): array
    {
        return Cache::remember(
            CacheService::KEY_BO_LOC,
            (int) config('ktshop.cache_ttl.bo_loc', 1200),
            function (): array {
                $features = ProductFeature::query()
                    ->select(['id', 'name', 'slug', 'feature_group', 'sort_order'])
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->get();

                $specAttrs = SpecAttribute::query()
                    ->select(['id', 'group_name', 'name', 'unit', 'data_type', 'sort_order'])
                    ->where('is_filterable', true)
                    ->orderBy('sort_order')
                    ->get();

                $ramOptions = ProductVariant::query()
                    ->where('status', 'active')
                    ->whereNotNull('ram_gb')
                    ->distinct()
                    ->orderBy('ram_gb')
                    ->pluck('ram_gb')
                    ->values();

                $storageOptions = ProductVariant::query()
                    ->where('status', 'active')
                    ->whereNotNull('storage_gb')
                    ->distinct()
                    ->orderBy('storage_gb')
                    ->pluck('storage_gb')
                    ->values();

                $colorGroups = ProductVariant::query()
                    ->where('status', 'active')
                    ->whereNotNull('color_group')
                    ->distinct()
                    ->orderBy('color_group')
                    ->pluck('color_group')
                    ->values();

                return [
                    'danh_muc' => $this->layDanhMucHoatDong(),
                    'thuong_hieu' => $this->layThuongHieuHoatDong(),
                    'nhu_cau' => $features->where('feature_group', 'usage')->values(),
                    'tinh_nang_dac_biet' => $features->where('feature_group', 'special')->values(),
                    'thong_so_loc' => $specAttrs,
                    'ram_gb' => $ramOptions,
                    'storage_gb' => $storageOptions,
                    'nhom_mau' => $colorGroups,
                    'muc_gia' => [
                        ['nhan' => 'Dưới 5 triệu', 'gia_tu' => 0, 'gia_den' => 5000000],
                        ['nhan' => '5 - 10 triệu', 'gia_tu' => 5000000, 'gia_den' => 10000000],
                        ['nhan' => '10 - 20 triệu', 'gia_tu' => 10000000, 'gia_den' => 20000000],
                        ['nhan' => '20 - 30 triệu', 'gia_tu' => 20000000, 'gia_den' => 30000000],
                        ['nhan' => 'Trên 30 triệu', 'gia_tu' => 30000000, 'gia_den' => null],
                    ],
                ];
            }
        );
    }

    /**
     * Lấy bộ sưu tập sản phẩm hiển thị trang chủ (gom ID rồi hydrate 1 lượt duy nhất + Cache).
     *
     * @return array<string, Collection>
     */
    public function laySanPhamTrangChu(): array
    {
        return Cache::remember(
            CacheService::KEY_TRANG_CHU,
            (int) config('ktshop.cache_ttl.trang_chu', 300),
            function (): array {
                $giaSocIds = Product::query()
                    ->where('status', 'active')
                    ->whereExists(static function ($sub): void {
                        $sub->selectRaw('1')
                            ->from('product_variants as pv')
                            ->whereColumn('pv.product_id', 'products.id')
                            ->where('pv.status', 'active')
                            ->where('pv.stock_quantity', '>', 0)
                            ->whereColumn('pv.sale_price', '<', 'pv.original_price');
                    })
                    ->orderByRaw("(SELECT MAX(CASE WHEN pv.original_price > 0 THEN ((pv.original_price - pv.sale_price) * 100.0 / pv.original_price) ELSE 0 END) FROM product_variants pv WHERE pv.product_id = products.id AND pv.status = 'active') DESC")
                    ->limit(8)
                    ->pluck('id')
                    ->all();

                $noiBatIds = Product::query()
                    ->where('status', 'active')
                    ->where('is_featured', true)
                    ->orderByDesc('sold_count')
                    ->orderByDesc('avg_rating')
                    ->limit(8)
                    ->pluck('id')
                    ->all();

                $banChayIds = Product::query()
                    ->where('status', 'active')
                    ->orderByDesc('sold_count')
                    ->orderByDesc('avg_rating')
                    ->limit(8)
                    ->pluck('id')
                    ->all();

                $moiRaMatIds = Product::query()
                    ->where('status', 'active')
                    ->orderByDesc('created_at')
                    ->limit(8)
                    ->pluck('id')
                    ->all();

                $tatCaIds = array_values(array_unique(array_merge($giaSocIds, $noiBatIds, $banChayIds, $moiRaMatIds)));
                $map = $tatCaIds === []
                    ? collect()
                    : $this->ganDefaultVariant(
                        $this->khoiTaoTruyVanTheSanPham()
                            ->whereIn('products.id', $tatCaIds)
                            ->get()
                    )->keyBy('id');

                $anhXa = static fn (array $ids): Collection => collect($ids)
                    ->map(static fn ($id) => $map->get($id))
                    ->filter()
                    ->values();

                return [
                    'gia_soc' => $anhXa($giaSocIds),
                    'noi_bat' => $anhXa($noiBatIds),
                    'ban_chay' => $anhXa($banChayIds),
                    'moi_ra_mat' => $anhXa($moiRaMatIds),
                ];
            }
        );
    }

    /**
     * Lọc sản phẩm đa tiêu chí tối ưu cho SQL Server (sử dụng WHERE EXISTS + Index Seek).
     *
     * @param  array<string, mixed>  $boLoc
     */
    public function locSanPhamDaTieuChi(array $boLoc, int $moiTrang = 16): LengthAwarePaginator
    {
        $query = $this->khoiTaoTruyVanTheSanPham();

        // 1. Tìm kiếm theo từ khóa
        $tuKhoa = trim((string) ($boLoc['tu_khoa'] ?? $boLoc['q'] ?? ''));
        if ($tuKhoa !== '') {
            $mauTim = '%'.$tuKhoa.'%';
            $like = $query->getConnection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
            $query->where(static function (Builder $q) use ($mauTim, $like): void {
                $q->where('products.name', $like, $mauTim)
                    ->orWhere('products.short_description', $like, $mauTim)
                    ->orWhereHas('brand', static fn (Builder $b) => $b->where('name', $like, $mauTim))
                    ->orWhereExists(static function ($sub) use ($mauTim, $like): void {
                        $sub->selectRaw('1')
                            ->from('product_variants as pv_s')
                            ->whereColumn('pv_s.product_id', 'products.id')
                            ->where(static function ($s) use ($mauTim, $like): void {
                                $s->where('pv_s.sku', $like, $mauTim)
                                    ->orWhere('pv_s.variant_name', $like, $mauTim);
                            });
                    });
            });
        }

        // 2. Lọc theo danh mục (hỗ trợ slug hoặc id, gồm cả danh mục con)
        if (! empty($boLoc['danh_muc'])) {
            $danhMucGiaTri = $boLoc['danh_muc'];
            $danhMucIds = Category::query()
                ->where(static function (Builder $q) use ($danhMucGiaTri): void {
                    if (is_numeric($danhMucGiaTri)) {
                        $q->where('id', (int) $danhMucGiaTri)->orWhere('parent_id', (int) $danhMucGiaTri);
                    } else {
                        $q->where('slug', (string) $danhMucGiaTri);
                    }
                })
                ->pluck('id');

            if ($danhMucIds->isNotEmpty()) {
                $childIds = Category::query()->whereIn('parent_id', $danhMucIds)->pluck('id');
                $query->whereIn('products.category_id', $danhMucIds->merge($childIds)->unique()->all());
            }
        }

        // 3. Lọc theo thương hiệu (hỗ trợ nhiều hãng dạng mảng hoặc chuỗi phân cách phẩy)
        $thuongHieuList = $this->chuanHoaMangLoc($boLoc['thuong_hieu'] ?? null);
        if ($thuongHieuList !== []) {
            $brandIds = Brand::query()
                ->where(static function (Builder $q) use ($thuongHieuList): void {
                    $numeric = array_filter($thuongHieuList, static fn ($v): bool => is_numeric($v));
                    $slugs = array_filter($thuongHieuList, static fn ($v): bool => ! is_numeric($v));
                    if ($numeric !== []) {
                        $q->orWhereIn('id', array_map('intval', $numeric));
                    }
                    if ($slugs !== []) {
                        $q->orWhereIn('slug', $slugs);
                    }
                })
                ->pluck('id')
                ->all();

            if ($brandIds !== []) {
                $query->whereIn('products.brand_id', $brandIds);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        // 4. Lọc theo biến thể (giá, RAM, ROM, nhóm màu, còn hàng, đang giảm giá) bằng 1 WHERE EXISTS
        $giaTu = isset($boLoc['gia_tu']) && $boLoc['gia_tu'] !== '' ? (float) $boLoc['gia_tu'] : null;
        $giaDen = isset($boLoc['gia_den']) && $boLoc['gia_den'] !== '' ? (float) $boLoc['gia_den'] : null;
        $ramGbList = array_map('intval', $this->chuanHoaMangLoc($boLoc['ram_gb'] ?? null));
        $storageGbList = array_map('intval', $this->chuanHoaMangLoc($boLoc['storage_gb'] ?? null));
        $nhomMauList = $this->chuanHoaMangLoc($boLoc['nhom_mau'] ?? null);
        $chiConHang = filter_var($boLoc['con_hang'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $chiGiamGia = filter_var($boLoc['giam_gia'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($giaTu !== null || $giaDen !== null || $ramGbList !== [] || $storageGbList !== [] || $nhomMauList !== [] || $chiConHang || $chiGiamGia) {
            $query->whereExists(static function ($sub) use ($giaTu, $giaDen, $ramGbList, $storageGbList, $nhomMauList, $chiConHang, $chiGiamGia): void {
                $sub->selectRaw('1')
                    ->from('product_variants as pv')
                    ->whereColumn('pv.product_id', 'products.id')
                    ->where('pv.status', 'active');

                if ($giaTu !== null) {
                    $sub->where('pv.sale_price', '>=', $giaTu);
                }
                if ($giaDen !== null) {
                    $sub->where('pv.sale_price', '<=', $giaDen);
                }
                if ($ramGbList !== []) {
                    $sub->whereIn('pv.ram_gb', $ramGbList);
                }
                if ($storageGbList !== []) {
                    $sub->whereIn('pv.storage_gb', $storageGbList);
                }
                if ($nhomMauList !== []) {
                    $sub->whereIn('pv.color_group', $nhomMauList);
                }
                if ($chiConHang) {
                    $sub->where('pv.stock_quantity', '>', 0);
                }
                if ($chiGiamGia) {
                    $sub->whereColumn('pv.sale_price', '<', 'pv.original_price');
                }
            });
        }

        // 5. Lọc theo tính năng / nhu cầu (WHERE EXISTS tận dụng idx_pfm_feature_product)
        $tinhNangList = $this->chuanHoaMangLoc($boLoc['tinh_nang'] ?? null);
        if ($tinhNangList !== []) {
            $featureIds = ProductFeature::query()
                ->where(static function (Builder $q) use ($tinhNangList): void {
                    $numeric = array_filter($tinhNangList, static fn ($v): bool => is_numeric($v));
                    $slugs = array_filter($tinhNangList, static fn ($v): bool => ! is_numeric($v));
                    if ($numeric !== []) {
                        $q->orWhereIn('id', array_map('intval', $numeric));
                    }
                    if ($slugs !== []) {
                        $q->orWhereIn('slug', $slugs);
                    }
                })
                ->pluck('id')
                ->all();

            foreach ($featureIds as $fid) {
                $query->whereExists(static function ($sub) use ($fid): void {
                    $sub->selectRaw('1')
                        ->from('product_feature_map as pfm')
                        ->whereColumn('pfm.product_id', 'products.id')
                        ->where('pfm.feature_id', $fid);
                });
            }
        }

        // 6. Lọc thông số số học theo khoảng (tận dụng idx_product_spec_numeric)
        $this->apDungLocThongSoSo($query, 'Dung lượng pin', $boLoc['pin_tu'] ?? null, $boLoc['pin_den'] ?? null);
        $this->apDungLocThongSoSo($query, 'Công suất sạc nhanh', $boLoc['sac_nhanh_tu'] ?? null, null);
        $this->apDungLocThongSoSo($query, 'Tần số quét', $boLoc['tan_so_quet_tu'] ?? null, null);
        $this->apDungLocThongSoSo($query, 'Kích thước màn hình', $boLoc['man_hinh_tu'] ?? null, $boLoc['man_hinh_den'] ?? null);

        // 7. Lọc thông số dạng chọn (Hệ điều hành)
        if (! empty($boLoc['he_dieu_hanh'])) {
            $os = trim((string) $boLoc['he_dieu_hanh']);
            $likeOs = $query->getConnection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
            $query->whereExists(static function ($sub) use ($os, $likeOs): void {
                $sub->selectRaw('1')
                    ->from('product_specifications as ps')
                    ->join('spec_attributes as sa', 'sa.id', '=', 'ps.attribute_id')
                    ->whereColumn('ps.product_id', 'products.id')
                    ->where('sa.name', 'Hệ điều hành')
                    ->where('ps.spec_value', $likeOs, '%'.$os.'%');
            });
        }

        // 8. Sắp xếp động an toàn qua whitelist cố định
        $sapXepRaw = (string) ($boLoc['sap_xep'] ?? 'noi_bat');
        $sapXep = in_array($sapXepRaw, self::WHITELIST_SAP_XEP, true) ? $sapXepRaw : 'noi_bat';

        match ($sapXep) {
            'ban_chay' => $query->orderByDesc('products.sold_count')->orderByDesc('products.avg_rating'),
            'moi_nhat' => $query->orderByDesc('products.created_at'),
            'danh_gia_cao' => $query->orderByDesc('products.avg_rating')->orderByDesc('products.review_count'),
            'gia_tang' => $query->orderByRaw("(SELECT MIN(pv.sale_price) FROM product_variants pv WHERE pv.product_id = products.id AND pv.status = 'active') ASC"),
            'gia_giam' => $query->orderByRaw("(SELECT MIN(pv.sale_price) FROM product_variants pv WHERE pv.product_id = products.id AND pv.status = 'active') DESC"),
            'giam_sau' => $query->orderByRaw("(SELECT MAX(CASE WHEN pv.original_price > 0 THEN ((pv.original_price - pv.sale_price) * 100.0 / pv.original_price) ELSE 0 END) FROM product_variants pv WHERE pv.product_id = products.id AND pv.status = 'active') DESC"),
            default => $query->orderByDesc('products.is_featured')->orderByDesc('products.sold_count')->orderByDesc('products.id'),
        };

        $paginator = $query->paginate(max(1, min(48, $moiTrang)))->withQueryString();
        $this->ganDefaultVariant($paginator->getCollection());

        return $paginator;
    }

    /**
     * Tìm kiếm nhanh cho ô tìm kiếm Header và Popup So sánh nhanh (hỗ trợ gợi ý mặc định + loại trừ máy đã chọn + lọc tầm giá).
     *
     * @param  array<int, int>  $loaiTruIds
     */
    public function timKiemNhanh(
        string $tuKhoa,
        int $gioiHan = 8,
        array $loaiTruIds = [],
        ?float $giaThamChieu = null,
        bool $goiYMacDinh = false
    ): Collection {
        $tuKhoaSach = trim($tuKhoa);
        if ($tuKhoaSach === '' && ! $goiYMacDinh) {
            return collect();
        }

        $query = $this->khoiTaoTruyVanTheSanPham()
            ->when($loaiTruIds !== [], static fn (Builder $q) => $q->whereNotIn('products.id', $loaiTruIds));

        if ($tuKhoaSach !== '') {
            $mau = '%'.$tuKhoaSach.'%';
            $like = $query->getConnection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
            $query->where(static function (Builder $q) use ($mau, $like): void {
                $q->where('products.name', $like, $mau)
                    ->orWhereHas('brand', static fn (Builder $b) => $b->where('name', $like, $mau))
                    ->orWhereExists(static function ($sub) use ($mau, $like): void {
                        $sub->selectRaw('1')
                            ->from('product_variants as pv')
                            ->whereColumn('pv.product_id', 'products.id')
                            ->where(static function ($s) use ($mau, $like): void {
                                $s->where('pv.sku', $like, $mau)
                                    ->orWhere('pv.variant_name', $like, $mau);
                            });
                    });
            });
        } elseif ($giaThamChieu !== null && $giaThamChieu > 0) {
            $min = $giaThamChieu * 0.65;
            $max = $giaThamChieu * 1.35;
            $uuTienTamGia = (clone $query)
                ->whereExists(static function ($sub) use ($min, $max): void {
                    $sub->selectRaw('1')
                        ->from('product_variants as pv')
                        ->whereColumn('pv.product_id', 'products.id')
                        ->where('pv.status', 'active')
                        ->whereBetween('pv.sale_price', [$min, $max]);
                })
                ->orderByDesc('products.is_featured')
                ->orderByDesc('products.sold_count')
                ->limit($gioiHan)
                ->get();

            if ($uuTienTamGia->count() >= $gioiHan) {
                return $this->ganDefaultVariant($uuTienTamGia);
            }

            $daCo = array_merge($loaiTruIds, $uuTienTamGia->pluck('id')->map(static fn ($id): int => (int) $id)->all());
            $boSung = $this->khoiTaoTruyVanTheSanPham()
                ->when($daCo !== [], static fn (Builder $q) => $q->whereNotIn('products.id', $daCo))
                ->orderByDesc('products.is_featured')
                ->orderByDesc('products.sold_count')
                ->limit($gioiHan - $uuTienTamGia->count())
                ->get();

            return $this->ganDefaultVariant($uuTienTamGia->concat($boSung)->values());
        }

        return $this->ganDefaultVariant(
            $query
                ->orderByDesc('products.is_featured')
                ->orderByDesc('products.sold_count')
                ->limit($gioiHan)
                ->get()
        );
    }

    /**
     * Lấy chi tiết đầy đủ của 1 sản phẩm theo slug.
     */
    public function layChiTietTheoSlug(string $slug): ?Product
    {
        $product = Product::query()
            ->where('slug', $slug)
            ->where('status', 'active')
            ->with([
                'brand:id,name,slug,logo_url,country',
                'category:id,name,slug,parent_id',
                'variants' => static fn ($q) => $q->where('status', '!=', 'inactive')
                    ->select(['id', 'product_id', 'sku', 'variant_name', 'color', 'color_group', 'storage', 'storage_gb', 'ram', 'ram_gb', 'original_price', 'sale_price', 'stock_quantity', 'is_default', 'status']),
                'images' => static fn ($q) => $q->select(['id', 'product_id', 'variant_id', 'image_url', 'alt_text', 'is_primary', 'sort_order']),
                'specifications.attribute:id,group_name,name,unit,data_type,sort_order',
                'features:id,name,slug,feature_group',
            ])
            ->first();

        if ($product !== null) {
            $macDinh = $product->variants->firstWhere('status', 'active') ?? $product->variants->first();
            $product->setRelation('defaultVariant', $macDinh);
        }

        return $product;
    }

    /**
     * Lấy danh sách biến thể và ảnh tương ứng cho endpoint AJAX đổi màu/RAM/ROM.
     *
     * @return array<string, mixed>
     */
    public function layBienTheCuaSanPham(int $productId): array
    {
        $product = Product::query()
            ->select(['id', 'name', 'slug', 'warranty_months'])
            ->where('id', $productId)
            ->where('status', 'active')
            ->with([
                'variants' => static fn ($q) => $q->where('status', '!=', 'inactive')
                    ->select(['id', 'product_id', 'sku', 'variant_name', 'color', 'color_group', 'storage', 'storage_gb', 'ram', 'ram_gb', 'original_price', 'sale_price', 'stock_quantity', 'is_default', 'status']),
                'images' => static fn ($q) => $q->select(['id', 'product_id', 'variant_id', 'image_url', 'alt_text', 'is_primary', 'sort_order']),
            ])
            ->firstOrFail();

        return [
            'san_pham' => $product,
            'bien_the' => $product->variants,
            'hinh_anh' => $product->images,
        ];
    }

    /**
     * Lấy sản phẩm liên quan cùng danh mục hoặc thương hiệu.
     */
    public function laySanPhamLienQuan(Product $sanPham, int $gioiHan = 4): Collection
    {
        return $this->ganDefaultVariant(
            $this->khoiTaoTruyVanTheSanPham()
                ->where('products.id', '!=', $sanPham->id)
                ->where(static function (Builder $q) use ($sanPham): void {
                    $q->where('products.brand_id', $sanPham->brand_id)
                        ->orWhere('products.category_id', $sanPham->category_id);
                })
                ->orderByDesc('products.is_featured')
                ->orderByDesc('products.sold_count')
                ->limit($gioiHan)
                ->get()
        );
    }

    /**
     * Khởi tạo query thẻ sản phẩm tối ưu cột & Eager Loading chống N+1 (không lặp ORDER BY cho SQL Server).
     */
    private function khoiTaoTruyVanTheSanPham(): Builder
    {
        return Product::query()
            ->select([
                'products.id',
                'products.category_id',
                'products.brand_id',
                'products.name',
                'products.slug',
                'products.short_description',
                'products.warranty_months',
                'products.is_featured',
                'products.status',
                'products.avg_rating',
                'products.review_count',
                'products.sold_count',
                'products.created_at',
            ])
            ->where('products.status', 'active')
            ->with([
                'brand:id,name,slug,logo_url',
                'category:id,name,slug',
                'variants' => static fn ($q) => $q->where('status', 'active')
                    ->select(['id', 'product_id', 'sku', 'variant_name', 'color', 'color_group', 'storage', 'storage_gb', 'ram', 'ram_gb', 'original_price', 'sale_price', 'stock_quantity', 'is_default', 'status']),
                'primaryImage:id,product_id,variant_id,image_url,alt_text,is_primary,sort_order',
                'features:id,name,slug,feature_group',
                'specifications' => static fn ($q) => $q->select(['id', 'product_id', 'attribute_id', 'spec_value', 'numeric_value'])
                    ->with('attribute:id,name,unit,sort_order'),
            ]);
    }

    /**
     * Gán quan hệ defaultVariant từ variants đã nạp sẵn (tránh truy vấn lặp product_variants).
     */
    private function ganDefaultVariant(Collection $sanPhamList): Collection
    {
        foreach ($sanPhamList as $sp) {
            if ($sp instanceof Product && $sp->relationLoaded('variants')) {
                $sp->setRelation('defaultVariant', $sp->variants->first());
            }
        }

        return $sanPhamList;
    }

    /**
     * Áp dụng lọc khoảng số trên product_specifications (tận dụng idx_product_spec_numeric).
     */
    private function apDungLocThongSoSo(Builder $query, string $tenThuocTinh, mixed $giaTriTu, mixed $giaTriDen): void
    {
        $min = $giaTriTu !== null && $giaTriTu !== '' ? (float) $giaTriTu : null;
        $max = $giaTriDen !== null && $giaTriDen !== '' ? (float) $giaTriDen : null;

        if ($min === null && $max === null) {
            return;
        }

        $query->whereExists(static function ($sub) use ($tenThuocTinh, $min, $max): void {
            $sub->selectRaw('1')
                ->from('product_specifications as ps')
                ->join('spec_attributes as sa', 'sa.id', '=', 'ps.attribute_id')
                ->whereColumn('ps.product_id', 'products.id')
                ->where('sa.name', $tenThuocTinh)
                ->whereNotNull('ps.numeric_value');

            if ($min !== null) {
                $sub->where('ps.numeric_value', '>=', $min);
            }
            if ($max !== null) {
                $sub->where('ps.numeric_value', '<=', $max);
            }
        });
    }

    /**
     * Chuẩn hóa giá trị lọc dạng chuỗi phân tách phẩy hoặc mảng sang mảng sạch.
     *
     * @return array<int, string>
     */
    private function chuanHoaMangLoc(mixed $giaTri): array
    {
        if ($giaTri === null || $giaTri === '') {
            return [];
        }

        $items = is_array($giaTri) ? $giaTri : explode(',', (string) $giaTri);

        return array_values(array_filter(
            array_map(static fn ($v): string => trim((string) $v), $items),
            static fn (string $v): bool => $v !== ''
        ));
    }
}
