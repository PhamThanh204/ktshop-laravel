<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\EmailNotification;
use App\Models\ExportReceipt;
use App\Models\ExportReceiptImei;
use App\Models\ExportReceiptItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductImei;
use App\Models\ProductReview;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\DanhGiaService;
use Illuminate\Database\Seeder;

class DonHangDanhGiaSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $customers = User::query()->where('role', 'customer')->orderBy('id')->get();
        $khoChinh = Warehouse::query()->where('code', 'KHO_CHINH')->firstOrFail();

        // 1. Mã khuyến mãi đa dạng
        $couponsData = [
            ['code' => 'KTSHOP500', 'name' => 'Giảm ngay 500K đơn từ 8 triệu', 'description' => 'Áp dụng cho toàn bộ điện thoại chính hãng từ 8.000.000₫', 'discount_type' => 'fixed_amount', 'discount_value' => 500000, 'min_order_amount' => 8000000, 'max_discount_amount' => null, 'usage_limit' => 200, 'usage_limit_per_user' => 2],
            ['code' => 'SALE10', 'name' => 'Giảm 10% tối đa 1.5 triệu', 'description' => 'Ưu đãi Flash Sale cuối tuần áp dụng đơn từ 10 triệu', 'discount_type' => 'percentage', 'discount_value' => 10, 'min_order_amount' => 10000000, 'max_discount_amount' => 1500000, 'usage_limit' => 100, 'usage_limit_per_user' => 1],
            ['code' => 'NEWUSER200', 'name' => 'Chào bạn mới giảm 200K', 'description' => 'Dành cho khách hàng đặt đơn đầu tiên từ 3 triệu', 'discount_type' => 'fixed_amount', 'discount_value' => 200000, 'min_order_amount' => 3000000, 'max_discount_amount' => null, 'usage_limit' => 500, 'usage_limit_per_user' => 1],
            ['code' => 'FLAGSHIP1TR', 'name' => 'Đặc quyền Flagship giảm 1 Triệu', 'description' => 'Áp dụng đơn hàng cao cấp từ 25.000.000₫ trở lên', 'discount_type' => 'fixed_amount', 'discount_value' => 1000000, 'min_order_amount' => 25000000, 'max_discount_amount' => null, 'usage_limit' => 50, 'usage_limit_per_user' => 1],
        ];

        $coupons = [];
        foreach ($couponsData as $c) {
            $coupons[$c['code']] = Coupon::query()->updateOrCreate(
                ['code' => $c['code']],
                array_merge($c, [
                    'start_at' => now()->subDays(30),
                    'end_at' => now()->addDays(90),
                    'is_active' => true,
                    'created_by' => $admin->id,
                ])
            );
        }

        // 2. Đơn hàng mẫu + Xuất kho IMEI + Kích hoạt bảo hành điện tử (idempotent)
        if (! Order::query()->where('order_code', 'KT261201A01')->exists()) {
            $mauDonHang = [
                ['code' => 'KT261201A01', 'cust_idx' => 0, 'skus' => ['IP16PM-256-TSM'], 'coupon' => 'FLAGSHIP1TR', 'method' => 'payos', 'status' => 'delivered', 'pay_status' => 'paid', 'days_ago' => 12],
                ['code' => 'KT261203B02', 'cust_idx' => 1, 'skus' => ['S25U-12-256-XT'], 'coupon' => 'KTSHOP500', 'method' => 'payos', 'status' => 'delivered', 'pay_status' => 'paid', 'days_ago' => 9],
                ['code' => 'KT261205C03', 'cust_idx' => 2, 'skus' => ['XM14U-16-512-DD'], 'coupon' => 'SALE10', 'method' => 'cod', 'status' => 'delivered', 'pay_status' => 'paid', 'days_ago' => 7],
                ['code' => 'KT261207D04', 'cust_idx' => 3, 'skus' => ['RN14P-8-256-TOH', 'A55-8-128-XB'], 'coupon' => 'KTSHOP500', 'method' => 'payos', 'status' => 'delivered', 'pay_status' => 'paid', 'days_ago' => 5],
                ['code' => 'KT261209E05', 'cust_idx' => 0, 'skus' => ['OPFX8P-16-512-T'], 'coupon' => null, 'method' => 'payos', 'status' => 'delivered', 'pay_status' => 'paid', 'days_ago' => 3],
                ['code' => 'KT261210F06', 'cust_idx' => 1, 'skus' => ['IP16-128-XLL'], 'coupon' => 'KTSHOP500', 'method' => 'payos', 'status' => 'shipping', 'pay_status' => 'paid', 'days_ago' => 2],
                ['code' => 'KT261211G07', 'cust_idx' => 2, 'skus' => ['ROG9P-16-512-DP'], 'coupon' => null, 'method' => 'payos', 'status' => 'confirmed', 'pay_status' => 'paid', 'days_ago' => 1],
                ['code' => 'KT261211H08', 'cust_idx' => 3, 'skus' => ['VX200P-16-512-X'], 'coupon' => null, 'method' => 'cod', 'status' => 'pending', 'pay_status' => 'unpaid', 'days_ago' => 0],
            ];

            foreach ($mauDonHang as $idx => $d) {
                $cust = $customers[$d['cust_idx'] % $customers->count()];
                $addr = $cust->addresses()->first();
                $orderedAt = now()->subDays($d['days_ago'])->subHours(2);

                $variants = ProductVariant::query()->with('product')->whereIn('sku', $d['skus'])->get();
                $subtotal = (float) $variants->sum('sale_price');
                $coupon = $d['coupon'] ? ($coupons[$d['coupon']] ?? null) : null;
                $discount = 0.0;
                if ($coupon !== null) {
                    $discount = $coupon->discount_type === 'fixed_amount'
                        ? (float) $coupon->discount_value
                        : min((float) ($coupon->max_discount_amount ?? 1500000), round($subtotal * ((float) $coupon->discount_value / 100), 0));
                }
                $total = max(0.0, $subtotal - $discount);

                $order = Order::query()->create([
                    'order_code' => $d['code'],
                    'user_id' => $cust->id,
                    'coupon_id' => $coupon?->id,
                    'recipient_name' => $cust->full_name,
                    'recipient_phone' => $cust->phone ?? '0900000002',
                    'shipping_address' => $addr ? $addr->diaChiDayDu() : '68 Nguyễn Huệ, Quận 1, TP. Hồ Chí Minh',
                    'note' => 'Giao giờ hành chính, gọi trước 15 phút',
                    'subtotal' => $subtotal,
                    'discount_amount' => $discount,
                    'shipping_fee' => 0,
                    'total_amount' => $total,
                    'order_status' => $d['status'],
                    'payment_method' => $d['method'],
                    'payment_status' => $d['pay_status'],
                    'ordered_at' => $orderedAt,
                    'confirmed_at' => in_array($d['status'], ['confirmed', 'packing', 'shipping', 'delivered'], true) ? $orderedAt->copy()->addMinutes(20) : null,
                    'shipped_at' => in_array($d['status'], ['shipping', 'delivered'], true) ? $orderedAt->copy()->addHours(4) : null,
                    'delivered_at' => $d['status'] === 'delivered' ? $orderedAt->copy()->addDay() : null,
                ]);

                $createdOrderItems = [];
                foreach ($variants as $v) {
                    $createdOrderItems[] = OrderItem::query()->create([
                        'order_id' => $order->id,
                        'variant_id' => $v->id,
                        'product_name' => $v->product->name,
                        'variant_name' => $v->variant_name,
                        'sku' => $v->sku,
                        'quantity' => 1,
                        'unit_price' => $v->sale_price,
                        'unit_cost' => $v->cost_price,
                        'line_total' => $v->sale_price,
                    ]);
                }

                if ($coupon !== null && $discount > 0) {
                    CouponUsage::query()->create([
                        'coupon_id' => $coupon->id,
                        'user_id' => $cust->id,
                        'order_id' => $order->id,
                        'discount_amount' => $discount,
                        'used_at' => $orderedAt,
                    ]);
                    $coupon->increment('used_count');
                }

                Payment::query()->create([
                    'order_id' => $order->id,
                    'transaction_code' => $d['pay_status'] === 'paid' ? 'TX_'.$d['code'] : null,
                    'payos_order_code' => $d['method'] === 'payos' ? (1765000000 + $idx * 111) : null,
                    'payos_payment_link_id' => $d['method'] === 'payos' ? 'LINK_'.$d['code'] : null,
                    'checkout_url' => url("/thanh-toan/payos/{$d['code']}"),
                    'payment_method' => $d['method'],
                    'amount' => $total,
                    'status' => $d['pay_status'] === 'paid' ? 'success' : 'pending',
                    'webhook_verified' => $d['method'] === 'payos' && $d['pay_status'] === 'paid',
                    'paid_at' => $d['pay_status'] === 'paid' ? $orderedAt->copy()->addMinutes(5) : null,
                ]);

                OrderStatusHistory::query()->create([
                    'order_id' => $order->id,
                    'old_status' => null,
                    'new_status' => 'pending',
                    'note' => 'Khách hàng đặt đơn thành công.',
                    'changed_by' => $cust->id,
                    'created_at' => $orderedAt,
                ]);

                if ($d['status'] !== 'pending') {
                    OrderStatusHistory::query()->create([
                        'order_id' => $order->id,
                        'old_status' => 'pending',
                        'new_status' => $d['status'],
                        'note' => 'Đơn hàng đã được xử lý và cập nhật trạng thái.',
                        'changed_by' => $admin->id,
                        'created_at' => $orderedAt->copy()->addHours(2),
                    ]);
                }

                // Tạo phiếu xuất kho & gắn IMEI thật kích hoạt bảo hành cho đơn đang giao / đã giao
                if (in_array($d['status'], ['shipping', 'delivered'], true)) {
                    $expReceipt = ExportReceipt::query()->create([
                        'receipt_code' => 'PX2612'.str_pad((string) ($idx + 1), 4, '0', STR_PAD_LEFT),
                        'warehouse_id' => $khoChinh->id,
                        'order_id' => $order->id,
                        'export_type' => 'sale',
                        'created_by' => $admin->id,
                        'export_date' => $orderedAt->copy()->addHours(3),
                        'total_quantity' => count($createdOrderItems),
                        'total_amount' => $subtotal,
                        'status' => 'completed',
                        'note' => "Xuất kho gắn IMEI cho đơn {$order->order_code}",
                    ]);

                    foreach ($createdOrderItems as $oi) {
                        $imei = ProductImei::query()
                            ->where('variant_id', $oi->variant_id)
                            ->where('warehouse_id', $khoChinh->id)
                            ->where('status', 'in_stock')
                            ->first();

                        if ($imei !== null) {
                            $expItem = ExportReceiptItem::query()->create([
                                'export_receipt_id' => $expReceipt->id,
                                'variant_id' => $oi->variant_id,
                                'order_item_id' => $oi->id,
                                'quantity' => 1,
                                'unit_price' => $oi->unit_price,
                                'line_total' => $oi->line_total,
                            ]);

                            ExportReceiptImei::query()->create([
                                'export_receipt_item_id' => $expItem->id,
                                'imei_id' => $imei->id,
                            ]);

                            $months = (int) ($oi->variant?->product?->warranty_months ?? 12);
                            $start = $orderedAt->copy()->toDateString();
                            $end = $orderedAt->copy()->addMonths($months)->toDateString();

                            $imei->update([
                                'status' => 'sold',
                                'warranty_start_date' => $start,
                                'warranty_end_date' => $end,
                            ]);

                            ProductVariant::query()
                                ->where('id', $oi->variant_id)
                                ->where('stock_quantity', '>', 0)
                                ->decrement('stock_quantity');
                        }
                    }
                }

                EmailNotification::query()->create([
                    'user_id' => $cust->id,
                    'order_id' => $order->id,
                    'recipient_email' => $cust->email,
                    'template_type' => $d['pay_status'] === 'paid' ? 'order_paid' : 'order_confirmed',
                    'subject' => "[KT Shop] Đơn hàng {$order->order_code}",
                    'body_preview' => "Cảm ơn {$cust->full_name} đã mua sắm tại KT Shop.",
                    'status' => 'sent',
                    'sent_at' => $orderedAt,
                ]);
            }
        }

        // 3. Đánh giá khách hàng chân thực Tiếng Việt + phản hồi từ KT Shop
        if (ProductReview::query()->count() === 0) {
            $danhGiaService = app(DanhGiaService::class);
            $reviewsSeed = [
                ['slug' => 'iphone-16-pro-max', 'u' => 0, 'star' => 5, 'title' => 'Titan Sa Mạc quá sang, giao nhanh 2 tiếng!', 'comment' => 'Mình nhận máy nguyên seal VN/A, kiểm tra số IMEI trên trang bảo hành KT Shop khớp 100%. Màn hình 6.9 inch viền siêu mỏng, pin dùng cả ngày thoải mái.', 'reply' => 'KT Shop cảm ơn anh Minh Khang đã tin tưởng mua iPhone 16 Pro Max. Chúc anh trải nghiệm tuyệt vời, cần hỗ trợ kỹ thuật anh cứ gọi 1800.1060 nhé!'],
                ['slug' => 'iphone-16-pro-max', 'u' => 1, 'star' => 5, 'title' => 'Camera 48MP quay video cực mượt', 'comment' => 'Nút Camera Control bấm chụp rất tiện, thanh toán QR payOS xác nhận tức thì trong 3 giây. Rất hài lòng với cách đóng gói cẩn thận của shop.', 'reply' => 'Cảm ơn chị Thu Thảo đã đánh giá 5 sao cho KT Shop ạ!'],
                ['slug' => 'samsung-galaxy-s25-ultra-5g', 'u' => 1, 'star' => 5, 'title' => 'Galaxy AI và bút S-Pen quá đỉnh', 'comment' => 'Khung titan năm nay cầm đỡ cấn tay hẳn, màn hình chống chói ra nắng nhìn cực rõ. Zoom 200MP chụp cực nét, nhân viên tư vấn nhiệt tình.', 'reply' => 'Cảm ơn chị đã chọn Galaxy S25 Ultra tại KT Shop. Bảo hành điện tử theo IMEI của chị đã được kích hoạt đủ 12 tháng ạ!'],
                ['slug' => 'samsung-galaxy-s25-ultra-5g', 'u' => 2, 'star' => 5, 'title' => 'Hiệu năng Snapdragon 8 Elite mát máy', 'comment' => 'Chơi Genshin max setting mượt không tụt khung hình. Giá mua áp mã KTSHOP500 rẻ hơn nhiều nơi khác.', 'reply' => null],
                ['slug' => 'xiaomi-14-ultra-5g', 'u' => 2, 'star' => 5, 'title' => 'Chụp ảnh Leica màu rất điện ảnh', 'comment' => 'Thích nhất cụm camera Leica cảm biến 1 inch, chụp đêm sáng rõ tự nhiên. Bảo hành chính hãng 24 tháng quá yên tâm.', 'reply' => 'KT Shop rất vui vì anh Hoàng hài lòng với siêu phẩm Leica Xiaomi 14 Ultra!'],
                ['slug' => 'xiaomi-redmi-note-14-pro-5g', 'u' => 3, 'star' => 5, 'title' => 'Tầm giá 8 triệu mà có IP68 + 200MP', 'comment' => 'Màu Tím Oải Hương ngoài đời cực đẹp, màn hình 1.5K sắc nét, pin 5110mAh dùng gần 2 ngày mới sạc.', 'reply' => 'Cảm ơn chị Ngọc Linh đã ủng hộ KT Shop!'],
                ['slug' => 'oppo-find-x8-pro-5g', 'u' => 0, 'star' => 5, 'title' => 'Pin 5910mAh trâu thật sự, chụp chân dung đẹp', 'comment' => 'Hai ống kính tele Hasselblad chụp chân dung xóa phông tách chủ thể rất tự nhiên, sạc 80W nhanh vèo vèo.', 'reply' => null],
                ['slug' => 'samsung-galaxy-z-fold6-5g', 'u' => 1, 'star' => 5, 'title' => 'Mở màn hình làm việc cực tiện', 'comment' => 'Máy nhẹ hơn hẳn đời trước, nếp gấp mờ, đa nhiệm chia đôi cửa sổ làm việc trên đường rất thích.', 'reply' => 'Cảm ơn chị đã tin chọn siêu phẩm gập Z Fold6 tại KT Shop!'],
                ['slug' => 'asus-rog-phone-9-pro-5g', 'u' => 2, 'star' => 5, 'title' => 'Chiến game 185Hz không có đối thủ', 'comment' => 'Phím AirTrigger nhạy, tản nhiệt rất tốt chơi liên tục 3 tiếng chỉ hơi ấm. Giao hàng nguyên hộp chuẩn IMEI.', 'reply' => null],
                ['slug' => 'iphone-16', 'u' => 3, 'star' => 4, 'title' => 'Màu Xanh Lưu Ly rất nổi bật', 'comment' => 'Máy nhỏ gọn dễ cầm một tay, chip A18 mượt mà. Trừ nhẹ 1 sao vì màn hình vẫn 60Hz nhưng tổng thể rất hài lòng.', 'reply' => 'Cảm ơn góp ý chân thành của chị Linh! Nếu cần trải nghiệm 120Hz ProMotion chị có thể tham khảo thêm dòng 16 Pro Max nhé ạ.'],
                ['slug' => 'vivo-x200-pro-5g', 'u' => 0, 'star' => 5, 'title' => 'Camera Tele 200MP ZEISS quá ấn tượng', 'comment' => 'Đi concert ngồi xa vẫn chụp rõ ca sĩ, pin 6000mAh dùng thoải mái cả ngày quay phim chụp hình.', 'reply' => null],
                ['slug' => 'samsung-galaxy-a55-5g', 'u' => 3, 'star' => 5, 'title' => 'Đẹp, bền, mượt trong phân khúc dưới 9 triệu', 'comment' => 'Mua tặng mẹ máy Xanh Băng rất vừa ý, loa to, màn đẹp, pin khỏe.', 'reply' => 'KT Shop chúc gia đình chị luôn nhiều sức khỏe ạ!'],
                ['slug' => 'realme-gt-6-5g', 'u' => 2, 'star' => 5, 'title' => 'Sạc 120W quá nhanh, màn sáng rõ', 'comment' => 'Cắm sạc 10 phút lên 50% pin, chiến Liên Quân 120fps ổn định không drop.', 'reply' => null],
                ['slug' => 'honor-magic-v3-5g', 'u' => 1, 'star' => 5, 'title' => 'Siêu mỏng như điện thoại thanh bình thường', 'comment' => 'Gập lại cầm gọn tay đáng kinh ngạc, pin 5150mAh dùng lâu hơn mong đợi.', 'reply' => null],
            ];

            foreach ($reviewsSeed as $r) {
                $product = Product::query()->where('slug', $r['slug'])->with('defaultVariant')->first();
                if ($product === null) {
                    continue;
                }
                $u = $customers[$r['u'] % $customers->count()];

                ProductReview::query()->create([
                    'product_id' => $product->id,
                    'variant_id' => $product->defaultVariant?->id,
                    'user_id' => $u->id,
                    'rating' => $r['star'],
                    'title' => $r['title'],
                    'comment' => $r['comment'],
                    'is_verified_purchase' => true,
                    'status' => 'approved',
                    'admin_reply' => $r['reply'],
                    'replied_at' => $r['reply'] ? now()->subHours(6) : null,
                ]);

                $danhGiaService->capNhatThongKeDanhGiaSanPham((int) $product->id);
            }
        }
    }
}
