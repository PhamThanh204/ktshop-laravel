<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\BaoHanhDanhGiaApiController;
use App\Http\Controllers\Api\V1\GioHangApiController;
use App\Http\Controllers\Api\V1\KhuyenMaiDonHangApiController;
use App\Http\Controllers\Api\V1\QuanTriApiController;
use App\Http\Controllers\Api\V1\SanPhamApiController;
use App\Http\Controllers\Api\V1\SoSanhApiController;
use App\Http\Controllers\Api\V1\ThanhToanApiController;
use App\Http\Controllers\Api\V1\XacThucTaiKhoanApiController;
use App\Http\Controllers\Api\V1\YeuThichApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // 1. Tìm kiếm, Lọc sản phẩm, Biến thể & Gợi ý
    Route::get('/san-pham/tim-kiem', [SanPhamApiController::class, 'timKiem']);
    Route::get('/san-pham/loc', [SanPhamApiController::class, 'loc']);
    Route::get('/san-pham/xem-nhieu', [YeuThichApiController::class, 'xemNhieu']);
    Route::get('/san-pham/{id}/bien-the', [SanPhamApiController::class, 'bienThe'])->whereNumber('id');

    // 2. So sánh 2-3 điện thoại, Yêu thích & Lịch sử đã xem
    Route::get('/so-sanh', [SoSanhApiController::class, 'danhSach']);
    Route::post('/so-sanh/them', [SoSanhApiController::class, 'them']);
    Route::patch('/so-sanh/{id}/bien-the', [SoSanhApiController::class, 'doiBienThe'])->whereNumber('id');
    Route::delete('/so-sanh/{id}', [SoSanhApiController::class, 'xoa'])->whereNumber('id');

    Route::get('/yeu-thich', [YeuThichApiController::class, 'danhSach']);
    Route::post('/yeu-thich/toggle', [YeuThichApiController::class, 'toggle']);
    Route::post('/yeu-thich/chuyen-doi', [YeuThichApiController::class, 'toggle']);
    Route::post('/yeu-thich/dong-bo', [YeuThichApiController::class, 'dongBoLocal']);

    Route::get('/da-xem', [YeuThichApiController::class, 'daXem']);
    Route::delete('/da-xem', [YeuThichApiController::class, 'xoaDaXem']);
    Route::get('/de-xuat', [YeuThichApiController::class, 'deXuat']);

    // 3. Giỏ hàng
    Route::get('/gio-hang', [GioHangApiController::class, 'danhSach']);
    Route::post('/gio-hang/them', [GioHangApiController::class, 'them']);
    Route::patch('/gio-hang/{itemId}', [GioHangApiController::class, 'capNhat'])->whereNumber('itemId');
    Route::delete('/gio-hang/{itemId}', [GioHangApiController::class, 'xoa'])->whereNumber('itemId');

    // 4. Khuyến mãi & Đặt hàng
    Route::post('/khuyen-mai/kiem-tra', [KhuyenMaiDonHangApiController::class, 'kiemTraMaGiamGia']);
    Route::middleware('auth')->group(function (): void {
        Route::post('/don-hang/gui-otp-xac-nhan', [KhuyenMaiDonHangApiController::class, 'guiOtpXacNhan']);
        Route::post('/don-hang/dat-hang', [KhuyenMaiDonHangApiController::class, 'datHang']);
        Route::post('/don-hang/{id}/huy', [KhuyenMaiDonHangApiController::class, 'huyDon'])->whereNumber('id');
    });

    // 5. Thanh toán payOS & Webhook
    Route::get('/thanh-toan/trang-thai/{maDon}', [ThanhToanApiController::class, 'trangThai']);
    Route::post('/webhook/payos', [ThanhToanApiController::class, 'webhookPayOS']);
    Route::post('/thanh-toan/gia-lap-payos', [ThanhToanApiController::class, 'giaLapPayOS']);

    // 6. Tài khoản OTP & Sổ địa chỉ
    Route::post('/xac-thuc/gui-otp', [XacThucTaiKhoanApiController::class, 'guiOtp']);
    Route::post('/xac-thuc/xac-nhan-otp', [XacThucTaiKhoanApiController::class, 'xacNhanOtp']);
    Route::middleware('auth')->prefix('tai-khoan')->group(function (): void {
        Route::get('/dia-chi', [XacThucTaiKhoanApiController::class, 'danhSachDiaChi']);
        Route::post('/dia-chi', [XacThucTaiKhoanApiController::class, 'themDiaChi']);
        Route::put('/dia-chi/{id}', [XacThucTaiKhoanApiController::class, 'capNhatDiaChi'])->whereNumber('id');
        Route::delete('/dia-chi/{id}', [XacThucTaiKhoanApiController::class, 'xoaDiaChi'])->whereNumber('id');
        Route::post('/doi-email/gui-otp', [XacThucTaiKhoanApiController::class, 'guiOtpDoiEmail']);
        Route::post('/doi-email/xac-nhan', [XacThucTaiKhoanApiController::class, 'xacNhanDoiEmail']);
    });

    // 7. Tra cứu bảo hành điện tử & Đánh giá sản phẩm
    Route::get('/bao-hanh/tra-cuu', [BaoHanhDanhGiaApiController::class, 'traCuuBaoHanh']);
    Route::get('/san-pham/{id}/danh-gia', [BaoHanhDanhGiaApiController::class, 'danhSachDanhGia'])->whereNumber('id');
    Route::post('/danh-gia', [BaoHanhDanhGiaApiController::class, 'taoDanhGia'])->middleware('auth');

    // 8. Quản trị & Kho IMEI (bắt buộc quyền Admin)
    Route::middleware(['auth', 'quan_tri'])->prefix('quan-tri')->group(function (): void {
        Route::get('/thong-ke', [QuanTriApiController::class, 'thongKe']);
        Route::post('/imei/kiem-tra-trung', [QuanTriApiController::class, 'kiemTraImeiTrung']);
        Route::get('/imei/kha-dung', [QuanTriApiController::class, 'imeiKhaDung']);
        Route::get('/don-hang/{id}/chi-tiet-xuat', [QuanTriApiController::class, 'chiTietDonCanXuat'])->whereNumber('id');
        Route::post('/nhap-kho', [QuanTriApiController::class, 'nhapKho']);
        Route::post('/xuat-kho', [QuanTriApiController::class, 'xuatKho']);
        Route::patch('/don-hang/{id}/trang-thai', [QuanTriApiController::class, 'capNhatTrangThaiDon'])->whereNumber('id');
        Route::patch('/danh-gia/{id}/phan-hoi', [QuanTriApiController::class, 'phanHoiDanhGia'])->whereNumber('id');
    });
});
