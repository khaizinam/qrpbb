# Tài liệu Thiết kế & Kiến trúc Dự án — Group Order & Reconciliation (`qr.khaizinam.io.vn`)

Thư mục `.agents/` chứa bộ tài liệu phân tích nghiệp vụ (BA), thiết kế cơ sở dữ liệu, kiến trúc Laravel và hạ tầng Docker cho ứng dụng **Web đặt món cho khách vãng lai, thanh toán VietQR qua SePay Webhook và đối soát hóa đơn theo nhóm**.

---

## 1. Tổng quan dự án

- **Tên hệ thống:** Ứng dụng Đặt món & Đối soát hóa đơn theo nhóm (`qr.khaizinam.io.vn`)
- **Đường dẫn mã nguồn:** `/var/www/app`
- **Domain vận hành:** `https://qr.khaizinam.io.vn` (Cloudflare + Nginx + Let's Encrypt SSL)
- **Luồng người dùng cốt lõi:** Khách vãng lai mở link -> chọn món (auto-save tạm) -> lưu tạm đơn lấy `order_code` -> chọn thanh toán & quét mã VietQR -> **SePay Webhook** báo tiền về BE -> tự động hoàn thiện `orders` + `order_items` -> tự động tổng hợp vào `group_bills` -> màn hình khách tự chuyển hoàn tất qua polling.

---

## 2. Stack công nghệ & Nguyên tắc thiết kế

| Thành phần | Công nghệ / Quy ước | Ghi chú |
|---|---|---|
| Backend Framework | **Laravel 13** (PHP `8.4`) | Controllers, Eloquent Models, Migrations, Policies, Validation, Session Auth, CSRF |
| Frontend / UI | **Blade Templates + Tailwind CSS (CDN) + Vanilla JS** | Không chạy Node/Vite build runtime; `localStorage` + JS Polling 3s |
| Web Server (SSL) | **Host Nginx + Certbot (Let's Encrypt)** | Terminate HTTPS tại `443`, phục vụ static/storage trực tiếp, chuyển PHP qua FastCGI `127.0.0.1:9000` |
| App Runtime | **Docker `php:8.4-fpm`** | Container `app` bind `127.0.0.1:9000`, đồng bộ UID/GID `33` (`www-data`) |
| Database | **Docker `mysql:8.0`** (Production) / **SQLite** (Local) | Migrations viết chuẩn Eloquent để chạy tốt trên cả MySQL 8.0 và SQLite |
| Thanh toán tự động | **VietQR + SePay Webhook** (`Authorization: Apikey`) | Đơn lưu tạm `awaiting_payment` không làm rác tổng hợp; webhook về tự hoàn thiện & add vào `group_bills` |
| Lưu trữ file | `storage/app/public` (`php artisan storage:link`) | Lưu ảnh bill chuyển khoản của khách & ảnh hóa đơn tổng của nhóm |
| Quy tắc tiền tệ | **Số nguyên VND (`unsignedBigInteger` / `bigInteger`)** | Không dùng số thực (`float`/`double`), lưu snapshot giá tại thời điểm đặt |

---

## 3. Danh mục tài liệu trong `.agents/`

1. **[BA_DESIGN.md](BA_DESIGN.md)** — Bảng thiết kế Business Analysis (BA v1.2): Quy trình End-to-End cho khách vãng lai (`awaiting_payment` -> QR -> Polling -> Webhook -> Bill nhóm), Business Rules, State Machines và Acceptance Criteria.
2. **[DATABASE_SCHEMA.md](DATABASE_SCHEMA.md)** — Sơ đồ ERD và đặc tả 8 bảng (`users`, `user_settings`, `menus`, `menu_items`, `orders`, `order_items`, `payment_transactions`, `group_bills`) cùng chuẩn payload SePay Webhook.
3. **[ARCHITECTURE_AND_ROUTES.md](ARCHITECTURE_AND_ROUTES.md)** — Cấu trúc thư mục Laravel, danh sách Routes (gồm `draft`, `pay`, `status` polling, `manual-confirm`, `cancel`, `/settings`, `/api/webhooks/sepay/{webhookToken}`), `ReconciliationService` và xử lý kỹ thuật.
4. **[DOCKER_AND_INFRA.md](DOCKER_AND_INFRA.md)** — Kiến trúc Docker (`PHP 8.4-FPM` + `MySQL 8.0`), cấu hình tích hợp Host Nginx/Certbot, biến môi trường `.env` và quy trình vận hành/kiểm thử.
