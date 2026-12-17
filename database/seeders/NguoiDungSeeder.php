<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class NguoiDungSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@ktshop.local'],
            [
                'role' => 'admin',
                'full_name' => 'Quản Trị Viên KT Shop',
                'phone' => '0900000001',
                'password_hash' => Hash::make('Admin@123'),
                'avatar_url' => '/hinh_anh/bieu_tuong/avatar-default.png',
                'gender' => 'male',
                'status' => 'active',
                'email_verified_at' => now(),
                'otp_login_enabled' => true,
            ]
        );

        $chuCuaHang = User::query()->updateOrCreate(
            ['email' => 'ktshopstu123@gmail.com'],
            [
                'role' => 'admin',
                'full_name' => 'Khiêm — Chủ Cửa Hàng KT Shop',
                'phone' => '0900000099',
                'password_hash' => Hash::make('Khiem12345@'),
                'avatar_url' => '/hinh_anh/bieu_tuong/avatar-default.png',
                'gender' => 'male',
                'status' => 'active',
                'email_verified_at' => now(),
                'otp_login_enabled' => true,
            ]
        );

        UserAddress::query()->updateOrCreate(
            ['user_id' => $chuCuaHang->id, 'is_default' => true],
            [
                'recipient_name' => $chuCuaHang->full_name,
                'recipient_phone' => $chuCuaHang->phone,
                'province' => 'TP. Hồ Chí Minh',
                'district' => 'Quận 1',
                'ward' => 'Phường Tân Định',
                'street_address' => '128 Trần Quang Khải',
            ]
        );

        $khachHangList = [
            [
                'email' => 'customer@ktshop.local',
                'full_name' => 'Nguyễn Minh Khang',
                'phone' => '0900000002',
                'password' => 'Customer@123',
                'gender' => 'male',
                'address' => ['TP. Hồ Chí Minh', 'Quận 1', 'Phường Bến Nghé', '68 Nguyễn Huệ'],
            ],
            [
                'email' => 'thao.le@ktshop.local',
                'full_name' => 'Lê Thị Thu Thảo',
                'phone' => '0912345678',
                'password' => 'Customer@123',
                'gender' => 'female',
                'address' => ['TP. Hồ Chí Minh', 'Quận 7', 'Phường Tân Phong', '105 Nguyễn Văn Linh'],
            ],
            [
                'email' => 'hoang.tran@ktshop.local',
                'full_name' => 'Trần Quốc Hoàng',
                'phone' => '0987654321',
                'password' => 'Customer@123',
                'gender' => 'male',
                'address' => ['Hà Nội', 'Quận Cầu Giấy', 'Phường Dịch Vọng', '241 Xuân Thủy'],
            ],
            [
                'email' => 'linh.pham@ktshop.local',
                'full_name' => 'Phạm Ngọc Linh',
                'phone' => '0938112233',
                'password' => 'Customer@123',
                'gender' => 'female',
                'address' => ['Đà Nẵng', 'Quận Hải Châu', 'Phường Thạch Thang', '74 Bạch Đằng'],
            ],
        ];

        foreach ($khachHangList as $kh) {
            $user = User::query()->updateOrCreate(
                ['email' => $kh['email']],
                [
                    'role' => 'customer',
                    'full_name' => $kh['full_name'],
                    'phone' => $kh['phone'],
                    'password_hash' => Hash::make($kh['password']),
                    'avatar_url' => '/hinh_anh/bieu_tuong/avatar-default.png',
                    'gender' => $kh['gender'],
                    'status' => 'active',
                    'email_verified_at' => now(),
                    'otp_login_enabled' => true,
                ]
            );

            UserAddress::query()->updateOrCreate(
                ['user_id' => $user->id, 'is_default' => true],
                [
                    'recipient_name' => $user->full_name,
                    'recipient_phone' => $user->phone,
                    'province' => $kh['address'][0],
                    'district' => $kh['address'][1],
                    'ward' => $kh['address'][2],
                    'street_address' => $kh['address'][3],
                ]
            );
        }

        // Địa chỉ mẫu cho tài khoản quản trị để test đặt hàng nhanh
        UserAddress::query()->updateOrCreate(
            ['user_id' => $admin->id, 'is_default' => true],
            [
                'recipient_name' => $admin->full_name,
                'recipient_phone' => $admin->phone,
                'province' => 'TP. Hồ Chí Minh',
                'district' => 'Quận 1',
                'ward' => 'Phường Tân Định',
                'street_address' => '128 Trần Quang Khải',
            ]
        );
    }
}
