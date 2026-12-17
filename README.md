# KT SHOP — Hệ Thống Bán Lẻ Điện Thoại & Quản Lý Kho IMEI (Laravel + SQL Server)

Website thương mại điện tử bán lẻ điện thoại chính hãng chuẩn giao diện **Thế Giới Di Động**, tích hợp quản lý kho hàng theo từng mã **IMEI 15 chữ số**, bảo hành điện tử, thanh toán **payOS VietQR (HMAC-SHA256)** và xác thực **OTP Gmail 6 số**.

## 1. Kiến trúc kỹ thuật
- **Backend:** PHP 8.3+ & Laravel (3 lớp MVC + Repository + Service + RESTful API v1 + `declare(strict_types=1)`).
- **CSDL:** Microsoft SQL Server (`ktshop_v2_sqlserver.sql` nguyên bản 33 bảng, 5 Views, 1 Trigger + bảng bổ trợ `banners` trong `database/sql/bo_sung_csdl.sql`).
- **Frontend:** Blade SSR chuẩn SEO + CSS Responsive 4 mốc (`public/css/phong_cach.css`, `public/css/quan_tri.css`) + 7 module Vanilla JS thuần (`api_client.js` hỗ trợ CSRF + `AbortController`, `tien_ich.js`, `tuong_tac_chung.js`, `bo_loc_san_pham.js`, `chi_tiet_san_pham.js`, `gio_hang_thanh_toan.js`, `quan_tri_kho_imei.js`).
- **Tài nguyên hình ảnh:** 51 tệp SVG sắc nét trong `public/hinh_anh/` (đảm bảo 0 ảnh 404).

## 2. Hướng dẫn chạy nhanh tại Local (Windows)
1. **Khởi động dịch vụ SQL Server** (trong *SQL Server Configuration Manager* hoặc Services: bật `MSSQL$THANHBOLAN` & `SQLBrowser`, hoặc chỉnh `DB_HOST` trong `.env` theo tên instance của máy bạn).
2. **Nạp cấu trúc CSDL SQL Server** (chạy trong SSMS hoặc PowerShell):
   ```powershell
   sqlcmd -S ".\THANHBOLAN" -E -C -i "D:\Projects\ktshop\ktshop_v2_sqlserver.sql"
   sqlcmd -S ".\THANHBOLAN" -E -C -i "D:\Projects\ktshop\database\sql\bo_sung_csdl.sql"
   ```
3. **Nạp dữ liệu mẫu phong phú (6 Seeders idempotent):**
   ```powershell
   cd D:\Projects\ktshop
   & "D:\wamp64\bin\php\php8.3.14\php.exe" artisan db:seed
   ```
4. **Khởi chạy máy chủ web:**
   ```powershell
   & "D:\wamp64\bin\php\php8.3.14\php.exe" artisan serve
   ```
   Mở trình duyệt tại: **http://127.0.0.1:8000** (hoặc chạy 1 lệnh `.\khoi_tao_va_chay.ps1`).

## 3. Tài khoản & Dữ liệu kiểm thử mẫu
- **Quản trị viên (Admin):** `admin@ktshop.local` / `Admin@123` → Truy cập `/quan-tri`
- **Khách hàng (Customer):** `customer@ktshop.local` / `Customer@123`
- **Mã khuyến mãi mẫu:** `KTSHOP500`, `SALE10`, `NEWUSER200`, `FLAGSHIP1TR`
- **Tra cứu bảo hành IMEI mẫu:** `0900000002`, `KT261201A01`, hoặc bất kỳ IMEI đã xuất trong `/quan-tri/imei`
- **Chế độ giả lập Local (`CHE_DO_GIA_LAP=true`):**
  - Màn hình đăng nhập/đăng ký OTP tự hiện hộp **Mã OTP test** và vẫn ghi log thật vào `email_notifications`.
  - Màn hình QR payOS hiển thị nút **"Giả lập thanh toán payOS thành công"** ký HMAC-SHA256 thật qua Webhook.
- **Chuyển sang chạy thật (`CHE_DO_GIA_LAP=false`):** Điền `MAIL_USERNAME`, `MAIL_PASSWORD` (App Password Gmail) và `PAYOS_CLIENT_ID`, `PAYOS_API_KEY`, `PAYOS_CHECKSUM_KEY` trong `.env`.
