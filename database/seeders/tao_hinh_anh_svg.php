<?php

declare(strict_types=1);

/**
 * Script tạo toàn bộ hình ảnh SVG sắc nét cho KT Shop (0 ảnh 404).
 * Chạy trực tiếp bằng PHP CLI hoặc gọi tự động trong Seeder.
 */
final class TaoBoHinhAnhSvg
{
    public static function thucThi(string $publicRoot): void
    {
        $dirs = [
            $publicRoot.'/hinh_anh/banner',
            $publicRoot.'/hinh_anh/thuong_hieu',
            $publicRoot.'/hinh_anh/san_pham',
            $publicRoot.'/hinh_anh/bieu_tuong',
        ];

        foreach ($dirs as $d) {
            if (! is_dir($d)) {
                mkdir($d, 0777, true);
            }
        }

        self::taoBieuTuong($publicRoot.'/hinh_anh/bieu_tuong');
        self::taoLogoThuongHieu($publicRoot.'/hinh_anh/thuong_hieu');
        self::taoBannerQuangCao($publicRoot.'/hinh_anh/banner');
        self::taoAnhSanPham($publicRoot.'/hinh_anh/san_pham');
    }

    private static function taoBieuTuong(string $dir): void
    {
        // Logo KT Shop chuẩn bán lẻ công nghệ
        $logo = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 220 56" fill="none">
  <rect x="2" y="4" width="48" height="48" rx="12" fill="#111827"/>
  <rect x="13" y="11" width="26" height="34" rx="5" fill="#FFD400"/>
  <rect x="16" y="15" width="20" height="24" rx="2" fill="#111827"/>
  <circle cx="26" cy="42" r="1.8" fill="#111827"/>
  <path d="M21 27L25 31L32 22" stroke="#FFD400" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
  <text x="60" y="33" font-family="Segoe UI, Arial, sans-serif" font-weight="900" font-size="26" fill="#111827" letter-spacing="-0.5">KT<tspan fill="#D70018">SHOP</tspan></text>
  <text x="61" y="47" font-family="Segoe UI, Arial, sans-serif" font-weight="700" font-size="10" fill="#374151" letter-spacing="1.2">CHÍNH HÃNG • IMEI CHUẨN</text>
</svg>
SVG;
        file_put_contents($dir.'/logo-ktshop.svg', $logo);

        // Avatar mặc định
        $avatar = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 96 96" fill="none">
  <circle cx="48" cy="48" r="48" fill="#FEF3C7"/>
  <circle cx="48" cy="36" r="16" fill="#D97706"/>
  <path d="M20 82C23 64 34 56 48 56C62 56 73 64 76 82" fill="#D97706"/>
</svg>
SVG;
        file_put_contents($dir.'/avatar-default.svg', $avatar);

        // Khiên bảo hành điện tử
        $shield = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120" fill="none">
  <path d="M60 8L104 24V58C104 86 85 104 60 114C35 104 16 86 16 58V24L60 8Z" fill="#16A34A" fill-opacity="0.14" stroke="#16A34A" stroke-width="5"/>
  <path d="M40 60L54 74L82 44" stroke="#16A34A" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
SVG;
        file_put_contents($dir.'/shield-warranty.svg', $shield);

        // Giỏ hàng trống
        $emptyCart = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 180 140" fill="none">
  <circle cx="90" cy="72" r="56" fill="#FEF9C3"/>
  <path d="M44 42H58L68 92H124L134 56H62" stroke="#111827" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
  <circle cx="76" cy="108" r="7" fill="#D70018"/>
  <circle cx="116" cy="108" r="7" fill="#D70018"/>
  <path d="M88 64L104 80M104 64L88 80" stroke="#9CA3AF" stroke-width="4" stroke-linecap="round"/>
</svg>
SVG;
        file_put_contents($dir.'/empty-cart.svg', $emptyCart);

        // QR PayOS demo sắc nét
        $rects = '';
        $seed = 20261211;
        for ($r = 0; $r < 19; $r++) {
            for ($c = 0; $c < 19; $c++) {
                $inFinder = ($r < 6 && $c < 6) || ($r < 6 && $c >= 13) || ($r >= 13 && $c < 6);
                if ($inFinder) {
                    continue;
                }
                $seed = ($seed * 1103515245 + 12345) & 0x7FFFFFFF;
                if (($seed % 100) < 48) {
                    $x = 24 + $c * 10;
                    $y = 24 + $r * 10;
                    $rects .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"8\" height=\"8\" rx=\"1.5\" fill=\"#0F172A\"/>";
                }
            }
        }
        $qr = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 240" fill="none">
  <rect width="240" height="240" rx="16" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="2"/>
  <rect x="20" y="20" width="52" height="52" rx="8" stroke="#0F172A" stroke-width="6"/>
  <rect x="34" y="34" width="24" height="24" rx="4" fill="#D70018"/>
  <rect x="168" y="20" width="52" height="52" rx="8" stroke="#0F172A" stroke-width="6"/>
  <rect x="182" y="34" width="24" height="24" rx="4" fill="#0F172A"/>
  <rect x="20" y="168" width="52" height="52" rx="8" stroke="#0F172A" stroke-width="6"/>
  <rect x="34" y="182" width="24" height="24" rx="4" fill="#0F172A"/>
  {$rects}
  <rect x="92" y="96" width="56" height="44" rx="10" fill="#FFD400" stroke="#0F172A" stroke-width="3"/>
  <text x="120" y="123" text-anchor="middle" font-family="Segoe UI, Arial, sans-serif" font-weight="900" font-size="14" fill="#0F172A">payOS</text>
</svg>
SVG;
        file_put_contents($dir.'/qr-payos-demo.svg', $qr);
    }

