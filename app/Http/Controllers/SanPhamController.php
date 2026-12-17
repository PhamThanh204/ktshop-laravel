<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\ProductReview;
use App\Repositories\SanPhamRepository;
use App\Services\YeuThichVaGoiYService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SanPhamController extends Controller
{
    public function __construct(
        private readonly SanPhamRepository $sanPhamRepo,
        private readonly YeuThichVaGoiYService $yeuThichGoiYService,
    ) {}

    public function danhSach(Request $request): View
    {
        $boLocThamSo = $request->query();
        $boLocDuLieu = $this->sanPhamRepo->layBoLocHoatDong();
        $sanPham = $this->sanPhamRepo->locSanPhamDaTieuChi($boLocThamSo, 16);

        return view('san_pham.danh_sach', [
            'tieuDeTrang' => 'Điện thoại chính hãng giá tốt',
            'moTaTrang' => 'Hơn 30 phiên bản smartphone 5G nguyên seal, bảo hành IMEI điện tử minh bạch.',
            'sanPham' => $sanPham,
            'boLoc' => $boLocDuLieu,
            'thamSo' => $boLocThamSo,
        ]);
    }

    public function theoDanhMuc(Request $request, string $slug): View
    {
        $danhMuc = Category::query()->where('slug', $slug)->where('is_active', true)->firstOrFail();
        $thamSo = array_merge($request->query(), ['danh_muc' => $danhMuc->slug]);

        return view('san_pham.danh_sach', [
            'tieuDeTrang' => $danhMuc->name,
            'moTaTrang' => $danhMuc->description ?: 'Sản phẩm chính hãng bảo hành IMEI tại KT Shop.',
            'sanPham' => $this->sanPhamRepo->locSanPhamDaTieuChi($thamSo, 16),
            'boLoc' => $this->sanPhamRepo->layBoLocHoatDong(),
            'thamSo' => $thamSo,
        ]);
    }

    public function theoThuongHieu(Request $request, string $slug): View
    {
        $thuongHieu = Brand::query()->where('slug', $slug)->where('is_active', true)->firstOrFail();
        $thamSo = array_merge($request->query(), ['thuong_hieu' => $thuongHieu->slug]);

        return view('san_pham.danh_sach', [
            'tieuDeTrang' => "Điện thoại {$thuongHieu->name} chính hãng",
            'moTaTrang' => $thuongHieu->description ?: "Các dòng máy {$thuongHieu->name} mới nhất tại KT Shop.",
            'sanPham' => $this->sanPhamRepo->locSanPhamDaTieuChi($thamSo, 16),
            'boLoc' => $this->sanPhamRepo->layBoLocHoatDong(),
            'thamSo' => $thamSo,
        ]);
    }

    public function chiTiet(Request $request, string $slug): View
    {
        $sanPham = $this->sanPhamRepo->layChiTietTheoSlug($slug);
        if ($sanPham === null) {
            abort(404, 'Không tìm thấy sản phẩm.');
        }

        // Ghi nhận lượt xem sản phẩm (chống spam F5 trong phiên) & cập nhật lịch sử đã xem
        $this->yeuThichGoiYService->ghiNhanLuotXem($sanPham, $request->user(), $request);

        $bienTheMacDinh = $sanPham->variants->firstWhere('is_default', true) ?? $sanPham->variants->first();
        $nhomThongSo = $sanPham->specifications
            ->sortBy(static fn ($s) => $s->attribute?->sort_order ?? 99)
            ->groupBy(static fn ($s) => $s->attribute?->group_name ?? 'Thông số khác');

        $danhGia = ProductReview::query()
            ->where('product_id', $sanPham->id)
            ->where('status', 'approved')
            ->with(['user:id,full_name,avatar_url', 'variant:id,variant_name'])
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $phanBoSao = ProductReview::query()
            ->where('product_id', $sanPham->id)
            ->where('status', 'approved')
            ->selectRaw('rating, COUNT(*) as so_luong')
            ->groupBy('rating')
            ->pluck('so_luong', 'rating');

        $lienQuan = $this->sanPhamRepo->laySanPhamLienQuan($sanPham, 4);
        $goiYPhanKhuc = $this->yeuThichGoiYService->layGoiYCungPhanKhuc($sanPham, 4);
        $daXemGanDay = $this->yeuThichGoiYService->laySanPhamDaXem($request->user(), $request, (int) $sanPham->id, 4);

        return view('san_pham.chi_tiet', [
            'sanPham' => $sanPham,
            'bienTheMacDinh' => $bienTheMacDinh,
            'nhomThongSo' => $nhomThongSo,
            'danhGia' => $danhGia,
            'phanBoSao' => $phanBoSao,
            'lienQuan' => $lienQuan,
            'goiYPhanKhuc' => $goiYPhanKhuc,
            'daXemGanDay' => $daXemGanDay,
        ]);
    }
}
