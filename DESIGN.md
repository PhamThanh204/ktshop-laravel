# DESIGN.md — Hệ Thống Thiết Kế KT Shop (60-30-10 Công Nghệ Xanh Dương)

> Tài liệu chuẩn hóa giao diện cho toàn bộ dự án **KT Shop** (Khách hàng & Quản trị Kho IMEI). Mọi worker `/swarm` **bắt buộc** tuân thủ tuyệt đối các token màu sắc, typography, quy luật lưới mật độ cao và danh sách loại trừ AI-slop dưới đây, đồng thời giữ nguyên 100% route, Controller, API `/api/v1/*`, biến Blade và JS hooks.

---

## 1. Hệ thống Phối màu Học thuật 60 – 30 – 10 (Khóa cứng `:root`)

- **Gốc màu:** Xanh dương công nghệ (`Hue ≈ 214°`)
- **Hòa sắc:** Đối xứng bổ sung (`214° ↔ 21°` Cam) kết hợp bổ sung tách (`43°` Vàng)
- **Cấm tuyệt đối:** Gradient tím/xanh AI, nền vàng TGDD cũ (`#ffd400`), màu đỏ gắt cũ (`#d70018`), màu xám trơn không ánh xanh (`#6b7280`, `#f3f4f6`), bóng đổ neon/phát sáng không lệch trục, viền nhấn một bên (`border-left: 4px solid` trong card bo góc).

```css
:root {
  /* === 60% MÀU CHỦ ĐẠO (Sd) — MÀU TINT === */
  --sd-nen-trang: #F4F8FC;        /* Nền tổng thể tint xanh cực dịu */
  --sd-be-mat: #FFFFFF;           /* Bề mặt thẻ sản phẩm, khung nội dung */
  --sd-tint-nhe: #EBF3FA;         /* Nền phụ, khung thông số, nền hover nhẹ */
  --sd-vien-manh: #D8E4F0;        /* Viền sắc nét 1px tách khối thay bóng đổ dày */

  /* === 30% MÀU CẤP 2 (Ss) — MÀU TONE === */
  --ss-xanh-dam: #1B365D;         /* Header chính, Sidebar quản trị, thanh tiêu đề lớn */
  --ss-xanh-vua: #2C4C76;         /* Thanh danh mục tầng 2, hover header, tiêu đề phụ */
  --ss-xanh-nhat: #DCE6F1;        /* Nền chip thông số, phân cách mềm */
  --ss-chu-chinh: #102A43;        /* Văn bản chính (WCAG AAA) */
  --ss-chu-phu: #486581;          /* Mô tả, nhãn thông số phụ */
  --ss-chu-mo: #829AB1;           /* Giá gốc gạch ngang, placeholder, metadata */

  /* === 10% MÀU NHẤN (Sa) — THUẦN KHIẾT === */
  --sa-chinh: #FF5A00;            /* Cam thuần khiết (21°): CTA Mua ngay, giá nổi bật, giảm giá, Flash Sale */
  --sa-chinh-hover: #E04F00;      /* Hover CTA cam */
  --sa-tuong-tac: #0066FF;        /* Xanh thuần khiết (216°): Nút So sánh, chip đang chọn, focus ring */
  --sa-bo-sung: #FFB800;          /* Vàng thuần khiết (43°): Sao đánh giá, huy hiệu ưu đãi */

  /* === MÀU TRẠNG THÁI CHỨC NĂNG === */
  --tt-thanh-cong: #0F9D58;       /* Còn hàng, đã thanh toán, thông số trội */
  --tt-canh-bao: #E37400;         /* Sắp hết hàng, chờ xác nhận */
  --tt-loi: #D93025;              /* Hết hàng, hủy đơn, báo lỗi form */
}
```

### Quy tắc phân bổ 60-30-10 thực tế
1. **60% (`--sd-*`):** Nền trang `#F4F8FC`, card nền `#FFFFFF` viền `1px solid #D8E4F0`, khối phụ `#EBF3FA`.
2. **30% (`--ss-*`):** Header chính & Footer nền `#1B365D` (hoặc tầng 2 `#2C4C76`), toàn bộ tiêu đề & body `#102A43` / `#486581` / `#829AB1`, chip thông số `#DCE6F1` (hoặc `#EBF3FA` viền `#D8E4F0`).
3. **10% (`--sa-*`):** Chỉ dùng cho điểm chốt chuyển đổi và định vị tương tác:
   - Giá bán nổi bật, badge `-xx%`, nút **Mua ngay / Đặt hàng / Flash Sale** → `--sa-chinh: #FF5A00`
   - Trạng thái **đang chọn** (chip lọc `.dang-chon`, biến thể `.nut-bien-the.active`, tab đang mở, focus input, nút **So sánh**) → `--sa-tuong-tac: #0066FF`
   - Ngôi sao đánh giá & badge ưu đãi đặc quyền → `--sa-bo-sung: #FFB800`