    private static function taoLogoThuongHieu(string $dir): void
    {
        $brands = [
            'apple' => ['Apple', '#111827', '#F9FAFB'],
            'samsung' => ['SAMSUNG', '#1428A0', '#EFF6FF'],
            'xiaomi' => ['xiaomi', '#FF6900', '#FFF7ED'],
            'oppo' => ['OPPO', '#047857', '#ECFDF5'],
            'vivo' => ['vivo', '#2563EB', '#EFF6FF'],
            'realme' => ['realme', '#CA8A04', '#FEFCE8'],
            'honor' => ['HONOR', '#0F172A', '#F1F5F9'],
            'asus' => ['ASUS ROG', '#DC2626', '#FEF2F2'],
        ];

        foreach ($brands as $slug => [$label, $fg, $bg]) {
            $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 180 54" fill="none">
  <rect x="1" y="1" width="178" height="52" rx="12" fill="{$bg}" stroke="#E5E7EB" stroke-width="2"/>
  <text x="90" y="34" text-anchor="middle" font-family="Segoe UI, Arial, sans-serif" font-weight="800" font-size="20" fill="{$fg}" letter-spacing="0.8">{$label}</text>
</svg>
SVG;
            file_put_contents($dir."/{$slug}.svg", $svg);
        }
    }

