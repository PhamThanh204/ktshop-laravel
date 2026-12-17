<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Order;
use App\Models\ProductImei;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class ChungNhanBaoHanhMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public readonly Order $donHang;

    public readonly string $tieuDeEmail;

    /**
     * @var array<int, array<string, mixed>>
     */
    private array $danhSachThietBiBaoHanh;

    public function __construct(
        Order $donHang,
        ?Collection $danhSachImei = null,
        ?string $tieuDeEmail = null,
    ) {
        $donHang->loadMissing([
            'user:id,full_name,email,phone',
            'items.variant.product:id,name,warranty_months',
            'items.exportReceiptItems.exportImeis.imei.variant.product:id,name,warranty_months',
            'exportReceipts.items.exportImeis.imei.variant.product:id,name,warranty_months',
        ]);

        $this->donHang = $donHang;
        $this->tieuDeEmail = $tieuDeEmail
            ?? "[KT Shop] Kích hoạt bảo hành điện tử & Mã IMEI cho đơn hàng #{$donHang->order_code}";
        $this->danhSachThietBiBaoHanh = $this->chuanHoaDanhSachThietBi($donHang, $danhSachImei);
    }

    public function tieuDeThucTe(): string
    {
        return $this->tieuDeEmail;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function danhSachThietBi(): array
    {
        return $this->danhSachThietBiBaoHanh;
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

        return new Content(
            view: 'emails.chung_nhan_bao_hanh',
            with: [
                'donHang' => $donHang,
                'tieuDeEmail' => $this->tieuDeEmail,
                'danhSachThietBi' => $this->danhSachThietBiBaoHanh,
                'hotlineBaoHanh' => '1800.1064',
                'duongDanDonHang' => url('/don-hang/'.rawurlencode((string) $donHang->order_code)),
                'duongDanTraCuuDon' => url('/tra-cuu-bao-hanh?tu_khoa='.rawurlencode((string) $donHang->order_code)),
            ],
        );
    }

    /**
     * Gom toàn bộ IMEI đã xuất kho gắn với đơn hàng (không trùng lặp) thành dữ liệu thẻ chứng nhận bảo hành.
     *
     * @return array<int, array<string, mixed>>
     */
    private function chuanHoaDanhSachThietBi(Order $donHang, ?Collection $danhSachImei): array
    {
        $banGhiTheoImeiId = [];

        if ($danhSachImei !== null) {
            foreach ($danhSachImei as $item) {
                if ($item instanceof ProductImei) {
                    $banGhiTheoImeiId[(int) $item->id] = $this->taoDuLieuThe($donHang, $item, null, null, null);
                }
            }
        } else {
            // Nhánh 1: đi từ order_items -> export_receipt_items -> export_receipt_imeis -> imei
            foreach ($donHang->items as $orderItem) {
                foreach ($orderItem->exportReceiptItems as $expItem) {
                    foreach ($expItem->exportImeis as $expImei) {
                        $imei = $expImei->imei;
                        if ($imei instanceof ProductImei) {
                            $banGhiTheoImeiId[(int) $imei->id] = $this->taoDuLieuThe(
                                $donHang,
                                $imei,
                                (string) $orderItem->product_name,
                                (string) $orderItem->variant_name,
                                (string) $orderItem->sku
                            );
                        }
                    }
                }
            }

            // Nhánh 2: đi từ export_receipts (export_type='sale') phòng trường hợp order_item_id để trống
            foreach ($donHang->exportReceipts as $receipt) {
                if ($receipt->export_type !== 'sale' || $receipt->status !== 'completed') {
                    continue;
                }
                foreach ($receipt->items as $expItem) {
                    foreach ($expItem->exportImeis as $expImei) {
                        $imei = $expImei->imei;
                        if ($imei instanceof ProductImei && ! isset($banGhiTheoImeiId[(int) $imei->id])) {
                            $banGhiTheoImeiId[(int) $imei->id] = $this->taoDuLieuThe($donHang, $imei, null, null, null);
                        }
                    }
                }
            }
        }

        return array_values($banGhiTheoImeiId);
    }

    /**
     * @return array<string, mixed>
     */
    private function taoDuLieuThe(
        Order $donHang,
        ProductImei $imei,
        ?string $tenMayTuDon,
        ?string $bienTheTuDon,
        ?string $skuTuDon,
    ): array {
        $variant = $imei->variant;
        $product = $variant?->product;
        $baoHanhThang = (int) ($product?->warranty_months ?? 12);

        $ngayKichHoat = $imei->warranty_start_date?->format('d/m/Y') ?? now()->format('d/m/Y');
        $ngayHetHan = $imei->warranty_end_date?->format('d/m/Y') ?? now()->addMonths($baoHanhThang)->format('d/m/Y');

        return [
            'imei_id' => (int) $imei->id,
            'ma_bao_hanh' => "BH-{$donHang->order_code}-{$imei->id}",
            'imei' => (string) $imei->imei,
            'serial_number' => $imei->serial_number ? (string) $imei->serial_number : null,
            'ten_san_pham' => $tenMayTuDon ?: (string) ($product?->name ?? 'Điện thoại chính hãng KT Shop'),
            'phien_ban' => $bienTheTuDon ?: (string) ($variant?->variant_name ?? 'Phiên bản tiêu chuẩn'),
            'sku' => $skuTuDon ?: (string) ($variant?->sku ?? ''),
            'bao_hanh_thang' => $baoHanhThang,
            'ngay_kich_hoat' => $ngayKichHoat,
            'ngay_het_han' => $ngayHetHan,
            'duong_dan_tra_cuu' => url('/tra-cuu-bao-hanh?tu_khoa='.rawurlencode((string) $imei->imei)),
        ];
    }
}
