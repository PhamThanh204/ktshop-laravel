<?php

declare(strict_types=1);

return [
    'ten_cua_hang' => env('APP_NAME', 'KT Shop'),
    'hotline' => env('KTSHOP_HOTLINE', '1800.1060'),
    'email_ho_tro' => env('KTSHOP_EMAIL', 'cskh@ktshop.vn'),
    'dia_chi' => env('KTSHOP_ADDRESS', '128 Trần Quang Khải, P. Tân Định, Quận 1, TP. Hồ Chí Minh'),

    // Khi true: hiển thị hộp OTP test và nút giả lập thanh toán payOS thành công
    'che_do_gia_lap' => filter_var(env('CHE_DO_GIA_LAP', true), FILTER_VALIDATE_BOOLEAN),

    // Vận chuyển
    'phi_van_chuyen_mac_dinh' => (float) env('KTSHOP_SHIPPING_FEE', 30000),
    'mien_phi_van_chuyen_tu' => (float) env('KTSHOP_FREE_SHIPPING_MIN', 2000000),

    // Cấu hình OTP Gmail
    'otp' => [
        'thoi_han_phut' => (int) env('KTSHOP_OTP_EXPIRE_MINUTES', 5),
        'cho_gui_lai_giay' => (int) env('KTSHOP_OTP_RESEND_SECONDS', 60),
        'so_lan_thu_toi_da' => (int) env('KTSHOP_OTP_MAX_ATTEMPTS', 5),
    ],

    // Cấu hình cổng thanh toán payOS
    'payos' => [
        'client_id' => (string) env('PAYOS_CLIENT_ID', ''),
        'api_key' => (string) env('PAYOS_API_KEY', ''),
        'checksum_key' => (string) env('PAYOS_CHECKSUM_KEY', 'ktshop_local_demo_checksum_key_2026'),
        'base_url' => (string) env('PAYOS_BASE_URL', 'https://api-merchant.payos.vn'),
        'thoi_han_phut' => (int) env('PAYOS_EXPIRE_MINUTES', 15),
        'ten_ngan_hang_gia_lap' => 'MB Bank (Ngân hàng Quân Đội)',
        'so_tai_khoan_gia_lap' => '03899998888',
        'chu_tai_khoan_gia_lap' => 'CONG TY TNHH BAN LE KT SHOP',
    ],

    // Cache TTL (giây)
    'cache_ttl' => [
        'danh_muc' => 900,
        'thuong_hieu' => 900,
        'bo_loc' => 600,
        'banner' => 600,
        'trang_chu' => 300,
        'xem_nhieu' => 180,
        'de_xuat' => 300,
    ],
];