    private static function taoBannerQuangCao(string $dir): void
    {
        $heroes = [
            [
                'file' => 'hero-iphone-16-pro-max.svg',
                'bg1' => '#18181B', 'bg2' => '#443322', 'accent' => '#FFD400',
                'badge' => 'MỚI RA MẮT • CHÍNH HÃNG VN/A',
                'title' => 'iPhone 16 Pro Max',
                'sub' => 'Titan Sa Mạc • Chip A18 Pro • Camera 48MP Fusion',
                'price' => 'Chỉ từ 32.990.000₫ • Trả góp 0% • Thu cũ trợ giá 2 triệu',
                'phone1' => '#C9A882', 'phone2' => '#3F3F46',
            ],
            [
                'file' => 'hero-galaxy-s25-ultra.svg',
                'bg1' => '#0F172A', 'bg2' => '#1E3A8A', 'accent' => '#38BDF8',
                'badge' => 'GALAXY AI • TẶNG SẠC 45W',
                'title' => 'Galaxy S25 Ultra 5G',
                'sub' => 'Snapdragon 8 Elite • Bút S-Pen • Zoom Quang Học 200MP',
                'price' => 'Giảm ngay 3.000.000₫ • Bảo hành IMEI 12 tháng toàn quốc',
                'phone1' => '#64748B', 'phone2' => '#CBD5E1',
            ],
            [
                'file' => 'hero-xiaomi-14-ultra.svg',
                'bg1' => '#111827', 'bg2' => '#7C2D12', 'accent' => '#F59E0B',
                'badge' => 'LEICA SUMMILUX • QUÀ 4 TRIỆU',
                'title' => 'Xiaomi 14 Ultra 5G',
                'sub' => 'Ống kính Leica 1 inch • RAM 16GB/512GB • Sạc siêu nhanh 90W',
                'price' => 'Ưu đãi sốc 28.990.000₫ • Giao nhanh 2 giờ nội thành',
                'phone1' => '#27272A', 'phone2' => '#E5E7EB',
            ],
            [
                'file' => 'hero-flash-sale-cuoi-tuan.svg',
                'bg1' => '#B91C1C', 'bg2' => '#DC2626', 'accent' => '#FFD400',
                'badge' => 'FLASH SALE CUỐI TUẦN • GIÁ RẺ QUÁ',
                'title' => 'Đại Tiệc Smartphone 5G',
                'sub' => 'Giảm sâu tới 5.000.000₫ • Áp mã KTSHOP500 giảm thêm 500K',
                'price' => '100% nguyên seal • Tra cứu IMEI chính hãng minh bạch',
                'phone1' => '#FACC15', 'phone2' => '#FFFFFF',
            ],
        ];

        foreach ($heroes as $h) {
            $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 960 360" fill="none">
  <defs>
    <linearGradient id="g_{$h['file']}" x1="0" y1="0" x2="960" y2="360" gradientUnits="userSpaceOnUse">
      <stop offset="0%" stop-color="{$h['bg1']}"/>
      <stop offset="100%" stop-color="{$h['bg2']}"/>
    </linearGradient>
  </defs>
  <rect width="960" height="360" rx="18" fill="url(#g_{$h['file']})"/>
  <circle cx="780" cy="180" r="190" fill="{$h['accent']}" fill-opacity="0.12"/>
  <circle cx="840" cy="70" r="90" fill="#FFFFFF" fill-opacity="0.06"/>
  <rect x="44" y="42" width="320" height="32" rx="16" fill="{$h['accent']}"/>
  <text x="204" y="63" text-anchor="middle" font-family="Segoe UI, Arial, sans-serif" font-weight="800" font-size="13" fill="#111827">{$h['badge']}</text>
  <text x="44" y="138" font-family="Segoe UI, Arial, sans-serif" font-weight="900" font-size="48" fill="#FFFFFF">{$h['title']}</text>
  <text x="44" y="182" font-family="Segoe UI, Arial, sans-serif" font-weight="600" font-size="20" fill="#E5E7EB">{$h['sub']}</text>
  <rect x="44" y="218" width="540" height="44" rx="10" fill="#000000" fill-opacity="0.32" stroke="{$h['accent']}" stroke-opacity="0.6"/>
  <text x="64" y="246" font-family="Segoe UI, Arial, sans-serif" font-weight="700" font-size="16" fill="{$h['accent']}">{$h['price']}</text>
  <rect x="44" y="286" width="176" height="44" rx="10" fill="#FFD400"/>
  <text x="132" y="314" text-anchor="middle" font-family="Segoe UI, Arial, sans-serif" font-weight="800" font-size="16" fill="#111827">MUA NGAY →</text>
  <!-- Minh họa 2 điện thoại nổi bật -->
  <g transform="translate(650,42) rotate(-7)">
    <rect width="128" height="252" rx="22" fill="{$h['phone2']}" stroke="#FFFFFF" stroke-opacity="0.5" stroke-width="3"/>
    <rect x="14" y="16" width="44" height="48" rx="12" fill="#111827" fill-opacity="0.85"/>
    <circle cx="28" cy="30" r="8" fill="#374151" stroke="#9CA3AF" stroke-width="2"/>
    <circle cx="28" cy="50" r="8" fill="#374151" stroke="#9CA3AF" stroke-width="2"/>
    <circle cx="46" cy="40" r="8" fill="#374151" stroke="#9CA3AF" stroke-width="2"/>
  </g>
  <g transform="translate(748,54) rotate(5)">
    <rect width="144" height="278" rx="24" fill="{$h['phone1']}" stroke="#FFFFFF" stroke-opacity="0.7" stroke-width="3.5"/>
    <rect x="10" y="10" width="124" height="258" rx="18" fill="#0F172A"/>
    <rect x="48" y="18" width="48" height="10" rx="5" fill="#1F2937"/>
    <circle cx="72" cy="136" r="46" fill="{$h['accent']}" fill-opacity="0.22"/>
    <text x="72" y="142" text-anchor="middle" font-family="Segoe UI, Arial, sans-serif" font-weight="800" font-size="15" fill="#FFFFFF">5G PRO</text>
  </g>
</svg>
SVG;
            file_put_contents($dir.'/'.$h['file'], $svg);
        }

        // 2 Banner phụ bên phải Hero chuẩn Thế Giới Di Động
        $side1 = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 420 172" fill="none">
  <rect width="420" height="172" rx="14" fill="#FEF3C7" stroke="#F59E0B" stroke-width="2"/>
  <rect x="20" y="20" width="136" height="24" rx="12" fill="#D70018"/>
  <text x="88" y="36" text-anchor="middle" font-family="Segoe UI, Arial, sans-serif" font-weight="800" font-size="11" fill="#FFFFFF">THU CŨ ĐỔI MỚI</text>
  <text x="20" y="76" font-family="Segoe UI, Arial, sans-serif" font-weight="900" font-size="24" fill="#111827">Trợ giá tới 3 Triệu</text>
  <text x="20" y="104" font-family="Segoe UI, Arial, sans-serif" font-weight="600" font-size="14" fill="#4B5563">Định giá minh bạch 5 phút • Lên đời iPhone 16 &amp; S25 Ultra</text>
  <rect x="20" y="122" width="132" height="32" rx="8" fill="#111827"/>
  <text x="86" y="143" text-anchor="middle" font-family="Segoe UI, Arial, sans-serif" font-weight="700" font-size="13" fill="#FFD400">Xem chi tiết →</text>
</svg>
SVG;
        file_put_contents($dir.'/side-thu-cu-doi-moi.svg', $side1);

        $side2 = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 420 172" fill="none">
  <rect width="420" height="172" rx="14" fill="#EFF6FF" stroke="#3B82F6" stroke-width="2"/>
  <rect x="20" y="20" width="146" height="24" rx="12" fill="#1D4ED8"/>
  <text x="93" y="36" text-anchor="middle" font-family="Segoe UI, Arial, sans-serif" font-weight="800" font-size="11" fill="#FFFFFF">TRẢ GÓP 0% • PAYOS QR</text>
  <text x="20" y="76" font-family="Segoe UI, Arial, sans-serif" font-weight="900" font-size="24" fill="#0F172A">Thanh toán siêu tốc</text>
  <text x="20" y="104" font-family="Segoe UI, Arial, sans-serif" font-weight="600" font-size="14" fill="#475569">Quét QR payOS xác nhận tức thì • Xuất kho gắn IMEI chuẩn</text>
  <rect x="20" y="122" width="148" height="32" rx="8" fill="#1D4ED8"/>
  <text x="94" y="143" text-anchor="middle" font-family="Segoe UI, Arial, sans-serif" font-weight="700" font-size="13" fill="#FFFFFF">Tra bảo hành IMEI</text>
</svg>
SVG;
        file_put_contents($dir.'/side-tra-gop-0-phan-tram.svg', $side2);

        $strip = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 92" fill="none">
  <rect width="1200" height="92" rx="14" fill="#111827"/>
  <rect x="0" y="0" width="14" height="92" rx="4" fill="#FFD400"/>
  <text x="42" y="42" font-family="Segoe UI, Arial, sans-serif" font-weight="900" font-size="22" fill="#FFD400">CAM KẾT 100% MÁY CHÍNH HÃNG — QUẢN LÝ KHO IMEI ĐIỆN TỬ MINH BẠCH</text>
  <text x="42" y="69" font-family="Segoe UI, Arial, sans-serif" font-weight="500" font-size="14" fill="#E5E7EB">1 đổi 1 trong 30 ngày • Bảo hành 12–24 tháng theo số IMEI • Miễn phí giao nhanh cho đơn từ 2.000.000₫</text>
  <rect x="980" y="24" width="190" height="44" rx="10" fill="#FFD400"/>
  <text x="1075" y="51" text-anchor="middle" font-family="Segoe UI, Arial, sans-serif" font-weight="800" font-size="14" fill="#111827">SO SÁNH MÁY NGAY</text>
</svg>
SVG;
        file_put_contents($dir.'/strip-bao-hanh-imei.svg', $strip);
    }

