# Kiến trúc Laravel, Routes & Giao diện Blade (v1.2)

Tài liệu mô tả cấu trúc mã nguồn trong `/var/www/app`, bổ sung đầy đủ luồng **khách vãng lai lưu tạm đơn -> chọn thanh toán -> hiện QR -> polling nhận SePay webhook -> tự hoàn thiện vào bill nhóm**.

---

## 1. Cây thư mục Laravel dự kiến

```text
/var/www/app
├── .agents/                          # Tài liệu BA, DB, kiến trúc, Docker
├── docker/
│   └── php/
│       ├── Dockerfile                # PHP 8.4-FPM + extensions + UID/GID www-data (33)
│       └── php.ini                   # upload_max_filesize=10M, post_max_size=12M
├── docker-compose.yml                # Services: app (php-fpm:9000), db (mysql:8.0)
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuthController.php          # Register, Login (email/username), Logout
│   │   │   ├── UserSettingController.php   # Access Password, Ngân hàng mặc định, SePay config
│   │   │   ├── DashboardController.php     # Danh sách menu & thống kê nhanh
│   │   │   ├── MenuController.php          # Create, Store, Edit, Update, Toggle Open/Closed
│   │   │   ├── MenuItemController.php      # Store, Update, Destroy món trong menu
│   │   │   ├── PublicOrderController.php   # Chọn món, Lưu tạm (draft), Trang QR/Thanh toán, Polling status, Xác nhận tay/Hủy
│   │   │   ├── ReconcileController.php     # Tổng hợp món, cập nhật payment_status, ghép GD SePay, GroupBill
│   │   │   └── SepayWebhookController.php  # Nhận & xác thực SePay POST webhook -> hoàn thiện đơn/item/bill
│   │   └── Middleware/
│   │       └── EnsureAccessPassword.php    # Kiểm tra access_password khi user bật require_access_password
│   ├── Models/
│   │   ├── User.php
│   │   ├── UserSetting.php
│   │   ├── Menu.php
│   │   ├── MenuItem.php
│   │   ├── Order.php
│   │   ├── OrderItem.php
│   │   ├── PaymentTransaction.php
│   │   └── GroupBill.php
│   ├── Policies/
│   │   └── MenuPolicy.php                  # Kiểm tra quyền sở hữu menu ($menu->user_id === $user->id)
│   └── Services/
│       └── ReconciliationService.php       # Tự động hoàn thiện order/order_items & đồng bộ group_bills
├── database/
│   ├── migrations/
│   │   ├── ..._add_username_to_users_table.php
│   │   ├── ..._create_user_settings_table.php
│   │   ├── ..._create_menus_table.php
│   │   ├── ..._create_menu_items_table.php
│   │   ├── ..._create_orders_table.php
│   │   ├── ..._create_order_items_table.php
│   │   ├── ..._create_payment_transactions_table.php
│   │   └── ..._create_group_bills_table.php
│   └── database.sqlite
├── resources/
│   └── views/
│       ├── layouts/app.blade.php
│       ├── auth/{login,register,access-challenge}.blade.php
│       ├── settings/edit.blade.php         # Cài đặt Access Password, Ngân hàng & SePay Webhook
│       ├── dashboard.blade.php
│       ├── menus/{create,edit,reconcile}.blade.php
│       └── public/
│           ├── menu.blade.php              # Chọn món + Auto-save localStorage + Đơn của thiết bị này
│           ├── pay.blade.php               # Chọn thanh toán (VietQR / Thủ công) + Polling trạng thái webhook
│           └── order-status.blade.php      # Trang hoàn tất / Tra cứu đơn theo order_code
├── routes/
│   ├── web.php
│   └── api.php                             # Endpoint SePay Webhook + Polling JSON (nếu đặt ở web/api)
└── tests/
    └── Feature/
        ├── AuthAndSettingsTest.php
        ├── GuestDraftAndQrCheckoutTest.php
        ├── SepayWebhookTest.php
        └── ReconciliationTest.php
```

---

## 2. Bảng Routes chi tiết

