<?php

declare(strict_types=1);

use App\Http\Controllers\BaoHanhController;
use App\Http\Controllers\DonHangController;
use App\Http\Controllers\GioHangController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\QuanTri\BangDieuKhienController;
use App\Http\Controllers\QuanTri\DanhGiaController as QuanTriDanhGiaController;
use App\Http\Controllers\QuanTri\DanhMucController as QuanTriDanhMucController;
use App\Http\Controllers\QuanTri\DonHangController as QuanTriDonHangController;
use App\Http\Controllers\QuanTri\KhoHangController as QuanTriKhoHangController;
use App\Http\Controllers\QuanTri\KhuyenMaiController as QuanTriKhuyenMaiController;
use App\Http\Controllers\QuanTri\NguoiDungBannerController as QuanTriNguoiDungBannerController;
use App\Http\Controllers\QuanTri\NhaCungCapController as QuanTriNhaCungCapController;
use App\Http\Controllers\QuanTri\PhieuNhapController as QuanTriPhieuNhapController;
use App\Http\Controllers\QuanTri\PhieuXuatController as QuanTriPhieuXuatController;
use App\Http\Controllers\QuanTri\QuanLyImeiController as QuanTriImeiController;
use App\Http\Controllers\QuanTri\SanPhamController as QuanTriSanPhamController;
use App\Http\Controllers\QuanTri\ThuongHieuController as QuanTriThuongHieuController;
use App\Http\Controllers\SanPhamController;
use App\Http\Controllers\SoSanhController;
use App\Http\Controllers\TaiKhoanController;
use App\Http\Controllers\ThanhToanController;
use App\Http\Controllers\TrangChuController;
use App\Http\Controllers\XacThucController;
use Illuminate\Support\Facades\Route;

// ================== KHU VỰC KHÁCH HÀNG (SEO TIẾNG VIỆT) ==================
Route::get('/', [TrangChuController::class, 'index'])->name('trang_chu');
Route::get('/dien-thoai', [SanPhamController::class, 'danhSach'])->name('san_pham.danh_sach');
Route::get('/danh-muc/{slug}', [SanPhamController::class, 'theoDanhMuc'])->name('san_pham.danh_muc');
Route::get('/thuong-hieu/{slug}', [SanPhamController::class, 'theoThuongHieu'])->name('san_pham.thuong_hieu');
Route::get('/san-pham/{slug}', [SanPhamController::class, 'chiTiet'])->name('san_pham.chi_tiet');

Route::get('/so-sanh', [SoSanhController::class, 'index'])->name('so_sanh');
Route::get('/gio-hang', [GioHangController::class, 'index'])->name('gio_hang');
Route::get('/bao-hanh', [BaoHanhController::class, 'index'])->name('bao_hanh');
Route::get('/tra-cuu-bao-hanh', [BaoHanhController::class, 'index'])->name('tra_cuu_bao_hanh');

// Xác thực tài khoản, Google OAuth & OTP Gmail
Route::middleware('guest')->group(function (): void {
    Route::get('/dang-nhap', [XacThucController::class, 'formDangNhap'])->name('login');
    Route::post('/dang-nhap', [XacThucController::class, 'dangNhapMatKhau']);
    Route::get('/dang-nhap/google', [GoogleAuthController::class, 'chuyenHuongGoogle'])->name('dang_nhap.google');
    Route::get('/dang-nhap/google/callback', [GoogleAuthController::class, 'xuLyCallbackGoogle'])->name('dang_nhap.google.callback');
    Route::get('/dang-ky', [XacThucController::class, 'formDangKy'])->name('dang_ky');
    Route::get('/quen-mat-khau', [XacThucController::class, 'formQuenMatKhau'])->name('quen_mat_khau');
});
Route::post('/dang-xuat', [XacThucController::class, 'dangXuat'])->middleware('auth')->name('dang_xuat');

// Khu vực khách hàng đã đăng nhập
Route::middleware('auth')->group(function (): void {
    Route::get('/thanh-toan', [ThanhToanController::class, 'index'])->name('thanh_toan');
    Route::get('/thanh-toan/payos/{maDon}', [ThanhToanController::class, 'payos'])->name('thanh_toan.payos');
    Route::get('/thanh-toan/ket-qua', [ThanhToanController::class, 'ketQua'])->name('thanh_toan.ket_qua');
    Route::get('/thanh-toan/huy', [ThanhToanController::class, 'huy'])->name('thanh_toan.huy');
    Route::get('/don-hang', [DonHangController::class, 'danhSach'])->name('don_hang.danh_sach');
    Route::get('/don-hang/{maDon}', [DonHangController::class, 'chiTiet'])->name('don_hang.chi_tiet');

    Route::get('/tai-khoan', [TaiKhoanController::class, 'index'])->name('tai_khoan');
    Route::redirect('/yeu-thich', '/tai-khoan#yeu-thich')->name('yeu_thich');
    Route::post('/tai-khoan/cap-nhat', [TaiKhoanController::class, 'capNhatHoSo']);
    Route::post('/tai-khoan/doi-mat-khau', [TaiKhoanController::class, 'doiMatKhau']);
});