    private static function taoAnhSanPham(string $dir): void
    {
        $catalog = [
            // [filename, brand, modelShort, bodyColor, frameColor, accentColor, camStyle]
            ['placeholder-phone.svg', 'KT SHOP', 'Smartphone 5G', '#334155', '#94A3B8', '#FFD400', 'triple'],
            ['iphone-16-pm-titan-sa-mac.svg', 'Apple', '16 Pro Max', '#C9A882', '#A88964', '#F5E6D3', 'iphone_pro'],
            ['iphone-16-pm-titan-den.svg', 'Apple', '16 Pro Max', '#27272A', '#52525B', '#A1A1AA', 'iphone_pro'],
            ['iphone-16-pm-titan-tu-nhien.svg', 'Apple', '16 Pro Max', '#B8B5AD', '#8C8981', '#F4F4F0', 'iphone_pro'],
            ['iphone-16-xanh-luu-ly.svg', 'Apple', 'iPhone 16', '#5B7CFA', '#3B5BDB', '#DBE4FF', 'iphone_dual'],
            ['iphone-16-hong-phan.svg', 'Apple', 'iPhone 16', '#F472B6', '#DB2777', '#FCE7F3', 'iphone_dual'],
            ['iphone-15-den.svg', 'Apple', 'iPhone 15', '#1F2937', '#4B5563', '#9CA3AF', 'iphone_diag'],
            ['iphone-15-xanh-duong.svg', 'Apple', 'iPhone 15', '#BAE6FD', '#38BDF8', '#E0F2FE', 'iphone_diag'],
            ['s25-ultra-xam-titan.svg', 'SAMSUNG', 'S25 Ultra', '#64748B', '#475569', '#E2E8F0', 'samsung_ultra'],
            ['s25-ultra-den-titan.svg', 'SAMSUNG', 'S25 Ultra', '#18181B', '#3F3F46', '#94A3B8', 'samsung_ultra'],
            ['s25-ultra-bac-titan.svg', 'SAMSUNG', 'S25 Ultra', '#CBD5E1', '#94A3B8', '#F8FAFC', 'samsung_ultra'],
            ['zfold6-xam-metal.svg', 'SAMSUNG', 'Z Fold6', '#6B7280', '#374151', '#E5E7EB', 'foldable'],
            ['zfold6-xanh-navy.svg', 'SAMSUNG', 'Z Fold6', '#1E3A8A', '#172554', '#93C5FD', 'foldable'],
            ['a55-xanh-bang.svg', 'SAMSUNG', 'Galaxy A55', '#93C5FD', '#60A5FA', '#EFF6FF', 'samsung_a'],
            ['a55-tim-lilac.svg', 'SAMSUNG', 'Galaxy A55', '#C4B5FD', '#8B5CF6', '#F5F3FF', 'samsung_a'],
            ['xiaomi-14-ultra-den.svg', 'xiaomi', '14 Ultra Leica', '#1F2937', '#D97706', '#FDE68A', 'circle_pro'],
            ['xiaomi-14-ultra-trang.svg', 'xiaomi', '14 Ultra Leica', '#F1F5F9', '#94A3B8', '#F59E0B', 'circle_pro'],
            ['redmi-note14-pro-tim.svg', 'xiaomi', 'Note 14 Pro', '#A78BFA', '#7C3AED', '#EDE9FE', 'square_center'],
            ['redmi-note14-pro-den.svg', 'xiaomi', 'Note 14 Pro', '#1E293B', '#475569', '#CBD5E1', 'square_center'],
            ['oppo-find-x8-pro-trang.svg', 'OPPO', 'Find X8 Pro', '#E2E8F0', '#94A3B8', '#F8FAFC', 'circle_pro'],
            ['oppo-find-x8-pro-den.svg', 'OPPO', 'Find X8 Pro', '#111827', '#374151', '#6EE7B7', 'circle_pro'],
            ['oppo-reno12-bac.svg', 'OPPO', 'Reno12 5G', '#CBD5E1', '#64748B', '#A7F3D0', 'samsung_a'],
            ['oppo-reno12-nau.svg', 'OPPO', 'Reno12 5G', '#78350F', '#92400E', '#FDE68A', 'samsung_a'],
            ['vivo-x200-pro-xam.svg', 'vivo', 'X200 Pro ZEISS', '#475569', '#94A3B8', '#38BDF8', 'circle_pro'],
            ['vivo-x200-pro-xanh.svg', 'vivo', 'X200 Pro ZEISS', '#1D4ED8', '#1E40AF', '#BFDBFE', 'circle_pro'],
            ['rog-phone-9-pro-den.svg', 'ASUS ROG', 'ROG Phone 9', '#09090B', '#DC2626', '#EF4444', 'gaming'],
            ['rog-phone-9-pro-chien-binh.svg', 'ASUS ROG', 'ROG 9 Pro 1TB', '#18181B', '#F97316', '#FACC15', 'gaming'],
            ['realme-gt6-xanh.svg', 'realme', 'GT 6 5G', '#047857', '#10B981', '#D1FAE5', 'iphone_dual'],
            ['realme-gt6-bac.svg', 'realme', 'GT 6 5G', '#94A3B8', '#CBD5E1', '#F8FAFC', 'iphone_dual'],
            ['honor-magic-v3-xanh.svg', 'HONOR', 'Magic V3', '#065F46', '#D97706', '#A7F3D0', 'foldable'],
            ['honor-magic-v3-do.svg', 'HONOR', 'Magic V3', '#991B1B', '#D97706', '#FECACA', 'foldable'],
        ];

        foreach ($catalog as [$file, $brand, $model, $body, $frame, $accent, $style]) {
            file_put_contents(
                $dir.'/'.$file,
                self::renderDienThoaiSvg($brand, $model, $body, $frame, $accent, $style)
            );
        }
    }