---

## 2. Typography & Số liệu Kỹ thuật (`frontend-design` + `ui-ux-pro-max`)

- **Font chữ (hỗ trợ dấu Tiếng Việt chuẩn):**
  - Display / Tiêu đề & UI chính: `'Be Vietnam Pro', 'Plus Jakarta Sans', system-ui, sans-serif` (Google Fonts nạp 400, 500, 600, 700, 800).
  - Bảng số / Giá bán / IMEI 15 số / Mã SKU / Timer: sử dụng `font-variant-numeric: tabular-nums;` trên `.gia-ban`, `.gia-goc`, `.qt-kpi-val`, `code`, bảng IMEI, bộ đếm payOS để cột số thẳng hàng tuyệt đối.
- **Thang chữ chuẩn thương mại điện tử mật độ cao:**
  - `h1` (tiêu đề sản phẩm / trang): `clamp(22px, 2.2vw, 28px)`, weight `800`, tracking `-0.025em`, line-height `1.22`
  - `h2` (tiêu đề khối trang chủ / card): `18px–20px`, weight `800`, tracking `-0.015em`
  - Body chuẩn: `14px`, line-height `1.5`
  - Nhãn phụ / chip / breadcrumb: `12px–13px`, weight `500–600`

---

## 3. Kỷ luật Thẩm mỹ & Triệt tiêu 100% AI-Slop (`impeccable`)

1. **Cấm Emoji làm Icon:** Tuyệt đối thay toàn bộ emoji (`⚡`, `⚖️`, `🛡️`, `🛒`, `⚙️`, `👤`, `📱`, `🔥`, `📦`, `🎛️`, `📊`, `🏭`, `🔄`, `✓`, `✕`) bằng SVG đơn nét thống nhất (`stroke-width: 1.75`, `stroke-linecap: round`, `stroke-linejoin: round`) qua component Blade dùng chung `resources/views/thanh_phan/bieu_tuong.blade.php` và inline SVG trong JS.
2. **Không Kicker/Eyebrow dư thừa** phía trên heading và không đánh số kiểu `01 / 02 / 03` giả tạo.
3. **Không lạm dụng viền trái dày (`border-left: 3px/4px`)** trong hộp bo góc — dùng nền `--sd-tint-nhe` + viền 4 cạnh `1px solid --sd-vien-manh` + icon dẫn đầu.
4. **Không card lồng card thừa thãi:** Trên danh sách/lưới, mỗi `.the-san-pham` là một đơn vị phẳng sắc nét viền `1px solid var(--sd-vien-manh)`, hover nâng nhẹ viền sang `#0066FF` / bóng `0 8px 20px -6px rgba(16, 42, 67, 0.12)`.
5. **Không dùng ảnh điện thoại SVG tự vẽ thô:** Tất cả sản phẩm (`public/hinh_anh/san_pham/*.png`) và visual banner (`public/hinh_anh/banner/*.png`) dùng ảnh studio sắc nét; thương hiệu và icon giao diện dùng SVG chuẩn trong palette mới.
6. **Không inline CSS màu cứng trong Blade/JS:** Gỡ bỏ `#ffd400`, `#d70018`, `#fefce8`, `#fde047`, `#6b7280`, `#0f172a` rải rác; thay bằng class chuẩn gắn với CSS variables.
7. **Accessibility & Surfaces:**
   - Focus ring rõ nét: `outline: 2px solid var(--sa-tuong-tac); outline-offset: 2px;`
   - Text selection: `background: #DCE6F1; color: #102A43;`
   - Tôn trọng `@media (prefers-reduced-motion: reduce)`
   - Nền chữ trắng trên `--ss-xanh-dam` (`#1B365D`), `--sa-chinh` (`#FF5A00` hoặc nút đậm `#D94B00` nếu chữ nhỏ) phải đảm bảo độ tương phản ≥ 4.5:1.

---

## 4. Giải phẫu Giao diện Khách hàng Chuẩn Retail Mật Độ Cao (TGDD Layout Grade)

