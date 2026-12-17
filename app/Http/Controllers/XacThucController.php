<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Repositories\SoSanhRepository;
use App\Services\GioHangService;
use App\Services\YeuThichVaGoiYService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class XacThucController extends Controller
{
    public function __construct(
        private readonly YeuThichVaGoiYService $yeuThichGoiYService,
        private readonly SoSanhRepository $soSanhRepo,
        private readonly GioHangService $gioHangService,
    ) {}

    public function formDangNhap(): View
    {
        return view('xac_thuc.dang_nhap', [
            'cheDoGiaLap' => (bool) config('ktshop.che_do_gia_lap', false),
        ]);
    }

    public function dangNhapMatKhau(Request $request): RedirectResponse
    {
        $duLieu = $request->validate([
            'email' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Vui lòng nhập email hoặc số điện thoại.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        $dinhDanh = trim((string) $duLieu['email']);
        $user = User::query()
            ->where('email', mb_strtolower($dinhDanh))
            ->orWhere('phone', $dinhDanh)
            ->first();

        if ($user === null || ! Hash::check((string) $duLieu['password'], (string) $user->password_hash)) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Email/Số điện thoại hoặc mật khẩu không chính xác.']);
        }

        if ($user->status !== 'active') {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Tài khoản đã bị khóa hoặc chưa kích hoạt. Vui lòng liên hệ hỗ trợ KT Shop.']);
        }

        $sessionId = $request->hasSession() ? $request->session()->getId() : '';
        $this->yeuThichGoiYService->gopKhiDangNhap($user, $request);
        if ($sessionId !== '') {
            $this->soSanhRepo->layHoacTaoPhienSoSanh((int) $user->id, $sessionId);
        }
        $this->gioHangService->layGioHang($user);

        $user->update(['last_login_at' => now()]);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended($user->laQuanTri() ? '/quan-tri' : '/')
            ->with('thanh_cong', "Chào mừng {$user->full_name} quay trở lại KT Shop.");
    }

    public function formDangKy(): View
    {
        return view('xac_thuc.dang_ky', [
            'cheDoGiaLap' => (bool) config('ktshop.che_do_gia_lap', true),
        ]);
    }

    public function formQuenMatKhau(): View
    {
        return view('xac_thuc.quen_mat_khau', [
            'cheDoGiaLap' => (bool) config('ktshop.che_do_gia_lap', true),
        ]);
    }

    public function dangXuat(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('thanh_cong', 'Bạn đã đăng xuất khỏi hệ thống.');
    }
}
