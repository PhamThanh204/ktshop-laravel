<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class KiemTraQuyenQuanTri
{
    /**
     * Chỉ cho phép tài khoản có vai trò admin và đang hoạt động truy cập.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'thanh_cong' => false,
                    'ma_trang_thai' => 401,
                    'thong_bao' => 'Vui lòng đăng nhập tài khoản quản trị viên.',
                    'du_lieu' => null,
                    'phan_trang' => null,
                    'loi' => null,
                ], 401);
            }

            return redirect('/dang-nhap')->with('loi', 'Vui lòng đăng nhập tài khoản quản trị.');
        }

        if (! $user->laQuanTri()) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'thanh_cong' => false,
                    'ma_trang_thai' => 403,
                    'thong_bao' => 'Bạn không có quyền truy cập khu vực quản trị KT Shop.',
                    'du_lieu' => null,
                    'phan_trang' => null,
                    'loi' => null,
                ], 403);
            }

            abort(403, 'Bạn không có quyền truy cập khu vực quản trị KT Shop.');
        }

        return $next($request);
    }
}
