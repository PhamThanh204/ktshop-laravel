# Hướng dẫn đẩy KT Shop (Laravel 13 + MySQL) lên GitHub & Vercel

Dự án đã được cấu hình sẵn để chạy trên **Vercel Container Runtime** (`Dockerfile` + `vercel.json`) với **MySQL 8.0+ / TiDB Cloud / Aiven** (trong khi vẫn giữ nguyên khả năng chạy SQL Server ở máy local).

> **Lưu ý bảo mật:** File `.env` đã được chặn trong `.gitignore`, `.dockerignore` và `.vercelignore` nên tuyệt đối không bị đẩy lên GitHub (không lộ mật khẩu Gmail, Google OAuth Secret hay khóa PayOS).

---

## Bước 1 — Tạo MySQL cloud miễn phí (khuyên dùng TiDB Cloud Serverless)

1. Truy cập https://tidbcloud.com → đăng ký bằng Google (gói **Serverless miễn phí 5GB**, không cần thẻ tín dụng, tương thích MySQL 8.0).
2. Bấm **Create Cluster** → chọn vùng gần Việt Nam (ví dụ **Singapore**).
3. Vào cluster → bấm **Connect** → chọn **Connect With: General** → bấm **Generate Password** và lưu lại 4 thông số:
   - `DB_HOST` (ví dụ `gateway01.ap-southeast-1.prod.aws.tidbcloud.com`)
   - `DB_PORT` (`4000` với TiDB Cloud, hoặc `3306`/cổng riêng với Aiven/Railway)
   - `DB_USERNAME`
   - `DB_PASSWORD`
   - `DB_DATABASE` (`test` mặc định, hoặc vào **SQL Editor** trên TiDB chạy `CREATE DATABASE ktshop_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`)

*(Ngoài ra bạn có thể dùng **Aiven MySQL Free**, **Filess.io**, hoặc **Railway MySQL**. File schema chuẩn nằm tại `database/sql/ktshop_v2_mysql.sql` — 37 bảng, 5 Views, 2 Triggers).*

---

## Bước 2 — Đẩy mã nguồn lên GitHub

1. Truy cập https://github.com/new → tạo 1 repository mới (nên đặt **Private**, tên ví dụ `ktshop-laravel`, **không** tích Add README/gitignore).
2. Mở PowerShell tại `D:\Projects\ktshop` và chạy 3 lệnh (thay `<USERNAME>` bằng tên GitHub của bạn):

```powershell
git branch -M main
git remote add origin https://github.com/<USERNAME>/ktshop-laravel.git
git push -u origin main
```

---

## Bước 3 — Kết nối GitHub & Deploy trên Vercel

1. Vào https://vercel.com/new → chọn **Import** repository `ktshop-laravel`.
2. Vercel sẽ tự nhận diện `Dockerfile` và `vercel.json` (**Framework Preset: Container / Other**).
3. Mở mục **Environment Variables** và nhập các biến sau *(copy giá trị bí mật thật từ file `.env` trên máy của bạn)*:

| Biến môi trường | Giá trị |
|---|---|
| `APP_NAME` | `KT Shop` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | Copy đúng dòng `APP_KEY` trong `.env` local (`base64:...`) |
| `APP_URL` | `https://<ten-du-an>.vercel.app` *(cập nhật sau khi Vercel cấp domain)* |
| `APP_LOCALE` | `vi` |
| `APP_FALLBACK_LOCALE` | `vi` |
| `LOG_CHANNEL` | `stderr` |
| `SESSION_DRIVER` | `cookie` |
| `SESSION_SECURE_COOKIE` | `true` |
| `CACHE_STORE` | `array` |
| `QUEUE_CONNECTION` | `sync` |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` | Host MySQL từ Bước 1 |
| `DB_PORT` | `4000` (TiDB) hoặc cổng MySQL của bạn |
| `DB_DATABASE` | `ktshop_db` (hoặc `test`) |
| `DB_USERNAME` | Username MySQL từ Bước 1 |
| `DB_PASSWORD` | Password MySQL từ Bước 1 |
| `DB_SSL` | `true` *(bắt buộc cho TiDB Cloud / MySQL TLS)* |
| `AUTO_INIT_DB` | `true` *(lần deploy đầu tự tạo 37 bảng + 5 Views + nạp dữ liệu mẫu & tài khoản Admin; sau khi chạy xong có thể đổi về `false`)* |
| `CHE_DO_GIA_LAP` | `false` |
| `MAIL_MAILER` | `smtp` |
| `MAIL_HOST` | `smtp.gmail.com` |
| `MAIL_PORT` | `587` |
| `MAIL_USERNAME` | `ktshopstu123@gmail.com` |
| `MAIL_PASSWORD` | App Password 16 ký tự từ `.env` local |
| `MAIL_ENCRYPTION` | `tls` |
| `MAIL_FROM_ADDRESS` | `ktshopstu123@gmail.com` |
| `MAIL_FROM_NAME` | `KT Shop` |
| `GOOGLE_CLIENT_ID` | Từ `.env` local |
| `GOOGLE_CLIENT_SECRET` | Từ `.env` local |
| `GOOGLE_REDIRECT_URI` | `https://<ten-du-an>.vercel.app/dang-nhap/google/callback` |
| `PAYOS_CLIENT_ID` | Từ `.env` local |
| `PAYOS_API_KEY` | Từ `.env` local |
| `PAYOS_CHECKSUM_KEY` | Từ `.env` local |
| `PAYOS_RETURN_URL` | `https://<ten-du-an>.vercel.app/thanh-toan/ket-qua` |
| `PAYOS_CANCEL_URL` | `https://<ten-du-an>.vercel.app/thanh-toan/huy` |
| `PAYOS_BASE_URL` | `https://api-merchant.payos.vn` |
| `PAYOS_EXPIRE_MINUTES` | `15` |

4. Bấm **Deploy**. Khi container khởi động lần đầu với `AUTO_INIT_DB=true`, lệnh `php artisan ktshop:khoi-tao-mysql` sẽ tự động tạo toàn bộ 37 bảng, 5 Views, Triggers và nạp toàn bộ dữ liệu mẫu (15+ mẫu điện thoại, kho IMEI, mã khuyến mãi, banner, và tài khoản Chủ cửa hàng `ktshopstu123@gmail.com` / `Khiem12345@`).

> *(Nếu dùng **Aiven MySQL** có chứng chỉ `ca.pem` riêng, mã hóa nội dung file sang Base64 rồi điền vào biến `DB_SSL_CA_BASE64` — script khởi động sẽ tự giải mã vào `/tmp/mysql-ca.pem`).*

---

## Bước 4 — Cập nhật Callback Google OAuth & Webhook PayOS

Sau khi Vercel cấp domain chính thức `https://<ten-du-an>.vercel.app`:

1. **Google Cloud Console** → *APIs & Services* → *Credentials* → mở OAuth Client ID của bạn → thêm vào **Authorized redirect URIs**:
   - `https://<ten-du-an>.vercel.app/dang-nhap/google/callback`
   *(giữ nguyên dòng `http://127.0.0.1:8000/dang-nhap/google/callback` để vẫn test được ở local).*
2. **PayOS (https://my.payos.vn)** → mở kênh thanh toán → mục **Webhook URL** → nhập:
   - `https://<ten-du-an>.vercel.app/api/v1/webhook/payos`
3. Cập nhật lại `APP_URL`, `GOOGLE_REDIRECT_URI`, `PAYOS_RETURN_URL`, `PAYOS_CANCEL_URL` trên Vercel cho khớp domain thật rồi bấm **Redeploy**.