    private static function renderDienThoaiSvg(
        string $brand,
        string $model,
        string $body,
        string $frame,
        string $accent,
        string $style
    ): string {
        $cameraSvg = match ($style) {
            'iphone_pro' => '
                <rect x="116" y="54" width="66" height="68" rx="16" fill="#000000" fill-opacity="0.22" stroke="#FFFFFF" stroke-opacity="0.35" stroke-width="1.5"/>
                <circle cx="136" cy="74" r="12" fill="#0F172A" stroke="#94A3B8" stroke-width="2.5"/><circle cx="136" cy="74" r="5" fill="#1E3A8A"/>
                <circle cx="136" cy="102" r="12" fill="#0F172A" stroke="#94A3B8" stroke-width="2.5"/><circle cx="136" cy="102" r="5" fill="#1E3A8A"/>
                <circle cx="164" cy="88" r="12" fill="#0F172A" stroke="#94A3B8" stroke-width="2.5"/><circle cx="164" cy="88" r="5" fill="#1E3A8A"/>
                <circle cx="164" cy="66" r="4" fill="#FEF08A"/>',
            'iphone_dual' => '
                <rect x="118" y="54" width="34" height="68" rx="17" fill="#000000" fill-opacity="0.24"/>
                <circle cx="135" cy="72" r="11" fill="#0F172A" stroke="#E2E8F0" stroke-width="2"/>
                <circle cx="135" cy="104" r="11" fill="#0F172A" stroke="#E2E8F0" stroke-width="2"/>
                <circle cx="164" cy="88" r="4.5" fill="#FEF08A"/>',
            'iphone_diag' => '
                <rect x="116" y="54" width="60" height="60" rx="15" fill="#000000" fill-opacity="0.2"/>
                <circle cx="134" cy="72" r="11" fill="#0F172A" stroke="#E2E8F0" stroke-width="2"/>
                <circle cx="158" cy="96" r="11" fill="#0F172A" stroke="#E2E8F0" stroke-width="2"/>
                <circle cx="158" cy="70" r="4" fill="#FEF08A"/>',
            'samsung_ultra' => '
                <circle cx="134" cy="70" r="11" fill="#0F172A" stroke="#CBD5E1" stroke-width="2.5"/><circle cx="134" cy="70" r="4" fill="#38BDF8"/>
                <circle cx="134" cy="98" r="11" fill="#0F172A" stroke="#CBD5E1" stroke-width="2.5"/><circle cx="134" cy="98" r="4" fill="#38BDF8"/>
                <circle cx="134" cy="126" r="11" fill="#0F172A" stroke="#CBD5E1" stroke-width="2.5"/><circle cx="134" cy="126" r="4" fill="#38BDF8"/>
                <circle cx="160" cy="84" r="7" fill="#0F172A" stroke="#CBD5E1" stroke-width="2"/>
                <circle cx="160" cy="108" r="7" fill="#0F172A" stroke="#CBD5E1" stroke-width="2"/>
                <rect x="276" y="130" width="9" height="175" rx="4.5" fill="#1E293B" stroke="#94A3B8" stroke-width="1.5"/>
                <rect x="278" y="122" width="5" height="10" rx="2" fill="#FFD400"/>',
            'circle_pro' => '
                <circle cx="180" cy="104" r="44" fill="#0F172A" stroke="#D97706" stroke-width="3.5"/>
                <circle cx="164" cy="90" r="11" fill="#1E293B" stroke="#94A3B8" stroke-width="2"/>
                <circle cx="196" cy="90" r="11" fill="#1E293B" stroke="#94A3B8" stroke-width="2"/>
                <circle cx="164" cy="118" r="11" fill="#1E293B" stroke="#94A3B8" stroke-width="2"/>
                <circle cx="196" cy="118" r="11" fill="#1E293B" stroke="#94A3B8" stroke-width="2"/>
                <text x="180" y="107" text-anchor="middle" font-family="Arial" font-weight="700" font-size="8" fill="#FDE68A">OPTICS</text>',
            'foldable' => '
                <rect x="64" y="42" width="110" height="276" rx="18" fill="#0F172A" stroke="'.$frame.'" stroke-width="4"/>
                <rect x="74" y="54" width="90" height="252" rx="12" fill="'.$accent.'" fill-opacity="0.2"/>
                <text x="119" y="185" text-anchor="middle" font-family="Segoe UI, Arial" font-weight="800" font-size="13" fill="#FFFFFF">FOLD 5G</text>
                <rect x="190" y="56" width="28" height="72" rx="14" fill="#0F172A"/>
                <circle cx="204" cy="72" r="7.5" fill="#334155" stroke="#CBD5E1" stroke-width="1.5"/>
                <circle cx="204" cy="92" r="7.5" fill="#334155" stroke="#CBD5E1" stroke-width="1.5"/>
                <circle cx="204" cy="112" r="7.5" fill="#334155" stroke="#CBD5E1" stroke-width="1.5"/>',
            'gaming' => '
                <polygon points="116,56 206,56 196,94 116,94" fill="#18181B" stroke="'.$accent.'" stroke-width="2.5"/>
                <circle cx="136" cy="75" r="10" fill="#09090B" stroke="#EF4444" stroke-width="2"/>
                <circle cx="164" cy="75" r="10" fill="#09090B" stroke="#EF4444" stroke-width="2"/>
                <circle cx="188" cy="75" r="7" fill="#09090B" stroke="#FACC15" stroke-width="2"/>
                <path d="M126 170L234 140L210 205L140 220Z" fill="'.$accent.'" fill-opacity="0.18" stroke="'.$accent.'" stroke-width="1.5"/>',
            'square_center' => '
                <rect x="148" y="64" width="64" height="64" rx="18" fill="#0F172A" stroke="#CBD5E1" stroke-width="2.5"/>
                <circle cx="168" cy="84" r="9" fill="#1E293B" stroke="#94A3B8" stroke-width="2"/>
                <circle cx="192" cy="84" r="9" fill="#1E293B" stroke="#94A3B8" stroke-width="2"/>
                <circle cx="168" cy="108" r="9" fill="#1E293B" stroke="#94A3B8" stroke-width="2"/>
                <circle cx="192" cy="108" r="6" fill="#FEF08A"/>',
            default => '
                <circle cx="136" cy="72" r="10" fill="#0F172A" stroke="#E2E8F0" stroke-width="2"/>
                <circle cx="136" cy="98" r="10" fill="#0F172A" stroke="#E2E8F0" stroke-width="2"/>
                <circle cx="136" cy="124" r="10" fill="#0F172A" stroke="#E2E8F0" stroke-width="2"/>',
        };

        $bodyX = $style === 'foldable' ? 174 : 102;
        $bodyW = $style === 'foldable' ? 116 : 156;
        $brandX = $style === 'foldable' ? 232 : 180;

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 360 360" fill="none">
  <defs>
    <radialGradient id="bgGlow" cx="50%" cy="45%" r="55%">
      <stop offset="0%" stop-color="{$accent}" stop-opacity="0.28"/>
      <stop offset="100%" stop-color="#FFFFFF" stop-opacity="0"/>
    </radialGradient>
    <linearGradient id="bodyGrad" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="{$body}"/>
      <stop offset="100%" stop-color="{$frame}"/>
    </linearGradient>
  </defs>
  <rect width="360" height="360" rx="20" fill="#F8FAFC"/>
  <circle cx="180" cy="175" r="145" fill="url(#bgGlow)"/>
  <ellipse cx="180" cy="330" rx="92" ry="11" fill="#0F172A" fill-opacity="0.14"/>
  <!-- Thân máy chính -->
  <rect x="{$bodyX}" y="38" width="{$bodyW}" height="284" rx="26" fill="url(#bodyGrad)" stroke="{$frame}" stroke-width="4"/>
  <rect x="{$bodyX}" y="38" width="{$bodyW}" height="284" rx="26" fill="#FFFFFF" fill-opacity="0.06"/>
  {$cameraSvg}
  <text x="{$brandX}" y="252" text-anchor="middle" font-family="Segoe UI, Arial, sans-serif" font-weight="800" font-size="13" fill="#FFFFFF" fill-opacity="0.92" letter-spacing="1.4">{$brand}</text>
  <text x="{$brandX}" y="272" text-anchor="middle" font-family="Segoe UI, Arial, sans-serif" font-weight="600" font-size="11" fill="#FFFFFF" fill-opacity="0.72">{$model}</text>
</svg>
SVG;
    }
}

if (PHP_SAPI === 'cli' && isset($argv[0]) && realpath($argv[0]) === __FILE__) {
    TaoBoHinhAnhSvg::thucThi(dirname(__DIR__, 2).'/public');
    echo "Da tao toan bo hinh anh SVG KT Shop thanh cong!\n";
}
