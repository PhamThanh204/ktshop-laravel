<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class KtShopLiveRoutesTest extends TestCase
{
    public function test_tat_ca_trang_khach_hang_va_api_cong_khai_hoat_dong_200(): void
    {
        $publicUrls = [
            '/',
            '/', // kiểm tra cache hit lần 2
            '/dien-thoai',
            '/dien-thoai?thuong_hieu=apple&sap_xep=gia_giam',
            '/danh-muc/dien-thoai-iphone',
            '/thuong-hieu/samsung',
            '/san-pham/iphone-16-pro-max',
            '/so-sanh',
            '/gio-hang',
            '/bao-hanh',
            '/bao-hanh?tu_khoa=0900000002',
            '/dang-nhap',
            '/dang-ky',
            '/quen-mat-khau',
            '/api/v1/san-pham/tim-kiem?q=iphone',
            '/api/v1/san-pham/loc?ram_gb=12&con_hang=1',
            '/api/v1/san-pham/1/bien-the',
            '/api/v1/so-sanh',
            '/api/v1/bao-hanh/tra-cuu?tu_khoa=0900000002',
        ];

        foreach ($publicUrls as $url) {
            $res = $this->get($url);
            $res->assertStatus(200);
        }
    }

    public function test_tat_ca_trang_quan_tri_va_api_kho_imei_hoat_dong_200(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $authUrls = [
            '/tai-khoan',
            '/don-hang',
            '/quan-tri',
            '/quan-tri/don-hang',
            '/quan-tri/don-hang/1',
            '/quan-tri/san-pham',
            '/quan-tri/san-pham/tao-moi',
            '/quan-tri/san-pham/1/sua',
            '/quan-tri/danh-muc',
            '/quan-tri/thuong-hieu',
            '/quan-tri/khuyen-mai',
            '/quan-tri/nha-cung-cap',
            '/quan-tri/kho-hang',
            '/quan-tri/phieu-nhap',
            '/quan-tri/phieu-nhap/tao-moi',
            '/quan-tri/phieu-nhap/1',
            '/quan-tri/phieu-xuat',
            '/quan-tri/phieu-xuat/tao-moi',
            '/quan-tri/phieu-xuat/1',
            '/quan-tri/imei',
            '/quan-tri/danh-gia',
            '/quan-tri/nguoi-dung',
            '/quan-tri/banner',
            '/api/v1/quan-tri/thong-ke',
            '/api/v1/quan-tri/imei/kha-dung?variant_id=1',
        ];

        foreach ($authUrls as $url) {
            $res = $this->actingAs($admin)->get($url);
            $res->assertStatus(200);
        }
    }
}
