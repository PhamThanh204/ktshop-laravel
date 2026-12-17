<?php

declare(strict_types=1);

use App\Http\Middleware\KiemTraQuyenQuanTri;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Validation\ValidationException;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'quan_tri' => KiemTraQuyenQuanTri::class,
        ]);

        // Cho phép /api/v1/* dùng chung phiên đăng nhập web + CSRF token với giao diện Blade
        $middleware->api(prepend: [
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            ShareErrorsFromSession::class,
            ValidateCsrfToken::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'api/v1/webhook/payos',
        ]);

        $middleware->redirectGuestsTo(static fn (Request $request): string => '/dang-nhap');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            static fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(static function (ValidationException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return response()->json([
                'thanh_cong' => false,
                'ma_trang_thai' => 422,
                'thong_bao' => $e->validator->errors()->first() ?: 'Dữ liệu đầu vào không hợp lệ.',
                'du_lieu' => null,
                'phan_trang' => null,
                'loi' => $e->errors(),
            ], 422);
        });

        $exceptions->render(static function (AuthenticationException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return response()->json([
                'thanh_cong' => false,
                'ma_trang_thai' => 401,
                'thong_bao' => 'Vui lòng đăng nhập để thực hiện thao tác này.',
                'du_lieu' => null,
                'phan_trang' => null,
                'loi' => ['xac_thuc' => ['Chưa đăng nhập hoặc phiên đã hết hạn.']],
            ], 401);
        });

        $exceptions->render(static function (AccessDeniedHttpException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return response()->json([
                'thanh_cong' => false,
                'ma_trang_thai' => 403,
                'thong_bao' => $e->getMessage() ?: 'Bạn không có quyền truy cập chức năng này.',
                'du_lieu' => null,
                'phan_trang' => null,
                'loi' => null,
            ], 403);
        });

        $exceptions->render(static function (NotFoundHttpException|ModelNotFoundException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return response()->json([
                'thanh_cong' => false,
                'ma_trang_thai' => 404,
                'thong_bao' => 'Không tìm thấy dữ liệu yêu cầu.',
                'du_lieu' => null,
                'phan_trang' => null,
                'loi' => null,
            ], 404);
        });

        $exceptions->render(static function (\Throwable $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;
            $message = ($status < 500 || config('app.debug'))
                ? ($e->getMessage() ?: 'Đã xảy ra lỗi trong quá trình xử lý.')
                : 'Hệ thống đang bận, vui lòng thử lại sau.';

            return response()->json([
                'thanh_cong' => false,
                'ma_trang_thai' => $status,
                'thong_bao' => $message,
                'du_lieu' => null,
                'phan_trang' => null,
                'loi' => config('app.debug') ? ['chi_tiet' => $e->getMessage()] : null,
            ], $status);
        });
    })->create();
