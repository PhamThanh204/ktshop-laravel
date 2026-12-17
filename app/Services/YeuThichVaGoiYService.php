<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Product;
use App\Models\ProductViewCounter;
use App\Models\ProductViewLog;
use App\Models\User;
use App\Models\UserWishlist;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class YeuThichVaGoiYService
{
    public const SESSION_WISHLIST_KEY = 'kt_yeu_thich_ids';

    public const SESSION_VIEWED_KEY = 'kt_da_xem_ids';

    private const SESSION_VIEW_DEDUPE_KEY = 'kt_view_dedupe_map';

    private const REQ_ATTR_WISHLIST_PREFIX = 'ktshop.wishlist_ids.';

    private const REQ_ATTR_VIEWED_PREFIX = 'ktshop.viewed_ids.';

    /**
     * Lấy danh sách product_id yêu thích (memoize trong cùng HTTP request; DB nếu đã đăng nhập, Session nếu khách).
     *
     * @return array<int, int>
     */
    public function layDanhSachIdYeuThich(?User $user, Request $request): array
    {
        $attrKey = self::REQ_ATTR_WISHLIST_PREFIX.($user !== null ? (string) $user->id : 'guest');
        if ($request->attributes->has($attrKey)) {
            return (array) $request->attributes->get($attrKey);
        }

        if ($user !== null) {
            $ids = UserWishlist::query()
                ->where('user_id', $user->id)
                ->orderByDesc('created_at')
                ->pluck('product_id')
                ->map(static fn ($id): int => (int) $id)
                ->values()
                ->all();
            $request->attributes->set($attrKey, $ids);

            return $ids;
        }

        if (! $request->hasSession()) {
            return [];
        }

        $raw = $request->session()->get(self::SESSION_WISHLIST_KEY, []);
        $ids = is_array($raw)
            ? array_values(array_unique(array_filter(array_map('intval', $raw), static fn (int $id): bool => $id > 0)))
            : [];
        $request->attributes->set($attrKey, $ids);

        return $ids;
    }

    /**
     * Lấy danh sách sản phẩm yêu thích đầy đủ thông tin thẻ sản phẩm (0 N+1 query).
     */
    public function laySanPhamYeuThich(?User $user, Request $request): Collection
    {
        $ids = $this->layDanhSachIdYeuThich($user, $request);
        if ($ids === []) {
            return collect();
        }

        $sanPhamMap = $this->ganDefaultVariant(
            $this->truyVanTheSanPham()
                ->whereIn('products.id', $ids)
                ->get()
        )->keyBy('id');

        return collect($ids)
            ->map(static fn (int $id) => $sanPhamMap->get($id))
            ->filter()
            ->values();
    }

    /**
     * Bật / tắt trạng thái yêu thích cho sản phẩm (lưu vào user_wishlists nếu đã đăng nhập).
     *
     * @return array<string, mixed>
     */
    public function chuyenDoiYeuThich(?User $user, Request $request, int $productId, ?int $variantId = null): array
    {
        $sanPham = Product::query()
            ->select(['id', 'name'])
            ->where('id', $productId)
            ->where('status', 'active')
            ->first();

        if ($sanPham === null) {
            return ['tim_thay' => false];
        }

        if ($user !== null) {
            $tonTai = UserWishlist::query()
                ->where('user_id', $user->id)
                ->where('product_id', $productId)
                ->first();

            if ($tonTai !== null) {
                $tonTai->delete();
                $daThich = false;
                $thongBao = "Đã bỏ {$sanPham->name} khỏi danh sách yêu thích.";
            } else {
                UserWishlist::query()->create([
                    'user_id' => $user->id,
                    'product_id' => $productId,
                    'variant_id' => $variantId,
                    'created_at' => now(),
                ]);
                $daThich = true;
                $thongBao = "Đã lưu {$sanPham->name} vào mục Yêu thích của bạn.";
            }

            $request->attributes->remove(self::REQ_ATTR_WISHLIST_PREFIX.(string) $user->id);
            $ids = $this->layDanhSachIdYeuThich($user, $request);
        } else {
            $ids = $this->layDanhSachIdYeuThich(null, $request);
            if (in_array($productId, $ids, true)) {
                $ids = array_values(array_filter($ids, static fn (int $id): bool => $id !== $productId));
                $daThich = false;
                $thongBao = "Đã bỏ {$sanPham->name} khỏi danh sách yêu thích.";
            } else {
                array_unshift($ids, $productId);
                $ids = array_values(array_unique($ids));
                $daThich = true;
                $thongBao = "Đã lưu {$sanPham->name} vào danh sách yêu thích.";
            }

            if ($request->hasSession()) {
                $request->session()->put(self::SESSION_WISHLIST_KEY, $ids);
            }
            $request->attributes->set(self::REQ_ATTR_WISHLIST_PREFIX.'guest', $ids);
        }

        return [
            'tim_thay' => true,
            'product_id' => $productId,
            'da_yeu_thich' => $daThich,
            'so_luong' => count($ids),
            'danh_sach_id' => $ids,
            'thong_bao' => $thongBao,
        ];
    }

    /**
     * Tự động gộp sản phẩm yêu thích (Session + localStorage) & lịch sử đã xem vào tài khoản ngay khi đăng nhập.
     *
     * @param  array<int, mixed>  $localWishlistIds
     */
    public function gopKhiDangNhap(User $user, Request $request, array $localWishlistIds = []): void
    {
        $sessionIds = $request->hasSession()
            ? (array) $request->session()->get(self::SESSION_WISHLIST_KEY, [])
            : [];

        $tatCaIds = array_values(array_unique(array_filter(
            array_map('intval', array_merge($sessionIds, $localWishlistIds)),
            static fn (int $id): bool => $id > 0
        )));

        if ($tatCaIds !== []) {
            $hopLeIds = Product::query()
                ->whereIn('id', $tatCaIds)
                ->where('status', 'active')
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            $daCoIds = UserWishlist::query()
                ->where('user_id', $user->id)
                ->whereIn('product_id', $hopLeIds)
                ->pluck('product_id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            $canThem = array_values(array_diff($hopLeIds, $daCoIds));
            if ($canThem !== []) {
                $now = now();
                $rows = array_map(static fn (int $pid): array => [
                    'user_id' => $user->id,
                    'product_id' => $pid,
                    'variant_id' => null,
                    'created_at' => $now,
                ], $canThem);
                UserWishlist::query()->insert($rows);
            }

            if ($request->hasSession()) {
                $request->session()->forget(self::SESSION_WISHLIST_KEY);
            }
        }

        // Gắn lịch sử xem của phiên vãng lai vào user_id vừa đăng nhập
        if ($request->hasSession()) {
            $sessionKey = $request->session()->getId();
            if ($sessionKey !== '') {
                ProductViewLog::query()
                    ->where('session_key', $sessionKey)
                    ->whereNull('user_id')
                    ->update(['user_id' => $user->id]);
            }
        }
    }

    /**
     * Ghi nhận lượt xem sản phẩm (chống spam F5 trong 15 phút cho bộ đếm tổng, luôn cập nhật lịch sử đã xem).
     */
    public function ghiNhanLuotXem(Product $sanPham, ?User $user, Request $request): void
    {
        $productId = (int) $sanPham->id;
        $sessionKey = $request->hasSession() ? $request->session()->getId() : null;
        $nowTs = time();
        $canTangDem = true;

        if ($request->hasSession()) {
            $dedupeMap = (array) $request->session()->get(self::SESSION_VIEW_DEDUPE_KEY, []);
            $lanTruoc = (int) ($dedupeMap[$productId] ?? 0);
            if ($lanTruoc > 0 && ($nowTs - $lanTruoc) < 900) {
                $canTangDem = false;
            } else {
                $dedupeMap[$productId] = $nowTs;
                $request->session()->put(self::SESSION_VIEW_DEDUPE_KEY, $dedupeMap);
            }

            // Cập nhật danh sách ID đã xem trong session (mới nhất ở đầu, tối đa 16 máy)
            $daXem = array_values(array_filter(
                array_map('intval', (array) $request->session()->get(self::SESSION_VIEWED_KEY, [])),
                static fn (int $id): bool => $id > 0 && $id !== $productId
            ));
            array_unshift($daXem, $productId);
            $request->session()->put(self::SESSION_VIEWED_KEY, array_slice($daXem, 0, 16));
        }
        $request->attributes->remove(self::REQ_ATTR_VIEWED_PREFIX.($user !== null ? (string) $user->id : 'guest'));

        try {
            // Cập nhật hoặc tạo log xem gần nhất (tránh phình bảng khi user xem lặp lại cùng 1 máy)
            $existingLog = ProductViewLog::query()
                ->where('product_id', $productId)
                ->when(
                    $user !== null,
                    static fn (Builder $q) => $q->where('user_id', $user->id),
                    static fn (Builder $q) => $q->whereNull('user_id')->where('session_key', $sessionKey)
                )
                ->first();

            if ($existingLog !== null) {
                $existingLog->update(['viewed_at' => now()]);
            } elseif ($user !== null || ($sessionKey !== null && $sessionKey !== '')) {
                ProductViewLog::query()->create([
                    'product_id' => $productId,
                    'user_id' => $user?->id,
                    'session_key' => $sessionKey,
                    'viewed_at' => now(),
                ]);
            }

            if ($canTangDem) {
                $counter = ProductViewCounter::query()->find($productId);
                if ($counter === null) {
                    ProductViewCounter::query()->create([
                        'product_id' => $productId,
                        'view_count' => 1,
                        'updated_at' => now(),
                    ]);
                } else {
                    DB::table('product_view_counters')
                        ->where('product_id', $productId)
                        ->update([
                            'view_count' => DB::raw('view_count + 1'),
                            'updated_at' => now(),
                        ]);
                }
            }
        } catch (\Throwable) {
            // Không làm gián đoạn trải nghiệm xem chi tiết sản phẩm nếu DB gặp lỗi ghi log tạm thời
        }
    }

    /**
     * Lấy danh sách sản phẩm xem nhiều nhất (kèm view_count, có cache).
     */
    public function laySanPhamXemNhieuNhat(int $gioiHan = 8): Collection
    {
        return Cache::remember(
            CacheService::KEY_XEM_NHIEU_PREFIX.$gioiHan,
            (int) config('ktshop.cache_ttl.xem_nhieu', 180),
            fn (): Collection => $this->ganDefaultVariant(
                $this->truyVanTheSanPham()
                    ->leftJoin('product_view_counters as pvc', 'pvc.product_id', '=', 'products.id')
                    ->addSelect(DB::raw('COALESCE(pvc.view_count, 0) as tong_luot_xem'))
                    ->orderByDesc(DB::raw('COALESCE(pvc.view_count, 0)'))
                    ->orderByDesc('products.sold_count')
                    ->limit($gioiHan)
                    ->get()
            )
        );
    }

    /**
     * Lấy danh sách sản phẩm người dùng vừa xem gần đây.
     */
    public function laySanPhamDaXem(?User $user, Request $request, ?int $loaiTruId = null, int $gioiHan = 8): Collection
    {
        $ids = $this->layDanhSachIdDaXem($user, $request, $loaiTruId, $gioiHan);
        if ($ids === []) {
            return collect();
        }

        $map = $this->ganDefaultVariant(
            $this->truyVanTheSanPham()
                ->whereIn('products.id', $ids)
                ->get()
        )->keyBy('id');

        return collect($ids)
            ->map(static fn (int $id) => $map->get($id))
            ->filter()
            ->values();
    }

    /**
     * Xóa sạch lịch sử sản phẩm đã xem của người dùng hiện tại.
     */
    public function xoaLichSuDaXem(?User $user, Request $request): void
    {
        if ($user !== null) {
            ProductViewLog::query()->where('user_id', $user->id)->delete();
        }

        if ($request->hasSession()) {
            $sessionKey = $request->session()->getId();
            if ($sessionKey !== '') {
                ProductViewLog::query()
                    ->where('session_key', $sessionKey)
                    ->whereNull('user_id')
                    ->delete();
            }
            $request->session()->forget(self::SESSION_VIEWED_KEY);
        }
        $request->attributes->set(self::REQ_ATTR_VIEWED_PREFIX.($user !== null ? (string) $user->id : 'guest'), []);
    }

    /**
     * Đề xuất dành riêng cho bạn dựa trên Thương hiệu, khoảng giá ±25% và Tính năng của các máy đã xem / yêu thích.
     * Tự động fallback sang sản phẩm bán chạy & đánh giá cao nhất nếu là khách mới.
     */
    public function layDeXuatDanhChoBan(?User $user, Request $request, ?int $loaiTruId = null, int $gioiHan = 8): Collection
    {
        $daXemIds = $this->layDanhSachIdDaXem($user, $request, null, 12);
        $yeuThichIds = $this->layDanhSachIdYeuThich($user, $request);
        $nguonIds = array_values(array_unique(array_merge($daXemIds, $yeuThichIds)));

        $loaiTru = $daXemIds;
        if ($loaiTruId !== null) {
            $loaiTru[] = $loaiTruId;
        }
        $loaiTru = array_values(array_unique($loaiTru));

        if ($nguonIds === []) {
            if ($loaiTru === []) {
                return Cache::remember(
                    CacheService::KEY_DE_XUAT_PREFIX.$gioiHan,
                    (int) config('ktshop.cache_ttl.de_xuat', 300),
                    fn (): Collection => $this->ganDefaultVariant(
                        $this->truyVanTheSanPham()
                            ->orderByDesc('products.sold_count')
                            ->orderByDesc('products.avg_rating')
                            ->limit($gioiHan)
                            ->get()
                    )
                );
            }

            return $this->ganDefaultVariant(
                $this->truyVanTheSanPham()
                    ->whereNotIn('products.id', $loaiTru)
                    ->orderByDesc('products.sold_count')
                    ->orderByDesc('products.avg_rating')
                    ->limit($gioiHan)
                    ->get()
            );
        }

        $nguonSanPham = Product::query()
            ->select(['id', 'brand_id', 'category_id'])
            ->whereIn('id', $nguonIds)
            ->with(['defaultVariant:id,product_id,sale_price', 'features:id'])
            ->get();

        $brandIds = $nguonSanPham->pluck('brand_id')->filter()->unique()->values()->all();
        $featureIds = $nguonSanPham->flatMap(static fn ($p) => $p->features->pluck('id'))->filter()->unique()->values()->all();
        $prices = $nguonSanPham->map(static fn ($p) => (float) ($p->defaultVariant?->sale_price ?? 0))->filter(static fn (float $v): bool => $v > 0);
        $avgPrice = $prices->isNotEmpty() ? (float) $prices->avg() : null;
        $giaMin = $avgPrice !== null ? $avgPrice * 0.75 : null;
        $giaMax = $avgPrice !== null ? $avgPrice * 1.25 : null;

        $ketQua = $this->truyVanTheSanPham()
            ->when($loaiTru !== [], static fn (Builder $q) => $q->whereNotIn('products.id', $loaiTru))
            ->where(static function (Builder $q) use ($brandIds, $featureIds, $giaMin, $giaMax): void {
                if ($brandIds !== []) {
                    $q->orWhereIn('products.brand_id', $brandIds);
                }
                if ($giaMin !== null && $giaMax !== null) {
                    $q->orWhereExists(static function ($sub) use ($giaMin, $giaMax): void {
                        $sub->selectRaw('1')
                            ->from('product_variants as pv')
                            ->whereColumn('pv.product_id', 'products.id')
                            ->where('pv.status', 'active')
                            ->whereBetween('pv.sale_price', [$giaMin, $giaMax]);
                    });
                }
                if ($featureIds !== []) {
                    $q->orWhereExists(static function ($sub) use ($featureIds): void {
                        $sub->selectRaw('1')
                            ->from('product_feature_map as pfm')
                            ->whereColumn('pfm.product_id', 'products.id')
                            ->whereIn('pfm.feature_id', $featureIds);
                    });
                }
            })
            ->orderByDesc('products.avg_rating')
            ->orderByDesc('products.sold_count')
            ->limit($gioiHan)
            ->get();

        // Bổ sung nếu số lượng còn ít hơn giới hạn
        if ($ketQua->count() < $gioiHan) {
            $daChon = array_values(array_unique(array_merge($loaiTru, $ketQua->pluck('id')->map(static fn ($id): int => (int) $id)->all())));
            $boSung = $this->truyVanTheSanPham()
                ->when($daChon !== [], static fn (Builder $q) => $q->whereNotIn('products.id', $daChon))
                ->orderByDesc('products.sold_count')
                ->orderByDesc('products.avg_rating')
                ->limit($gioiHan - $ketQua->count())
                ->get();
            $ketQua = $ketQua->concat($boSung)->values();
        }

        return $this->ganDefaultVariant($ketQua);
    }

    /**
     * Gợi ý cùng phân khúc (±25% giá bán và tương đồng tính năng) cho trang Chi tiết sản phẩm.
     */
    public function layGoiYCungPhanKhuc(Product $sanPham, int $gioiHan = 4): Collection
    {
        $giaThamChieu = (float) ($sanPham->defaultVariant?->sale_price ?? $sanPham->variants->first()?->sale_price ?? 0);
        $giaMin = $giaThamChieu > 0 ? $giaThamChieu * 0.75 : null;
        $giaMax = $giaThamChieu > 0 ? $giaThamChieu * 1.25 : null;

        $ketQua = $this->truyVanTheSanPham()
            ->where('products.id', '!=', $sanPham->id)
            ->when($giaMin !== null && $giaMax !== null, static function (Builder $q) use ($giaMin, $giaMax): void {
                $q->whereExists(static function ($sub) use ($giaMin, $giaMax): void {
                    $sub->selectRaw('1')
                        ->from('product_variants as pv')
                        ->whereColumn('pv.product_id', 'products.id')
                        ->where('pv.status', 'active')
                        ->whereBetween('pv.sale_price', [$giaMin, $giaMax]);
                });
            })
            ->orderByDesc('products.avg_rating')
            ->orderByDesc('products.sold_count')
            ->limit($gioiHan)
            ->get();

        if ($ketQua->count() < $gioiHan) {
            $daChon = array_merge([(int) $sanPham->id], $ketQua->pluck('id')->map(static fn ($id): int => (int) $id)->all());
            $boSung = $this->truyVanTheSanPham()
                ->whereNotIn('products.id', $daChon)
                ->orderByDesc('products.is_featured')
                ->orderByDesc('products.sold_count')
                ->limit($gioiHan - $ketQua->count())
                ->get();
            $ketQua = $ketQua->concat($boSung)->values();
        }

        return $this->ganDefaultVariant($ketQua);
    }

    /**
     * @return array<int, int>
     */
    private function layDanhSachIdDaXem(?User $user, Request $request, ?int $loaiTruId = null, int $gioiHan = 8): array
    {
        $attrKey = self::REQ_ATTR_VIEWED_PREFIX.($user !== null ? (string) $user->id : 'guest');

        if ($request->attributes->has($attrKey)) {
            $ids = (array) $request->attributes->get($attrKey);
        } else {
            $ids = [];
            try {
                if ($user !== null) {
                    $ids = ProductViewLog::query()
                        ->where('user_id', $user->id)
                        ->orderByDesc('viewed_at')
                        ->limit(16)
                        ->pluck('product_id')
                        ->map(static fn ($id): int => (int) $id)
                        ->all();
                } elseif ($request->hasSession()) {
                    $sessionIds = array_values(array_unique(array_filter(
                        array_map('intval', (array) $request->session()->get(self::SESSION_VIEWED_KEY, [])),
                        static fn (int $id): bool => $id > 0
                    )));
                    if ($sessionIds !== []) {
                        $ids = $sessionIds;
                    } elseif ($request->cookies->has((string) config('session.cookie'))) {
                        $sessionKey = $request->session()->getId();
                        if ($sessionKey !== '') {
                            $ids = ProductViewLog::query()
                                ->where('session_key', $sessionKey)
                                ->whereNull('user_id')
                                ->orderByDesc('viewed_at')
                                ->limit(16)
                                ->pluck('product_id')
                                ->map(static fn ($id): int => (int) $id)
                                ->all();
                        }
                    }
                }
            } catch (\Throwable) {
                $ids = [];
            }

            if ($ids === [] && $request->hasSession()) {
                $ids = array_map('intval', (array) $request->session()->get(self::SESSION_VIEWED_KEY, []));
            }

            $ids = array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
            $request->attributes->set($attrKey, $ids);
        }

        if ($loaiTruId !== null) {
            $ids = array_values(array_filter($ids, static fn (int $id): bool => $id !== $loaiTruId));
        }

        return array_slice($ids, 0, $gioiHan);
    }

    private function truyVanTheSanPham(): Builder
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

    private function ganDefaultVariant(Collection $sanPhamList): Collection
    {
        foreach ($sanPhamList as $sp) {
            if ($sp instanceof Product && $sp->relationLoaded('variants')) {
                $sp->setRelation('defaultVariant', $sp->variants->first());
            }
        }

        return $sanPhamList;
    }
}
