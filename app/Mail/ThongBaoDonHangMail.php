<?php

declare(strict_types=1);

namespace App\Mail;

use App\Helpers\DinhDangHelper;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ThongBaoDonHangMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public readonly Order $donHang;

    public readonly string $loaiThongBao;

    public readonly string $tieuDeEmail;

    public readonly ?string $ghiChuBoSung;

    public function __construct(
        Order $donHang,
        string $loaiThongBao = 'order_confirmed',
        ?string $tieuDeEmail = null,
        ?string $ghiChuBoSung = null,
    ) {
        $donHang->loadMissing([
            'user:id,full_name,email,phone',
            'coupon:id,code,name',
            'items.variant.product:id,name,warranty_months',
            'latestPayment',
            'payments',
        ]);

        $this->donHang = $donHang;
        $this->loaiThongBao = $loaiThongBao;
        $this->ghiChuBoSung = $ghiChuBoSung;
        $this->tieuDeEmail = $tieuDeEmail ?? $this->taoTieuDeMacDinh($donHang, $loaiThongBao);
    }

    public function tieuDeThucTe(): string
    {
        return $this->tieuDeEmail;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->tieuDeEmail,
        );
    }

    public function content(): Content
    {
        $donHang = $this->donHang;
        $trangThaiDon = DinhDangHelper::trangThaiDonHang((string) $donHang->order_status);
        $trangThaiThanhToan = DinhDangHelper::trangThaiThanhToan((string) $donHang->payment_status);
        $phuongThucThanhToan = DinhDangHelper::phuongThucThanhToan((string) $donHang->payment_method);

        $giaoDichMoiNhat = $donHang->latestPayment ?? $donHang->payments->first();
        $maGiaoDichPayOS = null;
        if ($giaoDichMoiNhat !== null) {
            if (! empty($giaoDichMoiNhat->transaction_code)) {
                $maGiaoDichPayOS = (string) $giaoDichMoiNhat->transaction_code;
            } elseif ($giaoDichMoiNhat->payment_method === 'payos' && ! empty($giaoDichMoiNhat->payos_order_code)) {
                $maGiaoDichPayOS = (string) $giaoDichMoiNhat->payos_order_code;
            }
        }

        $danhSachSanPham = $donHang->items->map(static function ($item): array {
            $variant = $item->variant;
            $chiTietBienThe = array_values(array_filter([
                $variant?->color ? 'Màu '.$variant->color : null,
                $variant?->ram ? 'RAM '.$variant->ram : null,
                $variant?->storage ? 'ROM '.$variant->storage : null,
            ]));

            $moTaPhienBan = $chiTietBienThe !== []
                ? implode(' · ', $chiTietBienThe)
                : (string) ($item->variant_name ?: 'Tiêu chuẩn');

            $baoHanhThang = (int) ($variant?->product?->warranty_months ?? 12);

            return [
                'ten_san_pham' => (string) $item->product_name,
                'phien_ban' => $moTaPhienBan,
                'variant_name' => (string) $item->variant_name,
                'sku' => (string) $item->sku,
                'so_luong' => (int) $item->quantity,
                'don_gia' => (float) $item->unit_price,
                'thanh_tien' => (float) $item->line_total,
                'bao_hanh_thang' => $baoHanhThang,
            ];
        })->values()->all();

        $maTraCuuTam = 'BH-'.$donHang->order_code;
        $duongDanDonHang = url('/don-hang/'.rawurlencode((string) $donHang->order_code));
        $duongDanBaoHanh = url('/tra-cuu-bao-hanh?tu_khoa='.rawurlencode((string) $donHang->order_code));

        return new Content(
            view: 'emails.thong_bao_don_hang',
            with: [
                'donHang' => $donHang,
                'loaiThongBao' => $this->loaiThongBao,
                'tieuDeEmail' => $this->tieuDeEmail,
                'ghiChuBoSung' => $this->ghiChuBoSung,
                'trangThaiDon' => $trangThaiDon,
                'trangThaiThanhToan' => $trangThaiThanhToan,
                'phuongThucThanhToan' => $phuongThucThanhToan,
                'maGiaoDichPayOS' => $maGiaoDichPayOS,
                'giaoDichMoiNhat' => $giaoDichMoiNhat,
                'danhSachSanPham' => $danhSachSanPham,
                'maTraCuuTam' => $maTraCuuTam,
                'duongDanDonHang' => $duongDanDonHang,
                'duongDanBaoHanh' => $duongDanBaoHanh,
            ],
        );
    }

    private function taoTieuDeMacDinh(Order $donHang, string $loaiThongBao): string
    {
        return match ($loaiThongBao) {
            'order_paid' => "[KT Shop] Đã thanh toán thành công đơn hàng #{$donHang->order_code}",
            'order_status' => "[KT Shop] Cập nhật đơn hàng #{$donHang->order_code} - ".DinhDangHelper::trangThaiDonHang((string) $donHang->order_status)['nhan'],
            default => "[KT Shop] Xác nhận đơn hàng #{$donHang->order_code}",
        };
    }
}