1. **Top Utility Strip (`#102A43` đậm hoặc `#EBF3FA` viền `#D8E4F0`):** Gọn 1 dòng (`min-height: 32px`), chữ ngắn gọn cam kết IMEI 15 số, 1 đổi 1, hotline `1800.1060`, link nhanh *Đơn hàng của tôi*, *Tra bảo hành IMEI*.
2. **Main Header (`background: var(--ss-xanh-dam)` `#1B365D`):**
   - Bố cục gọn: Logo KT Shop (trắng + điểm nhấn cam `#FF5A00`), Ô tìm kiếm nền trắng bo góc `10px` (dropdown gợi ý Live Search crisp), Cụm action phải gồm 4 nút tối giản đồng nhất (`So sánh` + badge, `Bảo hành IMEI`, `Giỏ hàng` + badge cam, `Tài khoản / Đăng nhập`, + nút `Quản trị` nếu là Admin).
   - **Nav danh mục tầng 2 (`background: var(--ss-xanh-vua)` `#2C4C76`):** Thanh ngang 1 hàng mượt (`overflow-x: auto` trên mobile), danh mục sản phẩm + mục *Giá sốc hôm nay* nổi bật sắc cam/trắng.
3. **Khu Hero Trang chủ (`trang_chu.blade.php`):**
   - Grid `grid-template-columns: minmax(0, 2fr) minmax(0, 1fr)`, gap `14px`:
     - Trái: **Hero Carousel** kiểu Editorial Retail Slide — nền tối công nghệ (`#102A43` → `#1B365D`) kết hợp bố cục 2 phần (trái: badge ưu đãi + tiêu đề lớn crisp HTML + mô tả + CTA `#FF5A00`; phải: ảnh studio máy sắc nét `$banner->image_url`), đảm bảo chữ sắc nét 100% ở cả `1440px`, `768px` và `390px`!
     - Phải: 2 **Side Promo Cards** (`Thu cũ đổi mới`, `payOS QR & Bảo hành IMEI`) phối tint xanh/viền mảnh + visual sắc nét.
4. **Dải Logo Thương Hiệu (`dai-thuong-hieu`):** 8 pill/card đồng đều viền `1px solid var(--sd-vien-manh)` nền `#FFFFFF`, hover viền `#0066FF`.
5. **Giải phẫu Thẻ Sản Phẩm (`.the-san-pham`) — Đồng bộ 100% giữa `the_san_pham.blade.php` & `tien_ich.js`:**
   - Padding `14px`, nền `#FFFFFF`, viền `1px solid #D8E4F0`, bo góc `12px`.
   - Hàng badge trên cùng (tách khỏi ảnh): bên trái `Trả góp 0%` (tint `#EBF3FA` chữ `#1B365D`), bên phải `-XX%` (nền `#FF5A00` chữ `#FFFFFF`).
   - Khung ảnh tỷ lệ `aspect-ratio: 4/3` hoặc `1/1`, padding `10px`, `object-fit: contain`, phóng nhẹ `scale(1.03)` khi hover.
   - Hàng pill dung lượng ROM (`128GB`, `256GB`, `512GB`).
   - Tên sản phẩm giới hạn 2 dòng (`-webkit-line-clamp: 2`, chiều cao cố định `40px` để mọi thẻ bằng hàng).
   - Hàng 2–3 chip thông số gọn (`6.9"`, `120Hz`, `4685mAh`) nền `#EBF3FA`, chữ `#486581`.
   - Giá bán (`#FF5A00`, `18px`, `font-weight: 800`, `tabular-nums`) + giá gốc gạch ngang (`#829AB1`).
   - Chân thẻ: Sao đánh giá (`#FFB800` + điểm `#102A43`) bên trái + nút `+ So sánh` (`#0066FF` nhẹ, hover đặc) bên phải.
   - Grid: `repeat(4, minmax(0, 1fr))` (≥1024px) → `repeat(3, minmax(0, 1fr))` (768px–1023px) → `repeat(2, minmax(0, 1fr))` (≤767px).

---

## 5. Giải phẫu Khu Quản trị & Kho IMEI (`quan_tri.css` + `bo_cuc/quan_tri.blade.php`)

- **Sidebar:** Nền `--ss-xanh-dam` (`#1B365D`), hover `--ss-xanh-vua` (`#2C4C76`), mục đang chọn nền `--sa-tuong-tac` (`#0066FF`) chữ `#FFFFFF` (hoặc viền/nhấn cam `--sa-chinh` cho badge cảnh báo), toàn bộ icon SVG 18px nét 1.75px đồng bộ. Có nút mở drawer sidebar trên Tablet/Mobile (`<= 991px`) để bảng và sidebar không bao giờ vỡ ở `768px` và `390px`!
- **Workspace Content:** Nền `--sd-nen-trang` (`#F4F8FC`), card `--sd-be-mat` (`#FFFFFF`) viền `1px solid --sd-vien-manh` (`#D8E4F0`).
- **Bảng dữ liệu & Kho IMEI:** Header bảng tint `--sd-tint-nhe` (`#EBF3FA`), chữ `--ss-chu-chinh` (`#102A43`), IMEI & mã đơn font `tabular-nums` rõ ràng, badge trạng thái chuẩn `--tt-*`.

