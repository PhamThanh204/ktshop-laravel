<?php

declare(strict_types=1);

namespace App\Helpers;

final class DinhDangHelper
{
    /**
     * Định dạng số tiền sang chuẩn VNĐ (VD: 29.990.000₫).
     */
    public static function tienVnd(float|int|string|null $soTien): string
    {
        $giaTri = (float) ($soTien ?? 0);

        return number_format($giaTri, 0, ',', '.').'₫';
    }

    /**
     * Tính phần trăm giảm giá làm tròn nguyên dương.
     */
    public static function phanTramGiam(float|int|string $giaGoc, float|int|string $giaBan): int
    {
        $goc = (float) $giaGoc;
        $ban = (float) $giaBan;
        if ($goc <= 0 || $ban >= $goc) {
            return 0;
        }

        return (int) round((($goc - $ban) / $goc) * 100);
    }

    /**
     * Ánh xạ trạng thái đơn hàng -> Nhãn Tiếng Việt và lớp CSS huy hiệu.
     *
     * @return array{nhan: string, lop: string}
     */
    public static function trangThaiDonHang(string $trangThai): array
    {
        return match ($trangThai) {
            'pending' => ['nhan' => 'Chờ xác nhận', 'lop' => 'huy-hieu-vang'],
            'confirmed' => ['nhan' => 'Đã xác nhận', 'lop' => 'huy-hieu-xanh-duong'],
            'packing' => ['nhan' => 'Đang đóng gói', 'lop' => 'huy-hieu-tim'],
            'shipping' => ['nhan' => 'Đang giao hàng', 'lop' => 'huy-hieu-cam'],
            'delivered' => ['nhan' => 'Đã giao thành công', 'lop' => 'huy-hieu-xanh-la'],
            'cancelled' => ['nhan' => 'Đã hủy', 'lop' => 'huy-hieu-do'],
            'returned' => ['nhan' => 'Hoàn trả', 'lop' => 'huy-hieu-xam'],
            default => ['nhan' => $trangThai, 'lop' => 'huy-hieu-xam'],
        };
    }

    /**
     * Ánh xạ trạng thái thanh toán -> Nhãn Tiếng Việt và lớp CSS.
     *
     * @return array{nhan: string, lop: string}
     */
    public static function trangThaiThanhToan(string $trangThai): array
    {
        return match ($trangThai) {
            'unpaid' => ['nhan' => 'Chưa thanh toán', 'lop' => 'huy-hieu-xam'],
            'pending' => ['nhan' => 'Chờ thanh toán', 'lop' => 'huy-hieu-vang'],
            'paid', 'success' => ['nhan' => 'Đã thanh toán', 'lop' => 'huy-hieu-xanh-la'],
            'failed' => ['nhan' => 'Thanh toán thất bại', 'lop' => 'huy-hieu-do'],
            'cancelled' => ['nhan' => 'Đã hủy thanh toán', 'lop' => 'huy-hieu-do'],
            'refunded' => ['nhan' => 'Đã hoàn tiền', 'lop' => 'huy-hieu-tim'],
            default => ['nhan' => $trangThai, 'lop' => 'huy-hieu-xam'],
        };
    }

    /**
     * Ánh xạ phương thức thanh toán -> Nhãn Tiếng Việt.
     */
    public static function phuongThucThanhToan(string $phuongThuc): string
    {
        return match ($phuongThuc) {
            'cod' => 'Thanh toán khi nhận hàng (COD)',
            'payos' => 'Chuyển khoản QR payOS (Tự động xác nhận)',
            'bank_transfer' => 'Chuyển khoản ngân hàng',
            'vnpay' => 'Ví VNPAY',
            'momo' => 'Ví MoMo',
            'zalopay' => 'Ví ZaloPay',
            'credit_card' => 'Thẻ tín dụng / Ghi nợ',
            default => strtoupper($phuongThuc),
        };
    }

    /**
     * Ánh xạ trạng thái IMEI -> Nhãn Tiếng Việt và lớp CSS.
     *
     * @return array{nhan: string, lop: string}
     */
    public static function trangThaiImei(string $trangThai): array
    {
        return match ($trangThai) {
            'in_stock' => ['nhan' => 'Sẵn sàng trong kho', 'lop' => 'huy-hieu-xanh-la'],
            'reserved' => ['nhan' => 'Đã giữ hàng', 'lop' => 'huy-hieu-vang'],
            'sold' => ['nhan' => 'Đã bán / Kích hoạt BH', 'lop' => 'huy-hieu-xanh-duong'],
            'warranty' => ['nhan' => 'Đang bảo hành', 'lop' => 'huy-hieu-tim'],
            'defective' => ['nhan' => 'Máy lỗi / Hư hỏng', 'lop' => 'huy-hieu-do'],
            'returned_to_supplier' => ['nhan' => 'Đã trả nhà cung cấp', 'lop' => 'huy-hieu-xam'],
            default => ['nhan' => $trangThai, 'lop' => 'huy-hieu-xam'],
        };
    }

