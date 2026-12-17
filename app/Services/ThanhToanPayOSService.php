<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\DinhDangHelper;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ThanhToanPayOSService
{
    /**
     * Bảng ánh xạ mã BIN NAPAS phổ biến sang tên ngân hàng Tiếng Việt rõ ràng.
     *
     * @var array<string, string>
     */
    private const BANG_NGAN_HANG_NAPAS = [
        '970422' => 'MB Bank (Ngân hàng Quân Đội)',
        '970436' => 'Vietcombank (VCB)',
        '970415' => 'VietinBank',
        '970418' => 'BIDV',
        '970407' => 'Techcombank',
        '970416' => 'ACB (Ngân hàng Á Châu)',
        '970432' => 'VPBank',
        '970423' => 'TPBank',
        '970403' => 'Sacombank',
        '970405' => 'Agribank',
        '970441' => 'VIB',
        '970437' => 'HDBank',
        '970448' => 'OCB',
        '970426' => 'MSB',
        '970443' => 'SHB',
        '970428' => 'Nam A Bank',
        '970431' => 'Eximbank',
    ];

    public function __construct(
        private readonly XacThucOtpService $otpService,
        private readonly CacheService $cacheService,
    ) {}

    /**
     * Kiểm tra đã cấu hình khóa PayOS thật (không rỗng và không phải chuỗi giữ chỗ).
     */
    public function daCauHinhPayOSThat(): bool
    {
        $clientId = trim((string) config('ktshop.payos.client_id', ''));
        $apiKey = trim((string) config('ktshop.payos.api_key', ''));
        $checksumKey = trim((string) config('ktshop.payos.checksum_key', ''));

        if ($clientId === '' || $apiKey === '' || $checksumKey === '') {
            return false;
        }

        $giuCho = [
            'nhap_client_id_cua_ban',
            'nhap_api_key_cua_ban',
            'nhap_checksum_key_cua_ban',
            'ktshop_local_demo_checksum_key_2026',
        ];

        return ! in_array(mb_strtolower($clientId), $giuCho, true)
            && ! in_array(mb_strtolower($apiKey), $giuCho, true)
            && ! in_array(mb_strtolower($checksumKey), $giuCho, true);
    }

    /**
     * Tạo giao dịch thanh toán PayOS API v2 thật (hoặc chế độ giả lập nếu bật CHE_DO_GIA_LAP=true).
     */
    public function taoGiaoDichPayOS(Order $order): Payment
    {
        $payosOrderCode = (int) (time().random_int(100, 999));
        $soTien = (int) round((float) $order->total_amount);
        $moTa = mb_substr("KTSHOP {$order->order_code}", 0, 25);

        $returnUrlBase = trim((string) (env('PAYOS_RETURN_URL') ?: config('ktshop.payos.return_url', '')));
        $cancelUrlBase = trim((string) (env('PAYOS_CANCEL_URL') ?: config('ktshop.payos.cancel_url', '')));
        $returnUrl = $returnUrlBase !== ''
            ? $returnUrlBase.(str_contains($returnUrlBase, '?') ? '&' : '?').'order_code='.urlencode($order->order_code)
            : url("/thanh-toan/ket-qua?order_code={$order->order_code}");
        $cancelUrl = $cancelUrlBase !== ''
            ? $cancelUrlBase.(str_contains($cancelUrlBase, '?') ? '&' : '?').'order_code='.urlencode($order->order_code)
            : url("/thanh-toan/huy?order_code={$order->order_code}");

        $thoiHanPhut = (int) config('ktshop.payos.thoi_han_phut', 15);
        $hetHanLuc = now()->addMinutes($thoiHanPhut);

        $cheDoGiaLap = (bool) config('ktshop.che_do_gia_lap', false);
        $daCauHinhThat = $this->daCauHinhPayOSThat();

        $checkoutUrl = url("/thanh-toan/payos/{$order->order_code}");
        $paymentLinkId = 'PAYOS_PENDING_'.$payosOrderCode;
        $qrCodePayload = '';
        $gatewayResponse = [
            'mode' => $daCauHinhThat ? 'payos_live' : ($cheDoGiaLap ? 'local_simulation' : 'unconfigured_payos'),
            'orderCode' => $payosOrderCode,
        ];

        if ($daCauHinhThat) {
            $clientId = trim((string) config('ktshop.payos.client_id'));
            $apiKey = trim((string) config('ktshop.payos.api_key'));
            $baseUrl = rtrim((string) config('ktshop.payos.base_url', 'https://api-merchant.payos.vn'), '/');

            $payload = [
                'orderCode' => $payosOrderCode,
                'amount' => $soTien,
                'description' => $moTa,
                'returnUrl' => $returnUrl,
                'cancelUrl' => $cancelUrl,
                'expiredAt' => $hetHanLuc->timestamp,
                'signature' => $this->taoChuKyYeuCauPayOS([
                    'amount' => $soTien,
                    'cancelUrl' => $cancelUrl,
                    'description' => $moTa,
                    'orderCode' => $payosOrderCode,
                    'returnUrl' => $returnUrl,
                ]),
            ];

            $response = Http::timeout(15)
                ->withOptions(['verify' => $this->duongDanChungChiCa()])
                ->withHeaders([
                    'x-client-id' => $clientId,
                    'x-api-key' => $apiKey,
                ])
                ->post($baseUrl.'/v2/payment-requests', $payload);

            $json = $response->json();
            if ($response->successful() && ($json['code'] ?? '') === '00' && isset($json['data'])) {
                $data = (array) $json['data'];
                $paymentLinkId = (string) ($data['paymentLinkId'] ?? $paymentLinkId);
                $checkoutUrl = (string) ($data['checkoutUrl'] ?? $checkoutUrl);
                $qrCodePayload = (string) ($data['qrCode'] ?? '');
                $gatewayResponse = [
                    'mode' => 'payos_live',
                    'code' => $json['code'],
                    'desc' => $json['desc'] ?? 'success',
                    'data' => [
                        'bin' => (string) ($data['bin'] ?? ''),
                        'accountNumber' => (string) ($data['accountNumber'] ?? ''),
                        'accountName' => (string) ($data['accountName'] ?? ''),
                        'amount' => (int) ($data['amount'] ?? $soTien),
                        'description' => (string) ($data['description'] ?? $moTa),
                        'orderCode' => (int) ($data['orderCode'] ?? $payosOrderCode),
                        'paymentLinkId' => $paymentLinkId,
                        'checkoutUrl' => $checkoutUrl,
                        'qrCode' => $qrCodePayload,
                        'status' => (string) ($data['status'] ?? 'PENDING'),
                    ],
                ];
            } else {
                $chiTietLoi = is_array($json) ? (string) ($json['desc'] ?? $json['message'] ?? '') : $response->body();
                throw new RuntimeException('Không thể khởi tạo mã VietQR PayOS: '.($chiTietLoi !== '' ? $chiTietLoi : 'Lỗi kết nối cổng thanh toán.'), 502);
            }
        } elseif ($cheDoGiaLap) {
            $paymentLinkId = 'PAYOS_LOCAL_'.$payosOrderCode;
            $qrCodePayload = $this->taoChuoiVietQrGiaLap($order->order_code, $soTien);
            $gatewayResponse = [
                'mode' => 'local_simulation',
                'data' => [
                    'bin' => (string) config('ktshop.payos.bin_ngan_hang_gia_lap', '970422'),
                    'accountNumber' => (string) config('ktshop.payos.so_tai_khoan_gia_lap', '03899998888'),
                    'accountName' => (string) config('ktshop.payos.chu_tai_khoan_gia_lap', 'CONG TY TNHH BAN LE KT SHOP'),
                    'amount' => $soTien,
                    'description' => $moTa,
                    'orderCode' => $payosOrderCode,
                ],
            ];
        } else {
            throw new RuntimeException('Chưa cấu hình thông số PayOS thật (PAYOS_CLIENT_ID, PAYOS_API_KEY, PAYOS_CHECKSUM_KEY) trong tệp .env.', 422);
        }

        $order->update(['payment_status' => 'pending']);

        return Payment::query()->create([
            'order_id' => $order->id,
            'payos_order_code' => $payosOrderCode,
            'payos_payment_link_id' => $paymentLinkId,
            'checkout_url' => $checkoutUrl,
            'qr_code' => $qrCodePayload,
            'payment_method' => 'payos',
            'amount' => $order->total_amount,
            'status' => 'pending',
            'webhook_verified' => false,
            'expires_at' => $hetHanLuc,
            'gateway_response' => json_encode($gatewayResponse, JSON_UNESCAPED_UNICODE),
        ]);
    }

    /**
     * Trích xuất thông tin chuyển khoản VietQR sạch từ bản ghi Payment để hiển thị trên màn hình thanh toán.
     *
     * @return array<string, mixed>
     */
    public function layThongTinChuyenKhoan(Payment $payment, Order $order): array
    {
        $raw = json_decode((string) ($payment->gateway_response ?? ''), true);
        $data = is_array($raw['data'] ?? null) ? $raw['data'] : [];

        $bin = (string) ($data['bin'] ?? config('ktshop.payos.bin_ngan_hang_gia_lap', '970422'));
        $accountNumber = (string) ($data['accountNumber'] ?? config('ktshop.payos.so_tai_khoan_gia_lap', ''));
        $accountName = (string) ($data['accountName'] ?? config('ktshop.payos.chu_tai_khoan_gia_lap', ''));
        $amount = (int) ($data['amount'] ?? round((float) $order->total_amount));
        $description = (string) ($data['description'] ?? mb_substr("KTSHOP {$order->order_code}", 0, 25));
        $bankName = self::BANG_NGAN_HANG_NAPAS[$bin] ?? ($bin !== '' ? "Ngân hàng (BIN {$bin})" : (string) config('ktshop.payos.ten_ngan_hang_gia_lap'));
        $qrCode = (string) ($payment->qr_code ?? $data['qrCode'] ?? '');

        $vietQrImageUrl = null;
        if ($bin !== '' && $accountNumber !== '') {
            $vietQrImageUrl = sprintf(
                'https://img.vietqr.io/image/%s-%s-compact2.png?amount=%d&addInfo=%s&accountName=%s',
                rawurlencode($bin),
                rawurlencode($accountNumber),
                $amount,
                rawurlencode($description),
                rawurlencode($accountName)
            );
        }

        return [
            'la_payos_that' => ($raw['mode'] ?? '') === 'payos_live' || $this->daCauHinhPayOSThat(),
            'bin' => $bin,
            'ten_ngan_hang' => $bankName,
            'so_tai_khoan' => $accountNumber,
            'chu_tai_khoan' => $accountName,
            'so_tien' => $amount,
            'so_tien_hien_thi' => DinhDangHelper::tienVnd($amount),
            'noi_dung_ck' => $description,
            'qr_code' => $qrCode,
            'vietqr_image_url' => $vietQrImageUrl,
            'checkout_url' => (string) ($payment->checkout_url ?? ''),
        ];
    }

    /**
     * Đồng bộ trạng thái realtime trực tiếp từ PayOS API v2 (hoạt động cả Localhost không cần mở Webhook).
     */
    public function dongBoTrangThaiTuPayOS(Order $order): bool
    {
        if ($order->payment_status === 'paid') {
            return true;
        }

        if (! $this->daCauHinhPayOSThat()) {
            return false;
        }

        $payment = $order->latestPayment;
        if ($payment === null || $payment->payment_method !== 'payos' || empty($payment->payos_order_code)) {
            return false;
        }

        try {
            $baseUrl = rtrim((string) config('ktshop.payos.base_url', 'https://api-merchant.payos.vn'), '/');
            $response = Http::timeout(10)
                ->withOptions(['verify' => $this->duongDanChungChiCa()])
                ->withHeaders([
                    'x-client-id' => trim((string) config('ktshop.payos.client_id')),
                    'x-api-key' => trim((string) config('ktshop.payos.api_key')),
                ])
                ->get($baseUrl.'/v2/payment-requests/'.$payment->payos_order_code);

            if (! $response->successful()) {
                return false;
            }

            $json = $response->json();
            if (($json['code'] ?? '') !== '00' || ! is_array($json['data'] ?? null)) {
                return false;
            }

            $data = $json['data'];
            $status = strtoupper((string) ($data['status'] ?? ''));

            if ($status === 'PAID') {
                $amountPaid = (int) ($data['amountPaid'] ?? $data['amount'] ?? 0);
                $soTienDon = (int) round((float) $order->total_amount);
                if ($amountPaid > 0 && $amountPaid < $soTienDon) {
                    return false;
                }

                $txList = is_array($data['transactions'] ?? null) ? $data['transactions'] : [];
                $firstTx = is_array($txList[0] ?? null) ? $txList[0] : [];
                $transactionCode = (string) ($firstTx['reference'] ?? ('PAYOS_SYNC_'.$payment->payos_order_code));

                $this->hoanTatThanhToanDonHang($payment, $transactionCode, $json, false);

                return true;
            }

            if (in_array($status, ['CANCELLED', 'EXPIRED'], true) && $payment->status === 'pending') {
                $payment->update([
                    'status' => $status === 'EXPIRED' ? 'expired' : 'cancelled',
                    'gateway_response' => json_encode($json, JSON_UNESCAPED_UNICODE),
                ]);
            }
        } catch (\Throwable) {
            return false;
        }

        return false;
    }

    /**
     * Tạo chữ ký HMAC-SHA256 đúng chuẩn payOS cho dữ liệu yêu cầu hoặc webhook.
     *
     * @param  array<string, mixed>  $duLieu
     */
    public function taoChuKyYeuCauPayOS(array $duLieu): string
    {
        ksort($duLieu);
        $phanTu = [];
        foreach ($duLieu as $khoa => $giaTri) {
            if ($giaTri === null || $giaTri === 'null' || $giaTri === 'undefined') {
                $giaTri = '';
            } elseif (is_array($giaTri)) {
                $giaTri = json_encode($giaTri, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
            $phanTu[] = $khoa.'='.$giaTri;
        }

        $chuoiKy = implode('&', $phanTu);
        $checksumKey = trim((string) config('ktshop.payos.checksum_key', ''));

        return hash_hmac('sha256', $chuoiKy, $checksumKey);
    }

    /**
     * Xác thực chữ ký HMAC-SHA256 từ Webhook payOS.
     *
     * @param  array<string, mixed>  $payload
     */
    public function xacThucChuKyWebhook(array $payload): bool
    {
        $chuKyNhan = (string) ($payload['signature'] ?? '');
        $duLieu = $payload['data'] ?? null;

        if ($chuKyNhan === '' || ! is_array($duLieu)) {
            return false;
        }

        $chuKyTinh = $this->taoChuKyYeuCauPayOS($duLieu);

        return hash_equals($chuKyTinh, $chuKyNhan);
    }

    /**
     * Xử lý Webhook payOS (xác thực HMAC-SHA256 + đối chiếu số tiền + cập nhật idempotent đơn hàng & gửi email).
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function xuLyWebhookPayOS(array $payload): array
    {
        if (! $this->xacThucChuKyWebhook($payload)) {
            throw new RuntimeException('Chữ ký HMAC-SHA256 Webhook payOS không hợp lệ.', 401);
        }

        $data = (array) ($payload['data'] ?? []);
        $payosOrderCode = (int) ($data['orderCode'] ?? 0);
        $amountNhan = (int) ($data['amount'] ?? 0);
        $code = (string) ($payload['code'] ?? $data['code'] ?? '00');
        $transactionCode = (string) ($data['reference'] ?? ('PAYOS_TX_'.$payosOrderCode));

        $payment = Payment::query()
            ->with('order.user')
            ->where('payos_order_code', $payosOrderCode)
            ->first();

        if ($payment === null || $payment->order === null) {
            throw new RuntimeException("Không tìm thấy giao dịch payOS #{$payosOrderCode}.", 404);
        }

        // Xử lý idempotent nếu đã thanh toán thành công trước đó
        if ($payment->status === 'success' && $payment->order->payment_status === 'paid') {
            return [
                'order_code' => $payment->order->order_code,
                'payment_status' => 'paid',
                'da_xu_ly_truoc_do' => true,
            ];
        }

        $soTienDon = (int) round((float) $payment->order->total_amount);
        if ($amountNhan > 0 && $amountNhan < $soTienDon) {
            throw new RuntimeException('Số tiền giao dịch Webhook payOS không khớp tổng giá trị đơn hàng.', 422);
        }

        if ($code !== '00' && (($payload['success'] ?? false) !== true)) {
            $payment->update([
                'status' => 'failed',
                'webhook_verified' => true,
                'gateway_response' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            ]);
            $payment->order->update(['payment_status' => 'failed']);

            return [
                'order_code' => $payment->order->order_code,
                'payment_status' => 'failed',
            ];
        }

        return $this->hoanTatThanhToanDonHang($payment, $transactionCode, $payload, true);
    }

    /**
     * Hoàn tất cập nhật trạng thái thanh toán & đơn hàng trong 1 transaction và gửi email xác nhận thật.
     *
     * @param  array<string, mixed>  $rawPayload
     * @return array<string, mixed>
     */
    private function hoanTatThanhToanDonHang(Payment $payment, string $transactionCode, array $rawPayload, bool $tuWebhook): array
    {
        $payment->loadMissing('order.user');
        $order = $payment->order;

        DB::transaction(function () use ($payment, $order, $transactionCode, $rawPayload, $tuWebhook): void {
            $oldStatus = $order->order_status;
            $nguon = $tuWebhook ? 'Webhook PayOS' : 'Đồng bộ PayOS API v2';

            $payment->update([
                'transaction_code' => $transactionCode,
                'status' => 'success',
                'webhook_verified' => true,
                'paid_at' => now(),
                'gateway_response' => json_encode($rawPayload, JSON_UNESCAPED_UNICODE),
            ]);

            $capNhatDon = ['payment_status' => 'paid'];
            if ($oldStatus === 'pending') {
                $capNhatDon['order_status'] = 'confirmed';
                $capNhatDon['confirmed_at'] = now();
            }
            $order->update($capNhatDon);

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'old_status' => $oldStatus,
                'new_status' => $capNhatDon['order_status'] ?? $oldStatus,
                'note' => "Thanh toán VietQR PayOS thành công qua {$nguon} (Mã GD: {$transactionCode}).",
                'changed_by' => null,
            ]);
        });

        $order->refresh();
        if ($order->user !== null) {
            $this->otpService->guiEmailXacNhanDonHang($order, 'order_paid');
        }

        $this->cacheService->xoaCacheThongKe();

        return [
            'order_code' => $order->order_code,
            'order_status' => $order->order_status,
            'payment_status' => $order->payment_status,
            'paid_at' => $payment->refresh()->paid_at?->toIso8601String(),
        ];
    }

    /**
     * Giả lập webhook payOS thành công (chỉ cho phép khi CHE_DO_GIA_LAP=true).
     *
     * @return array<string, mixed>
     */
    public function giaLapThanhToanThanhCong(string $orderCode): array
    {
        if (! (bool) config('ktshop.che_do_gia_lap', false)) {
            throw new RuntimeException('Chức năng giả lập PayOS đã được tắt (CHE_DO_GIA_LAP=false).', 403);
        }

        $order = Order::query()->where('order_code', $orderCode)->firstOrFail();
        $payment = $order->latestPayment;

        if ($payment === null || $payment->payment_method !== 'payos') {
            $payment = $this->taoGiaoDichPayOS($order);
        }

        $data = [
            'orderCode' => (int) $payment->payos_order_code,
            'amount' => (int) round((float) $order->total_amount),
            'description' => "KTSHOP {$order->order_code}",
            'accountNumber' => (string) config('ktshop.payos.so_tai_khoan_gia_lap'),
            'reference' => 'SIM_PAYOS_'.date('YmdHis').'_'.random_int(100, 999),
            'transactionDateTime' => now()->format('Y-m-d H:i:s'),
            'currency' => 'VND',
            'paymentLinkId' => (string) $payment->payos_payment_link_id,
            'code' => '00',
            'desc' => 'success',
        ];

        $payload = [
            'code' => '00',
            'desc' => 'success',
            'success' => true,
            'data' => $data,
            'signature' => $this->taoChuKyYeuCauPayOS($data),
        ];

        return $this->xuLyWebhookPayOS($payload);
    }

    /**
     * Trả về đường dẫn bộ chứng chỉ CA tin cậy để xác thực HTTPS/TLS trên Windows Wamp64.
     */
    private function duongDanChungChiCa(): string|bool
    {
        $iniCa = trim((string) ini_get('curl.cainfo'));
        if ($iniCa !== '' && is_file($iniCa)) {
            return $iniCa;
        }

        foreach ([
            'C:/Program Files/Git/mingw64/etc/ssl/certs/ca-bundle.crt',
            'C:/Program Files/Git/usr/ssl/certs/ca-bundle.crt',
        ] as $caPath) {
            if (is_file($caPath)) {
                return $caPath;
            }
        }

        return true;
    }

    /**
     * Tạo chuỗi VietQR dự phòng khi bật chế độ giả lập Local.
     */
    private function taoChuoiVietQrGiaLap(string $orderCode, int $soTien): string
    {
        $stk = (string) config('ktshop.payos.so_tai_khoan_gia_lap', '03899998888');

        return "00020101021238570010A000000727012700069704220111{$stk}0208QRIBFTTA5303704540".strlen((string) $soTien)."{$soTien}5802VN62180814KTSHOP{$orderCode}6304";
    }
}
