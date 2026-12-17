<?php

declare(strict_types=1);

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Models\BannerQuangCao;
use App\Models\EmailNotification;
use App\Models\User;
use App\Services\CacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class NguoiDungBannerController extends Controller
{
    public function __construct(private readonly CacheService $cacheService) {}

    public function nguoiDung(Request $request): View
    {
        $tuKhoa = trim((string) $request->query('tu_khoa', ''));
        $vaiTro = trim((string) $request->query('vai_tro', ''));
        $trangThai = trim((string) $request->query('trang_thai', ''));

        $query = User::query()->withCount('orders');

        if ($tuKhoa !== '') {
            $mau = '%'.$tuKhoa.'%';
            $like = $query->getConnection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
            $query->where(static function ($q) use ($mau, $like): void {
                $q->where('full_name', $like, $mau)
                    ->orWhere('email', $like, $mau)
                    ->orWhere('phone', $like, $mau);
            });
        }

        if (in_array($vaiTro, ['customer', 'admin'], true)) {
            $query->where('role', $vaiTro);
        }

        if (in_array($trangThai, ['active', 'inactive', 'locked'], true)) {
            $query->where('status', $trangThai);
        }

        $nguoiDung = $query->orderByDesc('id')->paginate(15)->withQueryString();

        $thongKe = [
            'tong' => User::query()->count(),
            'khach_hang' => User::query()->where('role', 'customer')->count(),
            'quan_tri' => User::query()->where('role', 'admin')->count(),
            'bi_khoa' => User::query()->where('status', 'locked')->count(),
        ];

        return view('quan_tri.nguoi_dung', [
            'nguoiDung' => $nguoiDung,
            'thongKe' => $thongKe,
            'boLoc' => [
                'tu_khoa' => $tuKhoa,
                'vai_tro' => $vaiTro,
                'trang_thai' => $trangThai,
            ],
        ]);
    }

    public function taoNguoiDung(Request $request): RedirectResponse
    {
        $duLieu = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'regex:/^(0|\+84)[0-9]{8,11}$/', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
            'role' => ['required', 'in:customer,admin'],
            'gender' => ['nullable', 'in:male,female,other'],
            'date_of_birth' => ['nullable', 'date'],
            'status' => ['required', 'in:active,inactive,locked'],
        ], [
            'full_name.required' => 'Vui lòng nhập họ và tên khách hàng.',
            'email.required' => 'Vui lòng nhập địa chỉ Gmail.',
            'email.email' => 'Địa chỉ Gmail không đúng định dạng.',
            'email.unique' => 'Địa chỉ Gmail này đã tồn tại trong hệ thống.',
            'phone.regex' => 'Số điện thoại không đúng định dạng Việt Nam.',
            'phone.unique' => 'Số điện thoại này đã thuộc tài khoản khác.',
            'password.required' => 'Vui lòng nhập mật khẩu (tối thiểu 6 ký tự).',
            'password.min' => 'Mật khẩu cần tối thiểu 6 ký tự.',
        ]);

        User::query()->create([
            'role' => (string) $duLieu['role'],
            'full_name' => trim((string) $duLieu['full_name']),
            'email' => mb_strtolower(trim((string) $duLieu['email'])),
            'phone' => ! empty($duLieu['phone']) ? trim((string) $duLieu['phone']) : null,
            'password_hash' => Hash::make((string) $duLieu['password']),
            'avatar_url' => '/hinh_anh/bieu_tuong/avatar-default.png',
            'gender' => $duLieu['gender'] ?: null,
            'date_of_birth' => $duLieu['date_of_birth'] ?: null,
            'status' => (string) $duLieu['status'],
            'email_verified_at' => now(),
            'otp_login_enabled' => true,
        ]);

        return back()->with('thanh_cong', 'Đã tạo tài khoản mới thành công.');
    }

    public function capNhatNguoiDung(Request $request, int $id): RedirectResponse
    {
        $u = User::query()->findOrFail($id);

        $duLieu = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email,'.$u->id],
            'phone' => ['nullable', 'string', 'regex:/^(0|\+84)[0-9]{8,11}$/', 'unique:users,phone,'.$u->id],
            'password' => ['nullable', 'string', 'min:6', 'max:100'],
            'role' => ['required', 'in:customer,admin'],
            'gender' => ['nullable', 'in:male,female,other'],
            'date_of_birth' => ['nullable', 'date'],
            'status' => ['required', 'in:active,inactive,locked'],
        ], [
            'full_name.required' => 'Vui lòng nhập họ và tên.',
            'email.required' => 'Vui lòng nhập địa chỉ Gmail.',
            'email.email' => 'Địa chỉ Gmail không đúng định dạng.',
            'email.unique' => 'Địa chỉ Gmail này đã thuộc tài khoản khác.',
            'phone.regex' => 'Số điện thoại không đúng định dạng.',
            'phone.unique' => 'Số điện thoại này đã thuộc tài khoản khác.',
            'password.min' => 'Mật khẩu mới cần tối thiểu 6 ký tự.',
        ]);

        $laChinhMinh = (int) $u->id === (int) $request->user()->id;
        if ($laChinhMinh && ($duLieu['role'] !== 'admin' || $duLieu['status'] !== 'active')) {
            return back()->with('loi', 'Không thể tự hạ quyền quản trị hoặc tự khóa tài khoản đang đăng nhập.');
        }

        $payload = [
            'full_name' => trim((string) $duLieu['full_name']),
            'email' => mb_strtolower(trim((string) $duLieu['email'])),
            'phone' => ! empty($duLieu['phone']) ? trim((string) $duLieu['phone']) : null,
            'role' => (string) $duLieu['role'],
            'gender' => $duLieu['gender'] ?: null,
            'date_of_birth' => $duLieu['date_of_birth'] ?: null,
            'status' => (string) $duLieu['status'],
        ];

        if (! empty($duLieu['password'])) {
            $payload['password_hash'] = Hash::make((string) $duLieu['password']);
        }

        $u->update($payload);

        return back()->with('thanh_cong', "Đã cập nhật thông tin tài khoản {$u->full_name}.");
    }

    public function doiTrangThaiNguoiDung(Request $request, int $id): RedirectResponse
    {
        $u = User::query()->findOrFail($id);
        if ((int) $u->id === (int) $request->user()->id) {
            return back()->with('loi', 'Không thể tự khóa tài khoản đang đăng nhập.');
        }

        $status = $request->input('status', 'active');
        if (in_array($status, ['active', 'inactive', 'locked'], true)) {
            $u->update(['status' => $status]);
        }

        return back()->with('thanh_cong', "Đã cập nhật trạng thái tài khoản {$u->email}.");
    }

    public function xoaNguoiDung(Request $request, int $id): RedirectResponse
    {
        $u = User::query()->withCount('orders')->findOrFail($id);
        if ((int) $u->id === (int) $request->user()->id) {
            return back()->with('loi', 'Không thể xóa tài khoản quản trị đang đăng nhập.');
        }

        if ($u->orders_count > 0) {
            return back()->with('loi', "Khách hàng {$u->full_name} đã có {$u->orders_count} đơn hàng gắn lịch sử bảo hành IMEI. Vui lòng chọn Khóa tài khoản thay vì xóa.");
        }

        $email = $u->email;
        $u->delete();

        return back()->with('thanh_cong', "Đã xóa tài khoản {$email} khỏi hệ thống.");
    }

    public function banner(): View
    {
        $banners = BannerQuangCao::query()->orderBy('position')->orderBy('sort_order')->get();
        $emailLogs = EmailNotification::query()->orderByDesc('created_at')->limit(15)->get();

        return view('quan_tri.banner_email', [
            'banners' => $banners,
            'emailLogs' => $emailLogs,
        ]);
    }

    public function luuBanner(Request $request): RedirectResponse
    {
        $duLieu = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'subtitle' => ['nullable', 'string', 'max:300'],
            'image_url' => ['required', 'string', 'max:255'],
            'link_url' => ['nullable', 'string', 'max:255'],
            'position' => ['required', 'in:hero_slider,hero_side,promo_strip,category_banner'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        BannerQuangCao::query()->create(array_merge($duLieu, [
            'sort_order' => (int) ($duLieu['sort_order'] ?? 0),
            'is_active' => true,
        ]));

        $this->cacheService->xoaCacheBanner();

        return back()->with('thanh_cong', 'Đã thêm banner quảng cáo mới.');
    }

    public function doiTrangThaiBanner(int $id): RedirectResponse
    {
        $b = BannerQuangCao::query()->findOrFail($id);
        $b->update(['is_active' => ! $b->is_active]);
        $this->cacheService->xoaCacheBanner();

        return back()->with('thanh_cong', 'Đã cập nhật trạng thái banner.');
    }
}