    /**
     * Ánh xạ trạng thái phiếu nhập / xuất -> Nhãn Tiếng Việt và lớp CSS.
     *
     * @return array{nhan: string, lop: string}
     */
    public static function trangThaiPhieuKho(string $trangThai): array
    {
        return match ($trangThai) {
            'draft' => ['nhan' => 'Bản nháp', 'lop' => 'huy-hieu-vang'],
            'completed' => ['nhan' => 'Đã hoàn tất', 'lop' => 'huy-hieu-xanh-la'],
            'cancelled' => ['nhan' => 'Đã hủy', 'lop' => 'huy-hieu-do'],
            default => ['nhan' => $trangThai, 'lop' => 'huy-hieu-xam'],
        };
    }

    /**
     * Ánh xạ loại xuất kho -> Nhãn Tiếng Việt.
     */
    public static function loaiXuatKho(string $loai): string
    {
        return match ($loai) {
            'sale' => 'Xuất bán theo đơn hàng',
            'warranty' => 'Xuất đổi bảo hành',
            'return_supplier' => 'Xuất trả nhà cung cấp',
            'transfer' => 'Điều chuyển nội bộ',
            'damaged' => 'Xuất hủy / Hư hỏng',
            default => $loai,
        };
    }

    /**
     * Ánh xạ trạng thái sản phẩm / biến thể -> Nhãn Tiếng Việt và lớp CSS.
     *
     * @return array{nhan: string, lop: string}
     */
    public static function trangThaiSanPham(string $trangThai): array
    {
        return match ($trangThai) {
            'active' => ['nhan' => 'Đang kinh doanh', 'lop' => 'huy-hieu-xanh-la'],
            'draft' => ['nhan' => 'Bản nháp', 'lop' => 'huy-hieu-vang'],
            'inactive' => ['nhan' => 'Tạm ẩn', 'lop' => 'huy-hieu-xam'],
            'out_of_stock' => ['nhan' => 'Tạm hết hàng', 'lop' => 'huy-hieu-cam'],
            'discontinued' => ['nhan' => 'Ngừng kinh doanh', 'lop' => 'huy-hieu-do'],
            default => ['nhan' => $trangThai, 'lop' => 'huy-hieu-xam'],
        };
    }

    /**
     * Ánh xạ trạng thái tài khoản -> Nhãn Tiếng Việt và lớp CSS.
     *
     * @return array{nhan: string, lop: string}
     */
    public static function trangThaiTaiKhoan(string $trangThai): array
    {
        return match ($trangThai) {
            'active' => ['nhan' => 'Đang hoạt động', 'lop' => 'huy-hieu-xanh-la'],
            'inactive' => ['nhan' => 'Chưa kích hoạt', 'lop' => 'huy-hieu-vang'],
            'locked' => ['nhan' => 'Đã khóa', 'lop' => 'huy-hieu-do'],
            default => ['nhan' => $trangThai, 'lop' => 'huy-hieu-xam'],
        };
    }

    /**
     * Ánh xạ vai trò tài khoản -> Nhãn Tiếng Việt.
     */
    public static function vaiTro(string $vaiTro): string
    {
        return match ($vaiTro) {
            'admin' => 'Quản trị viên',
            'customer' => 'Khách hàng',
            default => $vaiTro,
        };
    }

    /**
     * Ánh xạ trạng thái đánh giá -> Nhãn Tiếng Việt và lớp CSS.
     *
     * @return array{nhan: string, lop: string}
     */
    public static function trangThaiDanhGia(string $trangThai): array
    {
        return match ($trangThai) {
            'approved' => ['nhan' => 'Đang hiển thị', 'lop' => 'huy-hieu-xanh-la'],
            'pending' => ['nhan' => 'Chờ duyệt', 'lop' => 'huy-hieu-vang'],
            'hidden' => ['nhan' => 'Đã ẩn', 'lop' => 'huy-hieu-xam'],
            default => ['nhan' => $trangThai, 'lop' => 'huy-hieu-xam'],
        };
    }

    /**
     * Ánh xạ giới tính -> Nhãn Tiếng Việt.
     */
    public static function gioiTinh(?string $gioiTinh): string
    {
        return match ($gioiTinh) {
            'male' => 'Nam',
            'female' => 'Nữ',
            'other' => 'Khác',
            default => 'Chưa cập nhật',
        };
    }
}