// ================== KHU VỰC QUẢN TRỊ & KHO IMEI (ADMIN) ==================
Route::middleware(['auth', 'quan_tri'])->prefix('quan-tri')->name('quan_tri.')->group(function (): void {
    Route::get('/', [BangDieuKhienController::class, 'index'])->name('bang_dieu_khien');

    // Danh mục
    Route::get('/danh-muc', [QuanTriDanhMucController::class, 'index']);
    Route::post('/danh-muc', [QuanTriDanhMucController::class, 'luu']);
    Route::post('/danh-muc/{id}', [QuanTriDanhMucController::class, 'capNhat'])->whereNumber('id');
    Route::delete('/danh-muc/{id}', [QuanTriDanhMucController::class, 'xoa'])->whereNumber('id');

    // Thương hiệu
    Route::get('/thuong-hieu', [QuanTriThuongHieuController::class, 'index']);
    Route::post('/thuong-hieu', [QuanTriThuongHieuController::class, 'luu']);
    Route::post('/thuong-hieu/{id}', [QuanTriThuongHieuController::class, 'capNhat'])->whereNumber('id');
    Route::delete('/thuong-hieu/{id}', [QuanTriThuongHieuController::class, 'xoa'])->whereNumber('id');

    // Sản phẩm & Biến thể
    Route::get('/san-pham', [QuanTriSanPhamController::class, 'index']);
    Route::get('/san-pham/tao-moi', [QuanTriSanPhamController::class, 'taoMoi']);
    Route::post('/san-pham', [QuanTriSanPhamController::class, 'luu']);
    Route::get('/san-pham/{id}/sua', [QuanTriSanPhamController::class, 'sua'])->whereNumber('id');
    Route::post('/san-pham/{id}', [QuanTriSanPhamController::class, 'capNhat'])->whereNumber('id');
    Route::post('/san-pham/{id}/bien-the', [QuanTriSanPhamController::class, 'themBienThe'])->whereNumber('id');

    // Đơn hàng
    Route::get('/don-hang', [QuanTriDonHangController::class, 'index']);
    Route::get('/don-hang/{id}', [QuanTriDonHangController::class, 'chiTiet'])->whereNumber('id');
    Route::post('/don-hang/{id}/gui-lai-email', [QuanTriDonHangController::class, 'guiLaiEmail'])->whereNumber('id')->name('don_hang.gui_lai_email');

    // Khuyến mãi
    Route::get('/khuyen-mai', [QuanTriKhuyenMaiController::class, 'index']);
    Route::post('/khuyen-mai', [QuanTriKhuyenMaiController::class, 'luu']);
    Route::post('/khuyen-mai/{id}/trang-thai', [QuanTriKhuyenMaiController::class, 'doiTrangThai'])->whereNumber('id');

    // Nhà cung cấp & Kho hàng
    Route::get('/nha-cung-cap', [QuanTriNhaCungCapController::class, 'index']);
    Route::post('/nha-cung-cap', [QuanTriNhaCungCapController::class, 'luu']);

    Route::get('/kho-hang', [QuanTriKhoHangController::class, 'index']);
    Route::post('/kho-hang', [QuanTriKhoHangController::class, 'luu']);

    // Phiếu nhập kho IMEI
    Route::get('/phieu-nhap', [QuanTriPhieuNhapController::class, 'index']);
    Route::get('/phieu-nhap/tao-moi', [QuanTriPhieuNhapController::class, 'taoMoi']);
    Route::get('/phieu-nhap/{id}', [QuanTriPhieuNhapController::class, 'chiTiet'])->whereNumber('id');

    // Phiếu xuất kho IMEI
    Route::get('/phieu-xuat', [QuanTriPhieuXuatController::class, 'index']);
    Route::get('/phieu-xuat/tao-moi', [QuanTriPhieuXuatController::class, 'taoMoi']);
    Route::get('/phieu-xuat/{id}', [QuanTriPhieuXuatController::class, 'chiTiet'])->whereNumber('id');

    // Tra cứu & Quản lý kho IMEI
    Route::get('/imei', [QuanTriImeiController::class, 'index']);
    Route::post('/imei/{id}/trang-thai', [QuanTriImeiController::class, 'capNhatTrangThai'])->whereNumber('id');

    // Đánh giá khách hàng
    Route::get('/danh-gia', [QuanTriDanhGiaController::class, 'index']);

    // Người dùng (CRUD đầy đủ), Banner & Email Log
    Route::get('/nguoi-dung', [QuanTriNguoiDungBannerController::class, 'nguoiDung']);
    Route::post('/nguoi-dung', [QuanTriNguoiDungBannerController::class, 'taoNguoiDung']);
    Route::put('/nguoi-dung/{id}', [QuanTriNguoiDungBannerController::class, 'capNhatNguoiDung'])->whereNumber('id');
    Route::post('/nguoi-dung/{id}/trang-thai', [QuanTriNguoiDungBannerController::class, 'doiTrangThaiNguoiDung'])->whereNumber('id');
    Route::delete('/nguoi-dung/{id}', [QuanTriNguoiDungBannerController::class, 'xoaNguoiDung'])->whereNumber('id');

    Route::get('/banner', [QuanTriNguoiDungBannerController::class, 'banner']);
    Route::post('/banner', [QuanTriNguoiDungBannerController::class, 'luuBanner']);
    Route::post('/banner/{id}/trang-thai', [QuanTriNguoiDungBannerController::class, 'doiTrangThaiBanner'])->whereNumber('id');
});
