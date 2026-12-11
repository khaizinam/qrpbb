# Hạ tầng Docker & Vận hành Server (`qr.khaizinam.io.vn`)

Tài liệu mô tả cách container hóa **PHP 8.4-FPM** và **MySQL 8.0** bằng Docker Compose, kết hợp với **Host Nginx + Certbot SSL** đã cài đặt trên server `ppbserver-125`.

---

## 1. Sơ đồ luồng Request

```mermaid
flowchart LR
    User["Trình duyệt / Điện thoại"] --> CF["Cloudflare DNS / Proxy"]
    CF -->|"HTTPS 443"| Nginx["Host Nginx + Certbot SSL"]
    Nginx -->|"Static /storage, /favicon.ico"| Public["/var/www/app/public"]
    Nginx -->|"FastCGI 127.0.0.1:9000"| PHP["Docker Container: app (php:8.4-fpm)"]
    PHP -->|"PDO TCP db:3306"| MySQL["Docker Container: db (mysql:8.0)"]
    PHP -->|"Read/Write"| Storage["/var/www/app/storage/app/public"]
```

---

## 2. Cấu hình Docker dự kiến

### 2.1. `docker/php/Dockerfile`
- Base image: `php:8.4-fpm`
- Cài thư viện hệ thống cần cho GD/Zip/Intl/MySQL/SQLite (`libpng-dev`, `libjpeg62-turbo-dev`, `libwebp-dev`, `libfreetype6-dev`, `libzip-dev`, `libicu-dev`, `libsqlite3-dev`).
- Cài PHP extensions: `pdo_mysql`, `pdo_sqlite`, `mbstring`, `exif`, `pcntl`, `bcmath`, `gd`, `intl`, `zip`, `opcache`.
- Copy `composer` từ `composer:2` (hoặc cài khi cần) và chạy PHP-FPM dưới user `www-data` (`UID 33`, `GID 33`) để khớp quyền thư mục `/var/www/app/storage` và `/var/www/app/bootstrap/cache` với Host Nginx.

### 2.2. `docker-compose.yml`
- **Service `app`**:
  - Build: `./docker/php`
  - Container name: `qr-app-php`
  - Volumes: `.:/var/www/app`
  - Ports: `127.0.0.1:9000:9000`
  - Depends on: `db` (`condition: service_healthy`)
  - Restart policy: `unless-stopped`
- **Service `db`**:
  - Image: `mysql:8.0`
  - Container name: `qr-app-mysql`
  - Volumes: `mysql_data:/var/lib/mysql`
  - Environment: `MYSQL_DATABASE`, `MYSQL_USER`, `MYSQL_PASSWORD`, `MYSQL_ROOT_PASSWORD` (đọc từ `.env`)
  - Ports: `127.0.0.1:3306:3306`
  - Healthcheck: `mysqladmin ping -h localhost -u root -p$$MYSQL_ROOT_PASSWORD`
  - Restart policy: `unless-stopped`

---

## 3. Cấu hình Host Nginx (`/etc/nginx/sites-available/qr.khaizinam.io.vn`)

Giữ nguyên toàn bộ block `listen 443 ssl` và `ssl_certificate` do Certbot quản lý, chỉ điều chỉnh:
- Thêm `client_max_body_size 10M;` để upload ảnh bill chuyển khoản và ảnh hóa đơn tổng.
- Chuyển `location ~ ^/index\.php(/|$)` sang PHP-FPM Docker:
  ```nginx
  location ~ ^/index\.php(/|$) {
      include snippets/fastcgi-php.conf;
      fastcgi_pass 127.0.0.1:9000;
      fastcgi_hide_header X-Powered-By;
  }
  ```

---

## 4. Biến môi trường `.env`

### 4.1. Môi trường Production trên Server (Docker MySQL)
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://qr.khaizinam.io.vn

DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=group_order
DB_USERNAME=group_order_user
DB_PASSWORD=<strong-password>

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
```

### 4.2. Môi trường Local nhanh (SQLite — không cần Docker MySQL)
```env
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=sqlite
```

---

## 5. Lệnh vận hành chuẩn

```bash
# 1. Build và khởi chạy PHP-FPM + MySQL
cd /var/www/app
docker compose up -d --build

# 2. Chạy migrations & tạo symlink storage
docker compose exec app php artisan migrate --force
docker compose exec app php artisan storage:link

# 3. Chạy bộ Feature Tests
docker compose exec app php artisan test

# 4. Reload Nginx trên host sau khi chỉnh config
nginx -t && systemctl reload nginx

# 5. Backup nhanh database MySQL
docker compose exec db mysqldump -u"$DB_USERNAME" -p"$DB_PASSWORD" "$DB_DATABASE" > backup.sql
```
