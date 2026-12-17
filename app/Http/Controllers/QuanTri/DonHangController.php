<?php

declare(strict_types=1);

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Mail\ChungNhanBaoHanhMail;
use App\Repositories\DonHangRepository;
use App\Services\XacThucOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DonHangController extends Controller
{
    public function __construct(
        private readonly DonHangRepository $donHangRepo,
        private readonly XacThucOtpService $otpService,
    ) {}

    public function index(Request $request): View
    {
        $donHang = $this->donHangRepo->layDanhSachQuanTri($request->query(), 15);

        return view('quan_tri.don_hang.index', [
            'donHang' => $donHang,
            'boLoc' => $request->query(),
        ]);
    }

    public function chiTiet(int $id): View
    {
        $order = $this->donHangRepo->layChiTietTheoId($id);
        if ($order === null) {
            abort(404, 'Không tìm thấy đơn hàng.');
        }

        return view('quan_tri.don_hang.chi_tiet', ['order' => $order]);
    }

    /**
     * POST /quan-tri/don-hang/{id}/gui-lai-email
     * Gửi lại email xác nhận đơn hàng / thanh toán, và nếu đơn đã có IMEI xuất kho thì gửi kèm chứng nhận bảo hành điện tử.
     */
    public function guiLaiEmail(int $id): RedirectResponse
    {
        $order = $this->donHangRepo->layChiTietTheoId($id);
        if ($order === null) {
            abort(404, 'Không tìm thấy đơn hàng.');
        }

        $emailKhach = trim((string) ($order->user?->email ?? ''));
        if ($emailKhach === '') {
            return back()->with('loi', 'Đơn hàng này không gắn với địa chỉ email khách hàng hợp lệ.');
        }

        $loaiEmailDon = $order->payment_status === 'paid' ? 'order_paid' : 'order_confirmed';
        $daGuiDon = $this->otpService->guiEmailXacNhanDonHang($order, $loaiEmailDon);

        $coImeiXuat = (new ChungNhanBaoHanhMail($order))->danhSachThietBi() !== [];
        $daGuiBaoHanh = false;
        if ($coImeiXuat) {
            $daGuiBaoHanh = $this->otpService->guiEmailChungNhanBaoHanh($order);
        }

        if ($daGuiDon && $coImeiXuat && $daGuiBaoHanh) {
            return back()->with(
                'thanh_cong',
                "Đã gửi lại Email đơn hàng #{$order->order_code} và Email chứng nhận bảo hành điện tử IMEI tới {$emailKhach}."
            );
        }

        if ($daGuiDon && ! $coImeiXuat) {
            return back()->with(
                'thanh_cong',
                "Đã gửi lại Email xác nhận đơn hàng #{$order->order_code} tới {$emailKhach} (đơn chưa xuất kho IMEI nên chưa gửi chứng nhận bảo hành)."
            );
        }

        if ($daGuiDon && $coImeiXuat && ! $daGuiBaoHanh) {
            return back()->with(
                'loi',
                "Đã gửi Email đơn hàng #{$order->order_code}, nhưng không thể gửi Email chứng nhận bảo hành tới {$emailKhach}. Vui lòng kiểm tra cấu hình SMTP và nhật ký email."
            );
        }

        return back()->with(
            'loi',
            "Không thể gửi lại Email cho đơn hàng #{$order->order_code} tới {$emailKhach}. Vui lòng kiểm tra cấu hình SMTP trong .env."
        );
    }
}
