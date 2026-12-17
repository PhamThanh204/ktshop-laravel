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
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    public function __construct(
        private readonly YeuThichVaGoiYService $yeuThichGoiYService,
        private readonly SoSanhRepository $soSanhRepo,
        private readonly GioHangService $gioHangService,
    ) {}

    /**
     * GET /dang-nhap/google — Chuyển hướng sang trang xác thực OAuth 2.0 của Google.
     */
    public function chuyenHuongGoogle(Request $request): RedirectResponse
    {
        if (! $this->daCauHinhGoogleThat()) {
            return redirect('/dang-nhap')->with(
                'loi',
                'Tính năng đăng nhập bằng Google hiện chưa được cấu hình khóa ứng dụng (GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET). Vui lòng đăng nhập bằng Email và mật khẩu.'
            );
        }

        // Nếu đang mở qua link alias Vercel (vd: ktshop-git-main-*.vercel.app) khác với host của GOOGLE_REDIRECT_URI,
        // chuyển sang đúng domain chính trước khi khởi tạo Socialite để cookie state khớp với callback của Google.
        $redirectUri = trim((string) config('services.google.redirect', ''));
        $targetHost = (string) parse_url($redirectUri, PHP_URL_HOST);
        $targetScheme = (string) (parse_url($redirectUri, PHP_URL_SCHEME) ?: 'https');
        $currentHost = $request->getHost();
        if (
            $targetHost !== ''
            && strcasecmp($targetHost, $currentHost) !== 0
            && str_ends_with(strtolower($currentHost), '.vercel.app')
            && str_ends_with(strtolower($targetHost), '.vercel.app')
        ) {
            return redirect()->away("{$targetScheme}://{$targetHost}/dang-nhap/google");
        }

        try {
            return Socialite::driver('google')->redirect();
        } catch (\Throwable $e) {
            Log::warning('Không thể khởi tạo phiên đăng nhập Google OAuth.', ['error' => $e->getMessage()]);

            return redirect('/dang-nhap')->with(
                'loi',
                'Không thể kết nối đến dịch vụ đăng nhập Google vào lúc này. Vui lòng thử lại sau hoặc dùng mật khẩu.'
            );
        }
    }

    /**
     * GET /dang-nhap/google/callback — Xử lý kết quả trả về từ Google OAuth 2.0.
     */
    public function xuLyCallbackGoogle(Request $request): RedirectResponse
    {
        if (! $this->daCauHinhGoogleThat()) {
            return redirect('/dang-nhap')->with(
                'loi',
                'Tính năng đăng nhập bằng Google hiện chưa được cấu hình khóa ứng dụng. Vui lòng đăng nhập bằng Email và mật khẩu.'
            );
        }

        if ($request->filled('error')) {
            return redirect('/dang-nhap')->with(
                'loi',
                'Bạn đã hủy quá trình đăng nhập bằng Google. Vui lòng thử lại hoặc đăng nhập bằng mật khẩu.'
            );
        }

        try {
            $googleUser = Socialite::driver('google')->user();
            $googleId = mb_substr(trim((string) $googleUser->getId()), 0, 100);
            $email = mb_strtolower(mb_substr(trim((string) $googleUser->getEmail()), 0, 150));
            $fullName = mb_substr(trim((string) ($googleUser->getName() ?: $googleUser->getNickname() ?: 'Khách hàng KT Shop')), 0, 150);
            $avatarUrl = trim((string) ($googleUser->getAvatar() ?? ''));
            $avatarSach = $avatarUrl !== '' ? mb_substr($avatarUrl, 0, 255) : null;

            if ($googleId === '' || $email === '') {
                return redirect('/dang-nhap')->with(
                    'loi',
                    'Không thể lấy đầy đủ thông tin tài khoản từ Google. Vui lòng thử lại.'
                );
            }

            // (a) Tìm tài khoản đã gắn google_id
            $user = User::query()->where('google_id', $googleId)->first();

            if ($user !== null) {
                if ($user->status !== 'active') {
                    return redirect('/dang-nhap')->with(
                        'loi',
                        'Tài khoản của bạn đang bị khóa hoặc chưa kích hoạt. Vui lòng liên hệ hỗ trợ KT Shop.'
                    );
                }

                $capNhat = [
                    'last_login_at' => now(),
                ];
                if ($user->email_verified_at === null) {
                    $capNhat['email_verified_at'] = now();
                }
                if (empty($user->avatar_url) && $avatarSach !== null) {
                    $capNhat['avatar_url'] = $avatarSach;
                }
                $user->update($capNhat);
            } else {
                // (b) Tìm theo email đã đăng ký trước đó để liên kết google_id
                $user = User::query()->where('email', $email)->first();

                if ($user !== null) {
                    if ($user->status !== 'active') {
                        return redirect('/dang-nhap')->with(
                            'loi',
                            'Tài khoản gắn với email này đang bị khóa hoặc chưa kích hoạt. Vui lòng liên hệ hỗ trợ KT Shop.'
                        );
                    }

                    $capNhat = [
                        'google_id' => $googleId,
                        'email_verified_at' => $user->email_verified_at ?? now(),
                        'last_login_at' => now(),
                    ];
                    if (empty($user->avatar_url) && $avatarSach !== null) {
                        $capNhat['avatar_url'] = $avatarSach;
                    }
                    $user->update($capNhat);
                } else {
                    // (c) Tạo tài khoản khách hàng mới hoàn toàn từ Google
                    $user = User::query()->create([
                        'role' => 'customer',
                        'full_name' => $fullName,
                        'email' => $email,
                        'google_id' => $googleId,
                        'avatar_url' => $avatarSach,
                        'password_hash' => Hash::make(Str::random(40)),
                        'status' => 'active',
                        'email_verified_at' => now(),
                        'otp_login_enabled' => false,
                        'last_login_at' => now(),
                    ]);
                }
            }

            // Hợp nhất yêu thích, lịch sử xem, danh sách so sánh & giỏ hàng trước khi tái tạo session ID
            $sessionId = $request->hasSession() ? $request->session()->getId() : '';
            $this->yeuThichGoiYService->gopKhiDangNhap($user, $request);
            if ($sessionId !== '') {
                $this->soSanhRepo->layHoacTaoPhienSoSanh((int) $user->id, $sessionId);
            }
            $this->gioHangService->layGioHang($user);

            Auth::login($user);
            $request->session()->regenerate();

            return redirect()->intended($user->laQuanTri() ? '/quan-tri' : '/')
                ->with('thanh_cong', "Chào mừng {$user->full_name} đăng nhập KT Shop bằng Google thành công.");
        } catch (\Throwable $e) {
            Log::warning('Lỗi xử lý Google OAuth callback.', ['error' => $e->getMessage()]);

            return redirect('/dang-nhap')->with(
                'loi',
                'Đăng nhập bằng Google không thành công hoặc đã bị hủy. Vui lòng thử lại hoặc đăng nhập bằng mật khẩu.'
            );
        }
    }

    /**
     * Kiểm tra khóa Google OAuth đã được khai báo giá trị thật hay chưa (chặn giá trị rỗng hoặc giữ chỗ).
     */
    private function daCauHinhGoogleThat(): bool
    {
        $clientId = trim((string) config('services.google.client_id', ''));
        $clientSecret = trim((string) config('services.google.client_secret', ''));

        if ($clientId === '' || $clientSecret === '') {
            return false;
        }

        $giuCho = [
            'nhap_google_client_id_cua_ban',
            'nhap_google_client_secret_cua_ban',
            'your_google_client_id',
            'your_google_client_secret',
            'google_client_id',
            'google_client_secret',
        ];

        return ! in_array(mb_strtolower($clientId), $giuCho, true)
            && ! in_array(mb_strtolower($clientSecret), $giuCho, true);
    }
}