---

## 6. Hợp đồng Selector JS & API Bắt buộc Giữ Nguyên

Mọi chỉnh sửa HTML/Blade/JS tuyệt đối phải bảo toàn toàn bộ ID, class, `data-*` và endpoint mà `public/js/*.js` đang gắn:
- **Chung & Header (`tuong_tac_chung.js`):** `#kt-header-search`, `#kt-search-dropdown`, `#kt-compare-count`, `[data-cart-badge]`, `#kt-hero-track`, `#kt-hero-prev`, `#kt-hero-next`, `#kt-hero-dots`, `.slider-item`, `#kt-thanh-so-sanh`, `.thanh-so-sanh-grid`, `[data-them-so-sanh]`, `[data-xoa-so-sanh]`, `#kt-an-thanh-so-sanh`, `#kt-toast-container`.
- **Bộ lọc (`bo_loc_san_pham.js`):** `#kt-bo-loc-form`, `#kt-luoi-san-pham`, `#kt-tong-ket-qua`, `#kt-phan-trang-ajax`, `#kt-sap-xep`, `.chip-loc[data-filter]`, `.chip-muc-gia`, `#kt-xoa-bo-loc`, `#kt-xoa-bo-loc-rong`, `#kt-cot-bo-loc`, `#kt-mo-bo-loc`, `#kt-dong-bo-loc`.
- **Chi tiết SP (`chi_tiet_san_pham.js`):** `#kt-chi-tiet-sp`, `#kt-anh-chinh`, `#kt-gia-ban`, `#kt-gia-goc`, `#kt-giam-pct`, `#kt-sku`, `#kt-ton-kho`, `#kt-them-gio`, `#kt-mua-ngay`, `.nut-bien-the`, `.gallery-thumb`, `#kt-btn-so-sanh-ct`, `[data-loc-sao]`, `#kt-danh-sach-danh-gia`, `#kt-form-danh-gia`.
- **Giỏ hàng & Thanh toán (`gio_hang_thanh_toan.js`):** `#kt-gio-hang-wrap`, `#kt-cart-subtotal`, `#kt-cart-ship`, `#kt-cart-total`, `[data-line-total]`, `[data-qty-minus]`, `[data-qty-plus]`, `[data-qty-input]`, `[data-cart-remove]`, `#kt-form-dat-hang`, `#kt-coupon-code`, `#kt-btn-ap-ma`, `[data-chon-dia-chi]`, `[data-ma-goi-y]`, `#kt-checkout-discount`, `#kt-checkout-total`, `#kt-coupon-note`, `#kt-btn-dat-hang`, `#kt-payos-screen`, `#kt-payos-countdown`, `#kt-btn-gia-lap-payos`.
- **Quản trị (`quan_tri_kho_imei.js`):** `#qt-chart-doanh-thu`, `#qt-chart-ban-chay`, `.qt-select-trang-thai-don`, `.qt-form-phan-hoi-dg`, `#qt-form-nhap-kho`, `#qt-ket-qua-kiem-tra-imei`, `#qt-textarea-imeis`, `#qt-btn-kiem-tra-imei`, `#qt-btn-sinh-imei-mau`, `#qt-form-xuat-kho`, `#qt-xuat-order-id`, `#qt-xuat-warehouse-id`, `#qt-vung-dong-xuat`, `#qt-xuat-variant-le`.
- **Các ID trên So sánh, Bảo hành, Tài khoản, Xác thực:** kiểm tra giữ nguyên toàn bộ ID/form name trong từng file View tương ứng.

---

## 7. Checklist Kiểm chứng Trước Bàn Giao (`chrome-devtools` / `browser`)

- Kiểm tra ở 3 mốc: **`1440px` (Desktop)**, **`768px` (Tablet)**, **`390px` (Mobile)**.
- Không tràn ngang (`document.documentElement.scrollWidth <= window.innerWidth`).
- `0` ảnh vỡ (`naturalWidth > 0`), `0` lỗi console JS, `0` lỗi HTTP >= 400.
- Toàn bộ màu nền, chữ, nút và ảnh tuân thủ bảng màu 60-30-10 Xanh dương `#F4F8FC` / `#1B365D` / `#FF5A00` / `#0066FF`.