### 2.1. Authentication & User Settings (`routes/web.php`)
| Method | URI | Name | Middleware | Controller@Method | Mô tả |
|---|---|---|---|---|---|
| `GET` | `/` | `home` | — | Redirect | Đã login -> `/dashboard`, chưa -> `/login` |
| `GET` | `/register` | `register` | `guest` | `AuthController@showRegister` | Form đăng ký |
| `POST` | `/register` | `register.store` | `guest` | `AuthController@register` | Tạo user + khởi tạo `user_settings` |
| `GET` | `/login` | `login` | `guest` | `AuthController@showLogin` | Form đăng nhập |
| `POST` | `/login` | `login.store` | `guest` | `AuthController@login` | Xác thực bằng `email` hoặc `username` |
| `POST` | `/logout` | `logout` | `auth` | `AuthController@logout` | Đăng xuất |
| `GET` | `/settings` | `settings.edit` | `auth` | `UserSettingController@edit` | Cài đặt Access Password, NH & SePay |
| `PUT` | `/settings` | `settings.update` | `auth` | `UserSettingController@update` | Lưu cấu hình (mã hóa `sepay_api_key`, hash `access_password`) |
| `POST` | `/settings/rotate-webhook` | `settings.rotate-webhook` | `auth` | `UserSettingController@rotateWebhookToken` | Tạo mới `sepay_webhook_token` |
| `GET` | `/access/verify` | `access.verify` | `auth` | `UserSettingController@showAccessChallenge` | Form nhập Access Password |
| `POST` | `/access/verify` | `access.verify.post` | `auth` | `UserSettingController@verifyAccessPassword` | Xác thực Access Password & mở khóa session |

### 2.2. Quản trị Menu, Món & Đối soát (`middleware('auth')` + `MenuPolicy`)
| Method | URI | Name | Extra Middleware | Controller@Method | Mô tả |
|---|---|---|---|---|---|
| `GET` | `/dashboard` | `dashboard` | — | `DashboardController@index` | Danh sách menu, thống kê đơn chính thức & tiền xác nhận |
| `GET` | `/menus/create` | `menus.create` | — | `MenuController@create` | Form tạo menu mới |
| `POST` | `/menus` | `menus.store` | — | `MenuController@store` | Lưu menu mới (kế thừa NH từ `user_settings`) |
| `GET` | `/menus/{menu}/edit` | `menus.edit` | — | `MenuController@edit` | Sửa menu, quản lý món & hóa đơn tổng |
| `PUT` | `/menus/{menu}` | `menus.update` | — | `MenuController@update` | Cập nhật thông tin menu |
| `POST` | `/menus/{menu}/toggle-status` | `menus.toggle-status` | `access.password` | `MenuController@toggleStatus` | Đóng chọn món / Mở khóa menu |
| `POST` | `/menus/{menu}/items` | `menus.items.store` | — | `MenuItemController@store` | Thêm món mới vào menu |
| `PUT` | `/menus/{menu}/items/{item}` | `menus.items.update` | — | `MenuItemController@update` | Sửa tên, giá, trạng thái còn/hết món |
| `DELETE` | `/menus/{menu}/items/{item}` | `menus.items.destroy` | — | `MenuItemController@destroy` | Xóa món (`order_items` cũ giữ snapshot) |
| `GET` | `/menus/{menu}/reconcile` | `menus.reconcile` | `access.password` | `ReconcileController@show` | Trang tổng hợp món, đơn, log SePay & đối soát |
| `PATCH` | `/menus/{menu}/orders/{order}/payment` | `menus.orders.payment` | `access.password` | `ReconcileController@updatePayment` | Cập nhật `payment_status`, `paid_amount` -> đồng bộ `order_items` & `group_bills` |
| `POST` | `/menus/{menu}/transactions/{transaction}/match` | `menus.transactions.match` | `access.password` | `ReconcileController@matchTransaction` | Ghép tay giao dịch SePay `unmatched` vào một `order` |
| `PUT` | `/menus/{menu}/group-bill` | `menus.group-bill.update` | `access.password` | `ReconcileController@upsertGroupBill` | Lưu hóa đơn tổng & tính lại `discrepancy_amount` |

