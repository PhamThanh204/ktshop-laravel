# Hướng dẫn chạy nhanh KT Shop trên VS Code + WampServer & Deploy GitHub/Vercel

> **Tài nguyên dự án:**
> - Thư mục code local: `D:\Projects\ktshop`
> - Website đang live (Vercel): https://ktshop-topaz.vercel.app
> - Quản lý deploy Vercel: https://vercel.com/phamthanh204/ktshop
> - Repository GitHub: https://github.com/PhamThanh204/ktshop-laravel *(đã nối tự động deploy sang Vercel khi push nhánh `main`)*

---

## 1. Mở dự án trong Visual Studio Code
Mở VS Code → **File → Open Folder…** → chọn `D:\Projects\ktshop`.
Mở Terminal trong VS Code bằng phím tắt **`Ctrl + ~`** *(PowerShell)*.

> **Mẹo bấm phím tắt không cần gõ lệnh:** Dự án đã tạo sẵn menu **Tasks** tại `.vscode/tasks.json`.
> - Nhấn **`Ctrl + Shift + B`** → tự động chạy web local bằng PHP 8.3.14 của Wamp64 và mở trình duyệt `http://127.0.0.1:8000`.
> - Nhấn **`Ctrl + Shift + P`** → gõ `Tasks: Run Task` → chọn:
>   - `KT Shop: Chay Web Local (Wamp64 PHP 8.3)`
>   - `KT Shop: Xoa Cache & Chay Local`
>   - `KT Shop: Deploy len GitHub -> Vercel`
>   - `KT Shop: Xoa Cache Laravel`
>   - `KT Shop: Nap Lai Du Lieu Mau (Local)`

---

## 2. Chạy web local bằng WampServer (2 cách)

### Cách A — Nhanh nhất (1 lệnh bằng PHP 8.3.14 của Wamp64)
Dán vào Terminal VS Code *(không cần chỉnh Apache)*:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\chay_local.ps1 -OpenBrowser
```

Hoặc xóa cache trước rồi chạy:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\chay_local.ps1 -ClearCache -OpenBrowser
```

*(Hoặc lệnh thủ công 1 dòng)*:

```powershell
& "D:\wamp64\bin\php\php8.3.14\php.exe" artisan serve --host=127.0.0.1 --port=8000
```

Truy cập: **http://127.0.0.1:8000** — nhấn **`Ctrl + C`** trong Terminal để dừng.

---

### Cách B — Chạy qua Apache VirtualHost của WampServer (`http://ktshop.local`)
1. Mở **WampServer 64** *(đợi biểu tượng khay hệ thống chuyển màu **xanh lá**)* và đảm bảo PHP đang chọn **8.3.14** *(Click trái icon Wamp → PHP → Version → `8.3.14`)*.
2. Bật `rewrite_module` *(Click trái icon Wamp → Apache → Apache modules → tích `rewrite_module`)*.
3. Thêm đoạn sau vào cuối file `D:\wamp64\bin\apache\apache2.4.62.1\conf\extra\httpd-vhosts.conf`:

```apache
<VirtualHost *:80>
    ServerName ktshop.local
    DocumentRoot "D:/Projects/ktshop/public"
    <Directory "D:/Projects/ktshop/public/">
        Options +Indexes +Includes +FollowSymLinks +MultiViews
        AllowOverride All
        Require local
    </Directory>
</VirtualHost>
```

4. Mở Notepad bằng quyền **Administrator**, thêm dòng sau vào cuối `C:\Windows\System32\drivers\etc\hosts`:

```text
127.0.0.1 ktshop.local
```

5. Click trái icon Wamp → **Restart All Services** → mở trình duyệt **http://ktshop.local**.

*(Lưu ý: Nếu dùng **MySQL 9.1.0 của Wamp64** thay vì SQL Server local, đổi trong `.env` local: `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=ktshop_db`, `DB_USERNAME=root`, `DB_PASSWORD=` rồi tạo DB `ktshop_db` trong phpMyAdmin và chạy `php artisan ktshop:khoi-tao-mysql`.)*

---

## 3. Lệnh sửa code trên VS Code → Deploy trực tiếp lên Hosting (GitHub → Vercel)

Vì Vercel đã liên kết sẵn với nhánh `main` của GitHub, bạn chỉ cần sửa code xong và chạy **1 lệnh**:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\deploy.ps1 -m "Mo ta thay doi cua ban"
```

*(Nếu bỏ `-m`, script sẽ tự hỏi nội dung commit.)*

Script sẽ tự động làm 4 việc an toàn:
1. Kiểm tra cú pháp `php -l` toàn bộ file PHP vừa sửa *(có lỗi sẽ tự dừng, không đẩy code hỏng)*.
2. Chặn tuyệt đối không để `.env` hoặc `.vercel/` bị đẩy lên GitHub.
3. Chạy `git add -A` → `git commit` → `git push origin main`.
4. Vercel tự nhận commit mới và cập nhật https://ktshop-topaz.vercel.app sau khoảng **1–3 phút**.

*(Hoặc dùng giao diện VS Code: mở tab **Source Control** `Ctrl + Shift + G` → nhập nội dung commit → bấm **Commit** → bấm **Sync Changes / Push**.)*

---

## 4. Bộ lệnh Laravel hay dùng (copy dán nhanh)

```powershell
# Đặt biến ngắn cho PHP 8.3 trong phiên Terminal hiện tại
$php = "D:\wamp64\bin\php\php8.3.14\php.exe"

# Xóa toàn bộ cache (config, route, view, cache dữ liệu)
& $php artisan optimize:clear

# Kiểm tra danh sách route
& $php artisan route:list --except-vendor

# Kiểm tra cú pháp 1 file PHP vừa sửa
& $php -l app\Http\Controllers\TrangChuController.php

# Nạp lại dữ liệu mẫu (an toàn, không xóa đơn hàng/tài khoản cũ)
& $php artisan db:seed --class=SanPhamBienTheSeeder --force
& $php artisan db:seed --class=KhoImeiSeeder --force

# Khởi tạo toàn bộ bảng MySQL + nạp dữ liệu mẫu (khi đổi sang MySQL trống)
& $php artisan ktshop:khoi-tao-mysql

# Kéo code mới nhất từ GitHub về máy (nếu sửa trên máy khác)
git pull origin main
```

---

## 5. Lưu ý quan trọng khi sửa & deploy
- **Không** sửa hoặc đẩy file `.env` lên GitHub. Mọi biến môi trường trên hosting (DB, Gmail, Google OAuth, PayOS) chỉnh trực tiếp tại: https://vercel.com/phamthanh204/ktshop/settings/environment-variables rồi bấm **Redeploy**.
- **Lưu ý PowerShell:** Windows PowerShell 5.1 **không** hỗ trợ nối lệnh bằng `&&` — hãy dùng dấu `;` hoặc chạy từng dòng.
- **Nếu sửa file `.php`:** Lưu ở định dạng **UTF-8** *(không BOM — tránh dùng `Set-Content -Encoding UTF8` trong PowerShell 5.1)*. VS Code mặc định lưu `UTF-8` chuẩn nên cứ yên tâm sửa trực tiếp trong VS Code.
- **Tài khoản / mật khẩu thật:** Giữ riêng trong `.env` local và Vercel Environment Variables (không ghi vào file code hay `.md`).
