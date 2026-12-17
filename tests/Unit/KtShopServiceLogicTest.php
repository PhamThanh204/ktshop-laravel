<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\DinhDangHelper;
use App\Services\CacheService;
use App\Services\ThanhToanPayOSService;
use App\Services\XacThucOtpService;
use Tests\TestCase;

class KtShopServiceLogicTest extends TestCase
{
    public function test_dinh_dang_tien_vnd_va_phan_tram_giam(): void
    {
        $this->assertSame('32.990.000₫', DinhDangHelper::tienVnd(32990000));
        $this->assertSame('0₫', DinhDangHelper::tienVnd(null));
        $this->assertSame(10, DinhDangHelper::phanTramGiam(10000000, 9000000));
        $this->assertSame(0, DinhDangHelper::phanTramGiam(10000000, 12000000));
    }

    public function test_anh_xa_trang_thai_tieng_viet_day_du(): void
    {
        $this->assertSame('Chờ xác nhận', DinhDangHelper::trangThaiDonHang('pending')['nhan']);
        $this->assertSame('Đã giao thành công', DinhDangHelper::trangThaiDonHang('delivered')['nhan']);
        $this->assertSame('Đã thanh toán', DinhDangHelper::trangThaiThanhToan('paid')['nhan']);
        $this->assertSame('Sẵn sàng trong kho', DinhDangHelper::trangThaiImei('in_stock')['nhan']);
        $this->assertSame('Đã bán / Kích hoạt BH', DinhDangHelper::trangThaiImei('sold')['nhan']);
        $this->assertSame('Quản trị viên', DinhDangHelper::vaiTro('admin'));
    }

    public function test_xac_thuc_chu_ky_hmac_sha256_webhook_payos(): void
    {
        config(['ktshop.payos.checksum_key' => 'test_secret_checksum_key_ktshop']);

        $service = new ThanhToanPayOSService(
            new XacThucOtpService(),
            new CacheService()
        );

        $data = [
            'orderCode' => 1765001234,
            'amount' => 32990000,
            'description' => 'KTSHOP KT261211A01',
            'currency' => 'VND',
            'code' => '00',
        ];

        $signature = $service->taoChuKyYeuCauPayOS($data);

        $this->assertTrue($service->xacThucChuKyWebhook([
            'code' => '00',
            'data' => $data,
            'signature' => $signature,
        ]));

        // Chữ ký bị giả mạo hoặc số tiền bị sửa phải bị từ chối
        $tamperedData = $data;
        $tamperedData['amount'] = 1000;
        $this->assertFalse($service->xacThucChuKyWebhook([
            'code' => '00',
            'data' => $tamperedData,
            'signature' => $signature,
        ]));
    }
}
