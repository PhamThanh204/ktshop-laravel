#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

# 1. Đảm bảo thư mục storage & bootstrap/cache luôn tồn tại và ghi được
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

# 2. Hỗ trợ chứng chỉ SSL MySQL dạng Base64 (tùy chọn cho Aiven/AWS RDS)
if [ -n "${DB_SSL_CA_BASE64:-}" ]; then
    echo "${DB_SSL_CA_BASE64}" | base64 -d > /tmp/mysql-ca.pem
    chmod 644 /tmp/mysql-ca.pem
    export MYSQL_ATTR_SSL_CA=/tmp/mysql-ca.pem
fi

# 3. Nếu bật AUTO_INIT_DB=true, tự động tạo schema MySQL (37 bảng, 5 Views, Triggers) & seed nếu DB trống
if [[ "${AUTO_INIT_DB:-false}" == "true" ]] && [[ "${DB_CONNECTION:-}" == "mysql" || "${DB_CONNECTION:-}" == "mariadb" ]]; then
    echo "[KT Shop] AUTO_INIT_DB=true -> Kiểm tra & khởi tạo CSDL MySQL..."
    php artisan ktshop:khoi-tao-mysql || echo "[KT Shop] Cảnh báo: không thể tự động khởi tạo MySQL (kiểm tra biến DB_*)."
fi

# 4. Nạp cache cấu hình / route / view cho tốc độ phản hồi tối ưu
php artisan config:clear || true
php artisan view:clear || true
php artisan route:clear || true
php artisan config:cache || true
php artisan route:cache || true
php artisan view:cache || true

# 5. Gán Apache lắng nghe đúng cổng $PORT do Vercel/Container cấp phát
LISTEN_PORT="${PORT:-8080}"
echo "Listen ${LISTEN_PORT}" > /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${LISTEN_PORT}>/g" /etc/apache2/sites-available/000-default.conf

echo "[KT Shop] Khởi chạy Apache trên cổng ${LISTEN_PORT}..."
exec apache2-foreground