### 2.3. Luồng Khách vãng lai & SePay Webhook
| Method | URI | Name | Auth / CSRF | Controller@Method | Mô tả |
|---|---|---|---|---|---|
| `GET` | `/m/{shareToken}` | `public.menu.show` | Public (cấp `guest_token` Cookie) | `PublicOrderController@show` | Chọn món + danh sách đơn trên thiết bị này |
| `POST` | `/m/{shareToken}/draft` | `public.menu.draft` | Public + CSRF | `PublicOrderController@saveDraft` | Lưu tạm (hoặc cập nhật đơn tạm `awaiting_payment` của `guest_token`) rồi redirect sang trang thanh toán |
| `GET` | `/m/{shareToken}/orders/{orderCode}/pay` | `public.menu.orders.pay` | Public (`guest_token` nếu đang `awaiting_payment`) | `PublicOrderController@showPayment` | Màn hình Chọn thanh toán + VietQR động + JS Polling 3s |
| `POST` | `/m/{shareToken}/orders/{orderCode}/manual-confirm` | `public.menu.orders.manual` | Public + CSRF | `PublicOrderController@manualConfirm` | Khách bấm "Tôi đã CK" / tải ảnh bill -> `pending_confirmation` + đồng bộ `group_bills` |
| `POST` | `/m/{shareToken}/orders/{orderCode}/cancel` | `public.menu.orders.cancel` | Public + CSRF | `PublicOrderController@cancelDraft` | Khách tự hủy đơn tạm (`awaiting_payment` -> `cancelled`) |
| `GET` | `/m/{shareToken}/orders/{orderCode}/status` | `public.menu.orders.status` | Public (JSON) | `PublicOrderController@pollStatus` | Endpoint JSON nhẹ cho JS Polling kiểm tra webhook đã hoàn thiện đơn chưa |
| `GET` | `/m/{shareToken}/orders/{orderCode}` | `public.menu.orders.show` | Public | `PublicOrderController@showOrder` | Trang chi tiết/hoàn tất & tra cứu đơn theo `order_code` |
| `POST` | `/api/webhooks/sepay/{webhookToken}` | `webhooks.sepay` | Không CSRF; Verify `Authorization: Apikey` | `SepayWebhookController@handle` | Nhận SePay webhook, hoàn thiện `orders`, `order_items` & cộng vào `group_bills` |

---

## 3. Chi tiết kỹ thuật Luồng Khách vãng lai & SePay Webhook

1. **Quản lý `guest_token` & Đơn lưu tạm (`PublicOrderController@saveDraft`):**
   - Nếu trình duyệt chưa có cookie `guest_token`, cấp 1 chuỗi ngẫu nhiên 40 ký tự (HttpOnly, SameSite=Lax, 30 ngày).
   - Nếu request gửi kèm `editing_order_code` khớp đơn đang ở `awaiting_payment` và đúng `guest_token` + menu đang mở -> cập nhật lại `order_items` và `total_amount` trên chính đơn đó (làm mới `expires_at = now()->addMinutes(60)`), **không tạo thêm đơn rác**.
   - Nếu là đơn tạm mới -> sinh `order_code` viết liền không dấu `-` theo tiền tố `user_settings.sepay_payment_prefix` (VD: `QR7K9M2P`), lưu `payment_status = 'awaiting_payment'`, chuyển sang `/m/{shareToken}/orders/{orderCode}/pay`.
2. **Hiển thị VietQR & Polling trạng thái (`pay.blade.php`):**
   - Tạo URL ảnh QR từ `menus.bank_code` + `menus.bank_account_number` (hoặc fallback `user_settings`):
     `https://qr.sepay.vn/img?acc={STK}&bank={BANK}&amount={TOTAL}&des={ORDER_CODE}&template=compact`
   - Vanilla JS chạy `setInterval` mỗi 3 giây (tối đa 15 phút hoặc dừng khi rời trang) gọi `GET /m/{shareToken}/orders/{orderCode}/status`.
   - Khi JSON trả về `payment_status === 'confirmed'`, JS tự cập nhật UI sang trạng thái **Hoàn tất** và xóa giỏ hàng tạm tương ứng trong `localStorage`.
3. **SePay Webhook hoàn thiện đơn & cộng vào `group_bills` (`SepayWebhookController` + `ReconciliationService`):**
   - Xác thực `sepay_webhook_token` + `Authorization: Apikey <key>` (`hash_equals`).
   - Kiểm tra idempotency bằng `payment_transactions.sepay_id`.
   - Tìm `Order` theo `order_code` (kể cả đang là `awaiting_payment` hoặc `pending_confirmation`) thuộc đúng `user_id`.
   - Cập nhật `orders` (`confirmed` / `mismatch`), cập nhật toàn bộ `order_items` (`paid` + `paid_at`), và gọi `ReconciliationService::syncGroupBill($menu)` để tính lại `total_ordered_amount`, `total_confirmed_amount`, `discrepancy_amount` trên `group_bills` (luôn loại trừ `awaiting_payment` và `cancelled`).
