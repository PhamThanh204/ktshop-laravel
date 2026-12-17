<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\UserAddress;
use App\Services\YeuThichVaGoiYService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class TaiKhoanController extends Controller
{
    public function __construct(
        private readonly YeuThichVaGoiYService $yeuThichGoiYService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $diaChiList = UserAddress::query()
            ->where('user_id', $user->id)
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get();

        $tongDon = $user->orders()->count();
        $donThanhCong = $user->orders()->where('order_status', 'delivered')->count();
        $sanPhamYeuThich = $this->yeuThichGoiYService->laySanPhamYeuThich($user, $request);

        return view('tai_khoan.index', [
            'user' => $user,
            'diaChiList' => $diaChiList,
            'tongDon' => $tongDon,
            'donThanhCong' => $donThanhCong,
            'sanPhamYeuThich' => $sanPhamYeuThich,
            'soLuongYeuThich' => $sanPhamYeuThich->count(),
        ]);
    }

    public function capNhatHoSo(Request $request): RedirectResponse
    {
        $user = $request->user();
        $duLieu = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'regex:/^(0|\+84)[0-9]{8,11}$/', 'unique:users,phone,'.$user->id],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:male,female,other'],
        ], [
            'full_name.required' => 'Vui lòng nhập họ và tên.',
            'phone.regex' => 'Số điện thoại không đúng định dạng.',
            'phone.unique' => 'Số điện thoại này đã thuộc tài khoản khác.',
        ]);

        $user->update([
            'full_name' => trim((string) $duLieu['full_name']),
            'phone' => ! empty($duLieu['phone']) ? trim((string) $duLieu['phone']) : null,
            'date_of_birth' => $duLieu['date_of_birth'] ?? null,
            'gender' => $duLieu['gender'] ?? null,
        ]);

        return back()->with('thanh_cong', 'Đã cập nhật thông tin hồ sơ tài khoản.');
    }

    public function doiMatKhau(Request $request): RedirectResponse
    {
        $user = $request->user();
        $duLieu = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'new_password.required' => 'Vui lòng nhập mật khẩu mới.',
            'new_password.min' => 'Mật khẩu mới cần tối thiểu 6 ký tự.',
            'new_password.confirmed' => 'Mật khẩu xác nhận không trùng khớp.',
        ]);

        if (! Hash::check((string) $duLieu['current_password'], (string) $user->password_hash)) {
            return back()->withErrors(['current_password' => 'Mật khẩu hiện tại không chính xác.']);
        }

        $user->update([
            'password_hash' => Hash::make((string) $duLieu['new_password']),
        ]);

        return back()->with('thanh_cong', 'Đổi mật khẩu thành công!');
    }
}
