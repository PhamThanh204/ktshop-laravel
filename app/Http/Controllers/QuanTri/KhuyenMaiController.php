<?php

declare(strict_types=1);

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KhuyenMaiController extends Controller
{
    public function index(): View
    {
        $khuyenMai = Coupon::query()->orderByDesc('id')->paginate(15);

        return view('quan_tri.khuyen_mai', ['khuyenMai' => $khuyenMai]);
    }

    public function luu(Request $request): RedirectResponse
    {
        $duLieu = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:coupons,code'],
            'name' => ['required', 'string', 'max:150'],
            'discount_type' => ['required', 'in:percentage,fixed_amount'],
            'discount_value' => ['required', 'numeric', 'gt:0'],
            'min_order_amount' => ['required', 'numeric', 'min:0'],
            'max_discount_amount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'usage_limit_per_user' => ['required', 'integer', 'min:1'],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after_or_equal:start_at'],
        ], [
            'code.unique' => 'Mã khuyến mãi này đã tồn tại.',
            'end_at.after_or_equal' => 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.',
        ]);

        Coupon::query()->create(array_merge($duLieu, [
            'code' => mb_strtoupper(trim($duLieu['code'])),
            'is_active' => $request->boolean('is_active', true),
            'created_by' => $request->user()->id,
        ]));

        return back()->with('thanh_cong', 'Đã tạo mã khuyến mãi mới.');
    }

    public function doiTrangThai(int $id): RedirectResponse
    {
        $coupon = Coupon::query()->findOrFail($id);
        $coupon->update(['is_active' => ! $coupon->is_active]);

        return back()->with('thanh_cong', "Đã cập nhật trạng thái mã {$coupon->code}.");
    }
}
