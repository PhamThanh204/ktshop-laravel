<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Helpers\DinhDangHelper;
use App\Models\ProductComparison;
use App\Models\ProductComparisonItem;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SoSanhRepository
{
    /**
     * Thứ tự hiển thị ưu tiên cho các nhóm thông số kỹ thuật.
     */
    private const THU_TU_NHOM = [
        'Màn hình' => 1,
        'Hiệu năng' => 2,
        'Camera' => 3,
        'Pin & Sạc' => 4,
        'Thiết kế & Kết nối' => 5,
    ];

    /**
     * Trả về cấu trúc ma trận so sánh rỗng (không tốn truy vấn DB).
     *
     * @return array<string, mixed>
     */
    public function maTranRong(): array
    {
        return [
            'comparison_id' => null,
            'so_luong' => 0,
            'san_pham' => [],
            'nhom_thong_so' => [],
            'tom_tat_noi_bat' => null,
        ];
    }

    /**
     * Chỉ đọc phiên so sánh hiện có (không tự INSERT bản ghi rỗng khi khách chỉ xem trang).
     */
    public function layPhienSoSanhHienTai(?int $userId, string $sessionKey): ?ProductComparison
    {
        if ($userId !== null) {
            return ProductComparison::query()
                ->where('user_id', $userId)
                ->first();
        }

        if ($sessionKey === '') {
            return null;
        }

        return ProductComparison::query()
            ->where('session_key', $sessionKey)
            ->whereNull('user_id')
            ->first();
    }

    /**
     * Lấy hoặc tạo phiên so sánh theo user_id (đã đăng nhập) hoặc session_key (khách vãng lai).
     */
    public function layHoacTaoPhienSoSanh(?int $userId, string $sessionKey): ProductComparison
    {
        if ($userId !== null) {
            $userComp = ProductComparison::query()->firstOrCreate(
                ['user_id' => $userId],
                ['session_key' => null]
            );

            // Hợp nhất sản phẩm so sánh từ session ẩn danh vào tài khoản nếu còn chỗ
            $sessionComp = ProductComparison::query()
                ->where('session_key', $sessionKey)
                ->whereNull('user_id')
                ->with('items')
                ->first();

            if ($sessionComp !== null) {
                $existingProductIds = $userComp->items()->pluck('product_id')->all();
                $count = count($existingProductIds);

                foreach ($sessionComp->items as $sItem) {
                    if ($count >= 3) {
                        break;
                    }
                    if (! in_array($sItem->product_id, $existingProductIds, true)) {
                        $count++;
                        ProductComparisonItem::query()->create([
                            'comparison_id' => $userComp->id,
                            'product_id' => $sItem->product_id,
                            'variant_id' => $sItem->variant_id,
                            'sort_order' => $count,
                            'added_at' => now(),
                        ]);
                        $existingProductIds[] = $sItem->product_id;
                    }
                }
                $sessionComp->delete();
            }

            return $userComp;
        }

        return ProductComparison::query()->firstOrCreate(
            ['session_key' => $sessionKey, 'user_id' => null],
            ['user_id' => null]
        );
    }

    /**
     * Thêm sản phẩm vào danh sách so sánh (để SQL Server Trigger kiểm tra tối đa 3 máy & biến thể hợp lệ).
     */
    public function themSanPham(ProductComparison $soSanh, int $productId, ?int $variantId = null): ProductComparisonItem
    {
        $daTonTai = ProductComparisonItem::query()
            ->where('comparison_id', $soSanh->id)
            ->where('product_id', $productId)
            ->first();

        if ($daTonTai !== null) {
            if ($variantId !== null && (int) $daTonTai->variant_id !== $variantId) {
                return $this->doiBienThe($soSanh, (int) $daTonTai->id, $variantId);
            }

            throw new RuntimeException('Sản phẩm này đã có trong danh sách so sánh của bạn.', 409);
        }

        $hienTai = ProductComparisonItem::query()
            ->where('comparison_id', $soSanh->id)
            ->count();

        if ($hienTai >= 3 && $soSanh->getConnection()->getDriverName() !== 'sqlsrv') {
            throw new RuntimeException('Chỉ được phép so sánh tối đa 3 sản phẩm cùng lúc.', 422);
        }

        if ($variantId !== null && $soSanh->getConnection()->getDriverName() !== 'sqlsrv') {
            $thuocSanPham = ProductVariant::query()
                ->where('id', $variantId)
                ->where('product_id', $productId)
                ->exists();
            if (! $thuocSanPham) {
                throw new RuntimeException('Biến thể được chọn không thuộc sản phẩm đang so sánh.', 422);
            }
        }

        // Nếu đã đủ 3 trên SQL Server, đặt sort_order = 3 để DB Trigger trg_product_comparison_items_validate bắt lỗi 50001
        $sortOrder = min(3, $hienTai + 1);

        try {
            return ProductComparisonItem::query()->create([
                'comparison_id' => $soSanh->id,
                'product_id' => $productId,
                'variant_id' => $variantId,
                'sort_order' => $sortOrder,
                'added_at' => now(),
            ]);
        } catch (QueryException $e) {
            throw $this->chuyenDoiLoiTriggerSql($e);
        }
    }

    /**
     * Đổi biến thể (màu / RAM / ROM) của 1 máy ngay trên bảng so sánh.
     */
    public function doiBienThe(ProductComparison $soSanh, int $itemId, int $variantId): ProductComparisonItem
    {
        $item = ProductComparisonItem::query()
            ->where('comparison_id', $soSanh->id)
            ->where('id', $itemId)
            ->firstOrFail();

        if ($soSanh->getConnection()->getDriverName() !== 'sqlsrv') {
            $thuocSanPham = ProductVariant::query()
                ->where('id', $variantId)
                ->where('product_id', $item->product_id)
                ->exists();
            if (! $thuocSanPham) {
                throw new RuntimeException('Biến thể được chọn không thuộc sản phẩm đang so sánh.', 422);
            }
        }

        try {
            $item->update(['variant_id' => $variantId]);

            return $item->refresh();
        } catch (QueryException $e) {
            throw $this->chuyenDoiLoiTriggerSql($e);
        }
    }

    /**
     * Xóa 1 sản phẩm khỏi danh sách so sánh và sắp xếp lại sort_order (1..3).
     */
    public function xoaSanPham(ProductComparison $soSanh, int $itemId): void
    {
        DB::transaction(static function () use ($soSanh, $itemId): void {
            ProductComparisonItem::query()
                ->where('comparison_id', $soSanh->id)
                ->where(static function ($q) use ($itemId): void {
                    $q->where('id', $itemId)->orWhere('product_id', $itemId);
                })
                ->delete();

            $conLai = ProductComparisonItem::query()
                ->where('comparison_id', $soSanh->id)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            foreach ($conLai as $idx => $item) {
                $item->update(['sort_order' => $idx + 1]);
            }
        });
    }

    /**
     * Xây dựng ma trận so sánh trực tiếp từ View SQL Server v_product_comparison_matrix.
     *
     * @return array<string, mixed>
     */
    public function layMaTranSoSanh(ProductComparison $soSanh): array
    {
        $items = ProductComparisonItem::query()
            ->where('comparison_id', $soSanh->id)
            ->orderBy('sort_order')
            ->get()
            ->keyBy('product_id');

        if ($items->isEmpty()) {
            return [
                'comparison_id' => $soSanh->id,
                'so_luong' => 0,
                'san_pham' => [],
                'nhom_thong_so' => [],
                'tom_tat_noi_bat' => null,
            ];
        }

        $rows = DB::table('v_product_comparison_matrix')
            ->where('comparison_id', $soSanh->id)
            ->orderBy('sort_order')
            ->orderBy('attribute_id')
            ->get();

        $productIds = $items->keys()->all();

        // Nạp danh sách biến thể, ảnh chính & thứ tự thuộc tính theo lô (0 N+1 query)
        $variantsByProduct = ProductVariant::query()
            ->select(['id', 'product_id', 'sku', 'variant_name', 'color', 'ram', 'ram_gb', 'storage', 'storage_gb', 'original_price', 'sale_price', 'stock_quantity', 'is_default'])
            ->whereIn('product_id', $productIds)
            ->where('status', 'active')
            ->orderByDesc('is_default')
            ->orderBy('sale_price')
            ->get()
            ->groupBy('product_id');

        $imagesByProduct = ProductImage::query()
            ->select(['product_id', 'variant_id', 'image_url', 'is_primary'])
            ->whereIn('product_id', $productIds)
            ->orderByDesc('is_primary')
            ->orderBy('sort_order')
            ->get()
            ->groupBy('product_id');

        $attrSortOrders = DB::table('spec_attributes')
            ->pluck('sort_order', 'id')
            ->all();

        $sanPhamMap = [];
        $thongSoMap = [];
        $thongSoDacTrung = []; // Lưu nhanh pin, sạc, chipset theo product_id để tính tóm tắt nổi bật

        foreach ($rows as $row) {
            $pid = (int) $row->product_id;

            if (! isset($sanPhamMap[$pid])) {
                $imgs = $imagesByProduct->get($pid, collect());
                $variantImg = $imgs->firstWhere('variant_id', $row->selected_variant_id);
                $primaryImg = $variantImg ?? $imgs->first();
                $compItem = $items->get($pid);
                $prodVariants = $variantsByProduct->get($pid, collect());
                $selectedVariantModel = $prodVariants->firstWhere('id', (int) $row->selected_variant_id);

                $giaGoc = (float) $row->original_price;
                $giaBan = (float) $row->sale_price;
                $phanTramGiam = DinhDangHelper::phanTramGiam($giaGoc, $giaBan);
                $anhUrl = $primaryImg?->image_url ?? '/hinh_anh/san_pham/placeholder-phone.png';
                if (! str_starts_with($anhUrl, 'http') && ! str_starts_with($anhUrl, '/')) {
                    $anhUrl = '/'.$anhUrl;
                }

                $sanPhamMap[$pid] = [
                    'item_id' => (int) ($compItem?->id ?? 0),
                    'sort_order' => (int) $row->sort_order,
                    'product_id' => $pid,
                    'ten' => (string) $row->product_name,
                    'slug' => (string) $row->product_slug,
                    'url' => '/san-pham/'.(string) $row->product_slug,
                    'thuong_hieu' => (string) $row->brand_name,
                    'danh_muc' => (string) $row->category_name,
                    'bao_hanh_thang' => (int) $row->warranty_months,
                    'diem_danh_gia' => (float) $row->avg_rating,
                    'so_danh_gia' => (int) $row->review_count,
                    'anh_dai_dien' => $anhUrl,
                    'bien_the_dang_chon' => [
                        'id' => (int) $row->selected_variant_id,
                        'ten' => (string) $row->selected_variant_name,
                        'mau_sac' => $row->color,
                        'ram' => $row->ram,
                        'ram_gb' => $row->ram_gb !== null ? (int) $row->ram_gb : null,
                        'bo_nho' => $row->storage,
                        'storage_gb' => $row->storage_gb !== null ? (int) $row->storage_gb : null,
                        'gia_goc' => $giaGoc,
                        'gia_goc_hien_thi' => DinhDangHelper::tienVnd($giaGoc),
                        'gia_ban' => $giaBan,
                        'gia_ban_hien_thi' => DinhDangHelper::tienVnd($giaBan),
                        'phan_tram_giam' => $phanTramGiam,
                        'ton_kho' => (int) ($selectedVariantModel?->stock_quantity ?? 1),
                    ],
                    'danh_sach_bien_the' => $prodVariants->map(static fn (ProductVariant $v): array => [
                        'id' => (int) $v->id,
                        'ten' => $v->variant_name,
                        'mau_sac' => $v->color,
                        'ram' => $v->ram,
                        'ram_gb' => $v->ram_gb !== null ? (int) $v->ram_gb : null,
                        'bo_nho' => $v->storage,
                        'storage_gb' => $v->storage_gb !== null ? (int) $v->storage_gb : null,
                        'gia_goc' => (float) $v->original_price,
                        'gia_ban' => (float) $v->sale_price,
                        'gia_ban_hien_thi' => DinhDangHelper::tienVnd((float) $v->sale_price),
                        'ton_kho' => (int) $v->stock_quantity,
                    ])->values()->all(),
                ];

                $thongSoDacTrung[$pid] = [
                    'pin_text' => null,
                    'pin_num' => null,
                    'sac_text' => null,
                    'chip_text' => null,
                ];
            }

            if ($row->attribute_id !== null) {
                $attrId = (int) $row->attribute_id;
                $groupName = (string) $row->spec_group;
                $specName = (string) $row->spec_name;
                $specVal = (string) $row->spec_value;
                $numVal = $row->numeric_value !== null ? (float) $row->numeric_value : null;

                if (! isset($thongSoMap[$groupName][$attrId])) {
                    $thongSoMap[$groupName][$attrId] = [
                        'attribute_id' => $attrId,
                        'sort_order' => (int) ($attrSortOrders[$attrId] ?? $attrId),
                        'ten' => $specName,
                        'don_vi' => $row->spec_unit,
                        'kieu_du_lieu' => (string) $row->spec_data_type,
                        'gia_tri_theo_sp' => [],
                        'so_theo_sp' => [],
                    ];
                }

                $thongSoMap[$groupName][$attrId]['gia_tri_theo_sp'][$pid] = $specVal;
                $thongSoMap[$groupName][$attrId]['so_theo_sp'][$pid] = $numVal;

                // Ghi nhận thông số đặc trưng cho khối tóm tắt nổi bật
                $nameLower = mb_strtolower($specName);
                $unitLower = mb_strtolower((string) ($row->spec_unit ?? ''));
                if (str_contains($nameLower, 'pin') || $unitLower === 'mah') {
                    $thongSoDacTrung[$pid]['pin_text'] = $specVal;
                    $thongSoDacTrung[$pid]['pin_num'] = $numVal ?? $this->trichXuatSoDuong($specVal);
                } elseif (str_contains($nameLower, 'sạc') || $unitLower === 'w') {
                    $thongSoDacTrung[$pid]['sac_text'] = $specVal;
                } elseif (str_contains($nameLower, 'chip') || str_contains($nameLower, 'cpu')) {
                    $thongSoDacTrung[$pid]['chip_text'] = $specVal;
                }
            }
        }

        $sanPhamList = array_values($sanPhamMap);
        $orderedProductIds = array_column($sanPhamList, 'product_id');
        $soLanVuotTroi = array_fill_keys($orderedProductIds, 0);

        // Nhóm 1: Giá bán & Cấu hình biến thể
        $hangTongQuan = [
            $this->taoHangSoSanh(
                'Giá bán ưu đãi',
                $sanPhamList,
                static fn (array $sp): string => DinhDangHelper::tienVnd((float) $sp['bien_the_dang_chon']['gia_ban']),
                static fn (array $sp): ?float => (float) $sp['bien_the_dang_chon']['gia_ban'] > 0 ? (float) $sp['bien_the_dang_chon']['gia_ban'] : null,
                true,
                true
            ),
            $this->taoHangSoSanh(
                'RAM',
                $sanPhamList,
                static fn (array $sp): string => (string) ($sp['bien_the_dang_chon']['ram'] ?? '—'),
                static fn (array $sp): ?float => ($sp['bien_the_dang_chon']['ram_gb'] ?? 0) > 0 ? (float) $sp['bien_the_dang_chon']['ram_gb'] : null,
                false,
                true
            ),
            $this->taoHangSoSanh(
                'Bộ nhớ trong (ROM)',
                $sanPhamList,
                static fn (array $sp): string => (string) ($sp['bien_the_dang_chon']['bo_nho'] ?? '—'),
                static fn (array $sp): ?float => ($sp['bien_the_dang_chon']['storage_gb'] ?? 0) > 0 ? (float) $sp['bien_the_dang_chon']['storage_gb'] : null,
                false,
                true
            ),
            $this->taoHangSoSanh(
                'Bảo hành chính hãng',
                $sanPhamList,
                static fn (array $sp): string => $sp['bao_hanh_thang'].' tháng',
                static fn (array $sp): ?float => $sp['bao_hanh_thang'] > 0 ? (float) $sp['bao_hanh_thang'] : null,
                false,
                true
            ),
            $this->taoHangSoSanh(
                'Đánh giá khách hàng',
                $sanPhamList,
                static fn (array $sp): string => ($sp['so_danh_gia'] > 0 && $sp['diem_danh_gia'] > 0)
                    ? number_format($sp['diem_danh_gia'], 1).' / 5 ('.$sp['so_danh_gia'].' đánh giá)'
                    : 'Chưa có đánh giá',
                static fn (array $sp): ?float => ($sp['so_danh_gia'] > 0 && $sp['diem_danh_gia'] > 0) ? (float) $sp['diem_danh_gia'] : null,
                false,
                true
            ),
        ];

        foreach ($hangTongQuan as $hang) {
            foreach ($hang['noi_bat_index'] as $winIdx) {
                $winPid = $orderedProductIds[$winIdx] ?? null;
                if ($winPid !== null) {
                    $soLanVuotTroi[$winPid]++;
                }
            }
        }

        $nhomThongSo = [
            [
                'nhom' => 'Giá bán & Cấu hình biến thể',
                'hang' => $hangTongQuan,
            ],
        ];

        // Sắp xếp các nhóm thông số từ View theo trình tự hợp lý (Màn hình -> Hiệu năng -> Camera -> Pin & Sạc)
        uksort($thongSoMap, static function (string $a, string $b): int {
            $oa = self::THU_TU_NHOM[$a] ?? 50;
            $ob = self::THU_TU_NHOM[$b] ?? 50;

            return $oa !== $ob ? $oa <=> $ob : strcmp($a, $b);
        });

        foreach ($thongSoMap as $groupName => $attrs) {
            usort($attrs, static fn (array $a, array $b): int => $a['sort_order'] <=> $b['sort_order'] ?: $a['attribute_id'] <=> $b['attribute_id']);

            $rowsGroup = [];
            foreach ($attrs as $attr) {
                $values = [];
                $nums = [];
                $cheDoSoSanh = $this->xacDinhCheDoSoSanhSo($attr['ten'], $attr['don_vi'], $attr['kieu_du_lieu']);

                foreach ($orderedProductIds as $pid) {
                    $valStr = $attr['gia_tri_theo_sp'][$pid] ?? '—';
                    $values[$pid] = $valStr;

                    $numVal = $attr['so_theo_sp'][$pid] ?? null;
                    if ($numVal === null && $cheDoSoSanh !== null && $valStr !== '—') {
                        $numVal = $this->trichXuatSoDuong($valStr);
                    }
                    $nums[$pid] = ($numVal !== null && $numVal > 0) ? $numVal : null;
                }

                $normalizedVals = array_map(static fn (string $v): string => mb_strtolower(trim($v)), array_values($values));
                $uniqueVals = array_unique($normalizedVals);

                $bestPids = null;
                if ($cheDoSoSanh !== null) {
                    $validNums = array_filter($nums, static fn (?float $n): bool => $n !== null);
                    if (count($validNums) >= 2) {
                        $minVal = min($validNums);
                        $maxVal = max($validNums);
                        if (($maxVal - $minVal) > 0.0001) {
                            $target = $cheDoSoSanh === 'min' ? $minVal : $maxVal;
                            $bestPids = array_keys(array_filter(
                                $validNums,
                                static fn (float $n): bool => abs($n - $target) < 0.0001
                            ));
                        }
                    }
                }

                $noiBatIdx = $this->chuyenPidSangChiSo($orderedProductIds, $bestPids);
                foreach ($noiBatIdx as $winIdx) {
                    $winPid = $orderedProductIds[$winIdx] ?? null;
                    if ($winPid !== null) {
                        $soLanVuotTroi[$winPid]++;
                    }
                }

                $rowsGroup[] = [
                    'ten' => $attr['ten'],
                    'co_khac_biet' => count($uniqueVals) > 1,
                    'la_so_lieu' => $cheDoSoSanh !== null || $attr['kieu_du_lieu'] === 'number',
                    'gia_tri' => array_values($values),
                    'noi_bat_index' => $noiBatIdx,
                ];
            }

            $nhomThongSo[] = [
                'nhom' => $groupName,
                'hang' => $rowsGroup,
            ];
        }

        $tomTatNoiBat = $this->taoTomTatNoiBat($sanPhamList, $thongSoDacTrung, $soLanVuotTroi);

        return [
            'comparison_id' => $soSanh->id,
            'so_luong' => count($sanPhamList),
            'san_pham' => $sanPhamList,
            'nhom_thong_so' => $nhomThongSo,
            'tom_tat_noi_bat' => $tomTatNoiBat,
        ];
    }

    /**
     * Tính 3 danh hiệu nổi bật: Giá tốt nhất, Pin lớn nhất, Hiệu năng / RAM cao nhất.
     *
     * @param  array<int, array<string, mixed>>  $sanPhamList
     * @param  array<int, array<string, mixed>>  $thongSoDacTrung
     * @param  array<int, int>  $soLanVuotTroi
     * @return array<string, mixed>|null
     */
    private function taoTomTatNoiBat(array $sanPhamList, array $thongSoDacTrung, array $soLanVuotTroi): ?array
    {
        if ($sanPhamList === []) {
            return null;
        }

        // 1. Giá tốt nhất (thấp nhất)
        $giaTotNhat = null;
        $spGiaHopLe = array_values(array_filter(
            $sanPhamList,
            static fn (array $sp): bool => (float) ($sp['bien_the_dang_chon']['gia_ban'] ?? 0) > 0
        ));
        if ($spGiaHopLe !== []) {
            usort($spGiaHopLe, static fn (array $a, array $b): int => (float) $a['bien_the_dang_chon']['gia_ban'] <=> (float) $b['bien_the_dang_chon']['gia_ban']);
            $bestPriceSp = $spGiaHopLe[0];
            $maxPriceSp = $spGiaHopLe[count($spGiaHopLe) - 1];
            $minPrice = (float) $bestPriceSp['bien_the_dang_chon']['gia_ban'];
            $chenhLech = (float) $maxPriceSp['bien_the_dang_chon']['gia_ban'] - $minPrice;

            $giaTotNhat = [
                'product_id' => (int) $bestPriceSp['product_id'],
                'ten' => (string) $bestPriceSp['ten'],
                'slug' => (string) $bestPriceSp['slug'],
                'gia' => $minPrice,
                'gia_hien_thi' => DinhDangHelper::tienVnd($minPrice),
                'mo_ta_phu' => $chenhLech > 0 && count($sanPhamList) >= 2
                    ? 'Tiết kiệm đến '.DinhDangHelper::tienVnd($chenhLech)
                    : (string) ($bestPriceSp['bien_the_dang_chon']['ten'] ?: 'Mức giá tối ưu'),
            ];
        }

        // 2. Pin lớn nhất
        $pinLonNhat = null;
        $spCoPin = [];
        foreach ($sanPhamList as $sp) {
            $pid = (int) $sp['product_id'];
            $pinNum = $thongSoDacTrung[$pid]['pin_num'] ?? null;
            if ($pinNum !== null && $pinNum > 0) {
                $spCoPin[] = [
                    'sp' => $sp,
                    'pin_num' => (float) $pinNum,
                    'pin_text' => (string) ($thongSoDacTrung[$pid]['pin_text'] ?? ((int) $pinNum.' mAh')),
                    'sac_text' => $thongSoDacTrung[$pid]['sac_text'] ?? null,
                ];
            }
        }
        if ($spCoPin !== []) {
            usort($spCoPin, static fn (array $a, array $b): int => $b['pin_num'] <=> $a['pin_num']);
            $topPin = $spCoPin[0];
            $pinLonNhat = [
                'product_id' => (int) $topPin['sp']['product_id'],
                'ten' => (string) $topPin['sp']['ten'],
                'slug' => (string) $topPin['sp']['slug'],
                'dung_luong_pin' => $topPin['pin_text'],
                'gia_tri_so' => $topPin['pin_num'],
                'mo_ta_phu' => $topPin['sac_text']
                    ? 'Sạc nhanh '.$topPin['sac_text']
                    : 'Dung lượng pin dẫn đầu',
            ];
        }

        // 3. Hiệu năng / RAM cao nhất (xếp hạng theo Chipset flagship + RAM GB + số tiêu chí vượt trội)
        $hieuNangCaoNhat = null;
        $xepHangHieuNang = [];
        foreach ($sanPhamList as $sp) {
            $pid = (int) $sp['product_id'];
            $ramGb = (int) ($sp['bien_the_dang_chon']['ram_gb'] ?? 0);
            $storageGb = (int) ($sp['bien_the_dang_chon']['storage_gb'] ?? 0);
            $chipText = (string) ($thongSoDacTrung[$pid]['chip_text'] ?? '');
            $chipScore = $this->chamDiemChipset($chipText);
            $wins = (int) ($soLanVuotTroi[$pid] ?? 0);
            $tongDiem = ($chipScore * 10) + ($ramGb * 25) + (int) round($storageGb / 64) + ($wins * 15);

            $xepHangHieuNang[] = [
                'sp' => $sp,
                'ram' => (string) ($sp['bien_the_dang_chon']['ram'] ?? ''),
                'chipset' => $chipText,
                'diem' => $tongDiem,
                'wins' => $wins,
            ];
        }
        if ($xepHangHieuNang !== []) {
            usort($xepHangHieuNang, static fn (array $a, array $b): int => $b['diem'] <=> $a['diem'] ?: $b['wins'] <=> $a['wins']);
            $topPerf = $xepHangHieuNang[0];
            $moTaCauHinh = implode(' · ', array_filter([
                $topPerf['ram'] !== '' ? 'RAM '.$topPerf['ram'] : null,
                $topPerf['chipset'] !== '' ? $topPerf['chipset'] : null,
            ]));

            $hieuNangCaoNhat = [
                'product_id' => (int) $topPerf['sp']['product_id'],
                'ten' => (string) $topPerf['sp']['ten'],
                'slug' => (string) $topPerf['sp']['slug'],
                'ram' => $topPerf['ram'] !== '' ? $topPerf['ram'] : '—',
                'chipset' => $topPerf['chipset'] !== '' ? $topPerf['chipset'] : '—',
                'thong_so_noi_bat' => $moTaCauHinh !== '' ? $moTaCauHinh : 'Cấu hình mạnh nhất',
                'diem_hieu_nang' => $topPerf['diem'],
                'so_tieu_chi_vuot_troi' => $topPerf['wins'],
            ];
        }

        return [
            'gia_tot_nhat' => $giaTotNhat,
            'pin_lon_nhat' => $pinLonNhat,
            'hieu_nang_cao_nhat' => $hieuNangCaoNhat,
        ];
    }

    /**
     * Xác định quy tắc so sánh số cho một thuộc tính kỹ thuật từ View.
     * Trả về 'max' (cao hơn thắng), 'min' (thấp hơn thắng), hoặc null (không chấm thắng).
     */
    private function xacDinhCheDoSoSanhSo(string $ten, ?string $donVi, string $kieuDuLieu): ?string
    {
        $nameLower = mb_strtolower($ten);
        $unitLower = mb_strtolower((string) ($donVi ?? ''));

        // Kích thước màn hình là sở thích cá nhân (nhỏ gọn vs màn lớn), không gắn huy hiệu Vượt trội
        if (str_contains($nameLower, 'kích thước') || $unitLower === 'inch') {
            return null;
        }

        if (str_contains($nameLower, 'trọng lượng') || str_contains($nameLower, 'cân nặng') || str_contains($nameLower, 'độ mỏng')) {
            return 'min';
        }

        $nhomCaoHonThang = ['pin', 'tần số quét', 'sạc', 'camera', 'độ sáng', 'antutu', 'zoom'];
        foreach ($nhomCaoHonThang as $tuKhoa) {
            if (str_contains($nameLower, $tuKhoa)) {
                return 'max';
            }
        }

        if (in_array($unitLower, ['mah', 'hz', 'w', 'mp', 'nits', 'gb'], true)) {
            return 'max';
        }

        return $kieuDuLieu === 'number' ? 'max' : null;
    }

    /**
     * Trích xuất giá trị số dương đầu tiên từ chuỗi thông số khi numeric_value trống.
     */
    private function trichXuatSoDuong(string $chuoi): ?float
    {
        if (preg_match('/(\d+(?:[.,]\d+)?)/', $chuoi, $m) === 1) {
            $so = (float) str_replace(',', '.', $m[1]);

            return $so > 0 ? $so : null;
        }

        return null;
    }

    /**
     * Chấm điểm phân khúc chipset để xếp hạng danh hiệu Hiệu năng cao nhất chính xác hơn.
     */
    private function chamDiemChipset(string $chipset): int
    {
        $c = mb_strtolower($chipset);
        if ($c === '') {
            return 0;
        }
        if (str_contains($c, '8 elite') || str_contains($c, 'a18 pro') || str_contains($c, 'a19')) {
            return 100;
        }
        if (str_contains($c, 'dimensity 9400') || str_contains($c, 'a18')) {
            return 95;
        }
        if (str_contains($c, '8 gen 3') || str_contains($c, 'a17 pro') || str_contains($c, 'dimensity 9300')) {
            return 88;
        }
        if (str_contains($c, '8s gen 3') || str_contains($c, 'a16') || str_contains($c, '8 gen 2')) {
            return 78;
        }
        if (str_contains($c, 'dimensity 8') || str_contains($c, 'snapdragon 7')) {
            return 68;
        }
        if (str_contains($c, 'dimensity 7') || str_contains($c, 'exynos 1480')) {
            return 58;
        }

        return 50;
    }

    /**
     * @param  array<int, array<string, mixed>>  $sanPhamList
     * @return array<string, mixed>
     */
    private function taoHangSoSanh(
        string $ten,
        array $sanPhamList,
        callable $layChuoi,
        callable $laySo,
        bool $thapHonTotHon,
        bool $laSoLieu = false
    ): array {
        $giaTri = [];
        $soList = [];

        foreach ($sanPhamList as $idx => $sp) {
            $giaTri[$idx] = (string) $layChuoi($sp);
            $so = $laySo($sp);
            $soList[$idx] = $so !== null ? (float) $so : null;
        }

        $uniqueVals = array_unique(array_map(static fn (string $v): string => mb_strtolower(trim($v)), $giaTri));
        $validNums = array_filter($soList, static fn (?float $n): bool => $n !== null);
        $noiBatIdx = [];

        if (count($validNums) >= 2) {
            $minVal = min($validNums);
            $maxVal = max($validNums);
            if (($maxVal - $minVal) > 0.0001) {
                $target = $thapHonTotHon ? $minVal : $maxVal;
                $noiBatIdx = array_keys(array_filter(
                    $validNums,
                    static fn (float $n): bool => abs($n - $target) < 0.0001
                ));
            }
        }

        return [
            'ten' => $ten,
            'co_khac_biet' => count($uniqueVals) > 1,
            'la_so_lieu' => $laSoLieu,
            'gia_tri' => array_values($giaTri),
            'noi_bat_index' => array_values($noiBatIdx),
        ];
    }

    /**
     * @param  array<int, int>  $orderedProductIds
     * @param  array<int, int>|null  $bestPids
     * @return array<int, int>
     */
    private function chuyenPidSangChiSo(array $orderedProductIds, ?array $bestPids): array
    {
        if ($bestPids === null || $bestPids === []) {
            return [];
        }

        $indices = [];
        foreach ($orderedProductIds as $idx => $pid) {
            if (in_array($pid, $bestPids, true)) {
                $indices[] = $idx;
            }
        }

        return $indices;
    }

    /**
     * Bắt mã lỗi SQL Server Trigger 50001 / 50002 và trả thông báo Tiếng Việt thân thiện.
     */
    private function chuyenDoiLoiTriggerSql(QueryException $e): RuntimeException
    {
        $msg = $e->getMessage();
        $sqlCode = (int) ($e->errorInfo[1] ?? 0);

        if ($sqlCode === 50001 || str_contains($msg, '50001') || str_contains($msg, 'tối đa 3 sản phẩm')) {
            return new RuntimeException('Chỉ được phép so sánh tối đa 3 sản phẩm cùng lúc. Vui lòng xóa bớt 1 sản phẩm trước khi thêm mới.', 422);
        }

        if ($sqlCode === 50002 || str_contains($msg, '50002') || str_contains($msg, 'không thuộc sản phẩm')) {
            return new RuntimeException('Biến thể được chọn không thuộc sản phẩm đang so sánh.', 422);
        }

        return new RuntimeException('Không thể cập nhật danh sách so sánh: '.$msg, 400);
    }
}
