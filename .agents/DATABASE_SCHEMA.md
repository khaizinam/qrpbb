# Thiết kế Cơ sở dữ liệu (Database Schema & ERD — v1.2)

Toàn bộ migrations được viết bằng Laravel Schema Builder chuẩn để tương thích cả **MySQL 8.0 (Docker)** và **SQLite (`database/database.sqlite`)**.  
Mọi giá trị tiền tệ sử dụng kiểu số nguyên VND (`unsignedBigInteger` / `bigInteger`), không dùng `float`/`decimal`.

---

## 1. Sơ đồ quan hệ thực thể (ERD)

```mermaid
erDiagram
    USERS ||--o| USER_SETTINGS : configures
    USERS ||--o{ MENUS : creates
    USERS ||--o{ PAYMENT_TRANSACTIONS : owns
    MENUS ||--o{ MENU_ITEMS : contains
    MENUS ||--o{ ORDERS : receives
    MENUS ||--o| GROUP_BILLS : reconciles
    ORDERS ||--|{ ORDER_ITEMS : includes
    ORDERS ||--o{ PAYMENT_TRANSACTIONS : matched_by
    MENU_ITEMS ||--o{ ORDER_ITEMS : referenced_by

    USERS {
        bigint id PK
        string name
        string email UK
        string username UK
        string password
    }

    USER_SETTINGS {
        bigint id PK
        bigint user_id FK
        string access_password_hash
        boolean require_access_password
        string default_bank_code
        string default_bank_account_number
        string default_bank_account_name
        boolean sepay_enabled
        string sepay_webhook_token UK
        text sepay_api_key
        string sepay_account_number
        string sepay_sub_account
        string sepay_payment_prefix
        boolean sepay_auto_confirm
    }

    MENUS {
        bigint id PK
        bigint user_id FK
        string title
        text description
        string share_token UK
        string bank_code
        string bank_account_number
        string bank_account_name
        boolean is_open
        timestamp closed_at
    }

    MENU_ITEMS {
        bigint id PK
        bigint menu_id FK
        string name
        bigint price
        boolean is_available
        string note
        int sort_order
    }

    ORDERS {
        bigint id PK
        bigint menu_id FK
        string order_code UK
        string guest_token
        string customer_name
        bigint total_amount
        string payment_status
        string payment_method
        bigint paid_amount
        string transfer_reference
        string receipt_image_path
        text reconcile_note
        timestamp expires_at
        timestamp confirmed_at
    }

    ORDER_ITEMS {
        bigint id PK
        bigint order_id FK
        bigint menu_item_id FK
        string item_name_snapshot
        bigint unit_price_snapshot
        int quantity
        bigint line_total
        string payment_status
        timestamp paid_at
        string note
    }

    PAYMENT_TRANSACTIONS {
        bigint id PK
        bigint user_id FK
        bigint matched_order_id FK
        bigint sepay_id UK
        string gateway
        string account_number
        string sub_account
        string code
        text content
        string transfer_type
        bigint transfer_amount
        bigint accumulated
        string reference_code
        timestamp transaction_date
        string match_status
        json raw_payload
    }

    GROUP_BILLS {
        bigint id PK
        bigint menu_id FK
        bigint actual_bill_amount
        bigint extra_fee
        bigint discount_amount
        bigint final_bill_amount
        bigint total_ordered_amount
        bigint total_confirmed_amount
        bigint discrepancy_amount
        string bill_reference
        string bill_image_path
        text note
        timestamp last_reconciled_at
    }
```

---

## 2. Chi tiết các bảng & Migrations

### 2.1. `users` (Mở rộng từ migration mặc định `0001_01_01_000000_create_users_table.php`)
Migration bổ sung: `add_username_to_users_table`

| Cột | Kiểu Laravel | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `id()` | PK | Khóa chính |
| `name` | `string` | NOT NULL | Tên hiển thị |
| `email` | `string` | UNIQUE, NOT NULL | Email đăng nhập |
| `username` | `string` | UNIQUE, NULLABLE | Tên đăng nhập thay thế (tùy chọn) |
| `password` | `string` | NOT NULL | Mật khẩu đăng nhập đã hash |

---

### 2.2. `user_settings` (`create_user_settings_table`) — *Cài đặt Access Password & SePay từng user*

| Cột | Kiểu Laravel | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `id()` | PK | Khóa chính |
| `user_id` | `foreignId('user_id')` | UNIQUE, FK -> `users.id` (`cascadeOnDelete`) | User sở hữu cấu hình |
| `access_password_hash` | `string` | NULLABLE | Mật khẩu / PIN truy cập khu vực đối soát & thao tác nhạy cảm |
| `require_access_password` | `boolean` | DEFAULT `false` | Bật/tắt yêu cầu nhập `access_password` |
| `default_bank_code` | `string(50)` | NULLABLE | Mã / tên viết tắt ngân hàng chuẩn VietQR & SePay (VD: `Vietcombank`, `MB`, `TCB`) |
| `default_bank_account_number` | `string(50)` | NULLABLE | Số tài khoản nhận tiền mặc định |
| `default_bank_account_name` | `string(150)` | NULLABLE | Tên chủ tài khoản mặc định |
| `sepay_enabled` | `boolean` | DEFAULT `false` | Bật/tắt tự động xác nhận chuyển khoản qua SePay Webhook |
| `sepay_webhook_token` | `string(64)` | UNIQUE, NOT NULL | Token định danh endpoint webhook riêng của user: `/api/webhooks/sepay/{sepay_webhook_token}` |
| `sepay_api_key` | `text` | NULLABLE | API Key cấu hình trên SePay Dashboard (lưu bằng Laravel cast `'encrypted'`) |
| `sepay_account_number` | `string(50)` | NULLABLE | Số tài khoản ngân hàng liên kết SePay để đối chiếu `payload.accountNumber` |
| `sepay_sub_account` | `string(50)` | NULLABLE | Tài khoản ảo VA (nếu dùng) để đối chiếu `payload.subAccount` |
| `sepay_payment_prefix` | `string(20)` | DEFAULT `'QR'` | Tiền tố mã thanh toán (chỉ gồm chữ/số viết liền, không dấu `-`, VD: `QR`) |
| `sepay_auto_confirm` | `boolean` | DEFAULT `true` | Tự động chuyển đơn sang `confirmed`, hoàn thiện `order_items` và cộng vào `group_bills` |
| `created_at`, `updated_at` | `timestamps()` | | |

---

### 2.3. `menus` (`create_menus_table`)

| Cột | Kiểu Laravel | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `id()` | PK | Khóa chính |
| `user_id` | `foreignId('user_id')` | FK -> `users.id` (`cascadeOnDelete`), INDEX | Chủ sở hữu menu |
| `title` | `string(200)` | NOT NULL | Tên menu / đợt đặt món |
| `description` | `text` | NULLABLE | Ghi chú chung cho nhóm |
| `share_token` | `string(80)` | UNIQUE, NOT NULL | Slug/token đường dẫn `/m/{share_token}` |
| `bank_code` | `string(50)` | NULLABLE | Mã ngân hàng nhận tiền của menu (kế thừa từ `user_settings.default_bank_code`) |
| `bank_account_number` | `string(50)` | NULLABLE | STK nhận tiền của menu |
| `bank_account_name` | `string(150)` | NULLABLE | Chủ TK nhận tiền của menu |
| `is_open` | `boolean` | DEFAULT `true`, INDEX | `true`: đang mở, `false`: đã đóng |
| `closed_at` | `timestamp` | NULLABLE | Thời điểm đóng menu gần nhất |
| `created_at`, `updated_at` | `timestamps()` | | |

---

### 2.4. `menu_items` (`create_menu_items_table`)

| Cột | Kiểu Laravel | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `id()` | PK | Khóa chính |
| `menu_id` | `foreignId('menu_id')` | FK -> `menus.id` (`cascadeOnDelete`), INDEX | Thuộc menu nào |
| `name` | `string(200)` | NOT NULL | Tên món ăn / đồ uống |
| `price` | `unsignedBigInteger` | NOT NULL | Giá hiện tại (VND nguyên) |
| `is_available` | `boolean` | DEFAULT `true` | `true`: Còn món, `false`: Hết món |
| `note` | `string(255)` | NULLABLE | Ghi chú món (size, topping...) |
| `sort_order` | `unsignedInteger` | DEFAULT `0` | Thứ tự hiển thị |
| `created_at`, `updated_at` | `timestamps()` | | |

---

### 2.5. `orders` (`create_orders_table`) — *Hỗ trợ lưu tạm cho khách vãng lai*

| Cột | Kiểu Laravel | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `id()` | PK | Khóa chính |
| `menu_id` | `foreignId('menu_id')` | FK -> `menus.id` (`cascadeOnDelete`), INDEX | Thuộc menu nào |
| `order_code` | `string(32)` | UNIQUE, NOT NULL | Mã đơn viết liền không dấu `-` (VD: `QR8F3A2B`) làm nội dung CK & QR |
| `guest_token` | `string(64)` | NULLABLE, INDEX | Token định danh trình duyệt khách vãng lai (lưu Cookie HttpOnly) để khách tự xem/sửa/hủy đơn lưu tạm của chính mình |
| `customer_name` | `string(120)` | NOT NULL | Tên / biệt danh người đặt |
| `total_amount` | `unsignedBigInteger` | NOT NULL | Tổng tiền đơn (VND) |
| `payment_status` | `string(32)` | DEFAULT `'awaiting_payment'`, INDEX | `awaiting_payment` / `pending_confirmation` / `confirmed` / `mismatch` / `unpaid` / `cancelled` |
| `payment_method` | `string(32)` | DEFAULT `'sepay_qr'` | `sepay_qr` (quét QR chờ SePay) / `sepay_webhook` (đã khớp tự động) / `manual` (gửi bill/duyệt tay) |
| `paid_amount` | `unsignedBigInteger` | NULLABLE | Số tiền thực tế đã nhận |
| `transfer_reference` | `string(255)` | NULLABLE | Mã giao dịch (`referenceCode` từ SePay hoặc ghi chú CK) |
| `receipt_image_path` | `string(255)` | NULLABLE | Path ảnh bill CK trong `storage/app/public` |
| `reconcile_note` | `text` | NULLABLE | Ghi chú đối soát của chủ menu / hệ thống |
| `expires_at` | `timestamp` | NULLABLE, INDEX | Hạn thanh toán đơn tạm (`awaiting_payment`), mặc định +60 phút |
| `confirmed_at` | `timestamp` | NULLABLE | Thời điểm xác nhận nhận đủ tiền |
| `created_at`, `updated_at` | `timestamps()` | | |

**Ý nghĩa các trạng thái `orders.payment_status`:**
- `awaiting_payment`: **Đơn lưu tạm** của khách vãng lai để chốt danh sách món, sinh `order_code` và hiển thị mã QR thanh toán. **Chưa** tính vào tổng hợp món đặt quán / `group_bills`.
- `pending_confirmation`: Khách đã chọn xác nhận chuyển khoản thủ công (hoặc tải bill) chờ chủ menu duyệt — **đã** tính vào tổng hợp món & `total_ordered_amount`.
- `confirmed`: Đã nhận đủ tiền (tự động từ SePay Webhook hoặc chủ menu duyệt tay) — **đã** hoàn thiện item & cộng vào `total_confirmed_amount` của `group_bills`.
- `mismatch`: Đã nhận tiền nhưng lệch số tiền so với `total_amount`.
- `unpaid`: Chủ menu đánh dấu chưa chuyển (từ đơn đã gửi).
- `cancelled`: Khách tự hủy đơn lưu tạm (hoặc đơn tạm hết hạn chưa thanh toán).

---

### 2.6. `order_items` (`create_order_items_table`) — *Mốc thanh toán theo từng item*

| Cột | Kiểu Laravel | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `id()` | PK | Khóa chính |
| `order_id` | `foreignId('order_id')` | FK -> `orders.id` (`cascadeOnDelete`), INDEX | Thuộc đơn nào |
| `menu_item_id` | `foreignId('menu_item_id')` | NULLABLE, FK -> `menu_items.id` (`nullOnDelete`) | Liên kết mềm để không mất dữ liệu khi xóa món |
| `item_name_snapshot` | `string(200)` | NOT NULL | Tên món chốt tại thời điểm đặt |
| `unit_price_snapshot` | `unsignedBigInteger` | NOT NULL | Đơn giá (VND) chốt tại thời điểm đặt |
| `quantity` | `unsignedInteger` | NOT NULL | Số lượng đặt (`>= 1`) |
| `line_total` | `unsignedBigInteger` | NOT NULL | `quantity * unit_price_snapshot` |
| `payment_status` | `string(32)` | DEFAULT `'awaiting_payment'`, INDEX | `awaiting_payment` / `pending_confirmation` / `paid` / `mismatch` / `unpaid` / `cancelled` |
| `paid_at` | `timestamp` | NULLABLE | Mốc thời gian item được xác nhận đã thanh toán |
| `note` | `string(255)` | NULLABLE | Ghi chú riêng cho món |
| `created_at`, `updated_at` | `timestamps()` | | |

---

### 2.7. `payment_transactions` (`create_payment_transactions_table`) — *Log & Đối chiếu SePay Webhook*

| Cột | Kiểu Laravel | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `id()` | PK | Khóa chính |
| `user_id` | `foreignId('user_id')` | FK -> `users.id` (`cascadeOnDelete`), INDEX | Chủ tài khoản nhận webhook |
| `matched_order_id` | `foreignId('matched_order_id')` | NULLABLE, FK -> `orders.id` (`nullOnDelete`), INDEX | Đơn hàng đã được ghép khớp |
| `sepay_id` | `unsignedBigInteger` | UNIQUE, NOT NULL | Trường `id` từ payload SePay — khóa chống trùng lặp khi retry |
| `gateway` | `string(80)` | NOT NULL | Tên ngân hàng (`Vietcombank`, `MBBank`, `TPBank`,...) |
| `account_number` | `string(50)` | NOT NULL | Trường `accountNumber` từ SePay |
| `sub_account` | `string(50)` | NULLABLE | Trường `subAccount` (VA) từ SePay |
| `code` | `string(64)` | NULLABLE, INDEX | Trường `code` (mã thanh toán SePay bóc tách) |
| `content` | `text` | NOT NULL | Trường `content` (nội dung chuyển khoản gốc) |
| `transfer_type` | `string(16)` | NOT NULL | `in` (tiền vào) / `out` (tiền ra) |
| `transfer_amount` | `unsignedBigInteger` | NOT NULL | Trường `transferAmount` (số tiền VND) |
| `accumulated` | `unsignedBigInteger` | NULLABLE | Trường `accumulated` (số dư sau GD) |
| `reference_code` | `string(120)` | NULLABLE | Trường `referenceCode` (mã tham chiếu ngân hàng) |
| `transaction_date` | `timestamp` | NULLABLE | Trường `transactionDate` (`YYYY-MM-DD HH:MM:SS`) |
| `match_status` | `string(32)` | DEFAULT `'unmatched'`, INDEX | `matched_paid` / `matched_mismatch` / `unmatched` / `ignored_outgoing` |
| `raw_payload` | `json` | NOT NULL | Toàn bộ JSON payload gốc từ SePay để audit |
| `created_at`, `updated_at` | `timestamps()` | | |

---

### 2.8. `group_bills` (`create_group_bills_table`) — *Hóa đơn tổng & Snapshot đối soát*

| Cột | Kiểu Laravel | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `id()` | PK | Khóa chính |
| `menu_id` | `foreignId('menu_id')` | UNIQUE, FK -> `menus.id` (`cascadeOnDelete`) | Quan hệ 1-1 với menu |
| `actual_bill_amount` | `unsignedBigInteger` | DEFAULT `0` | Tổng hóa đơn gốc từ quán |
| `extra_fee` | `unsignedBigInteger` | DEFAULT `0` | Phí ship / phụ phí |
| `discount_amount` | `unsignedBigInteger` | DEFAULT `0` | Giảm giá / voucher |
| `final_bill_amount` | `unsignedBigInteger` | DEFAULT `0` | `max(0, actual_bill_amount + extra_fee - discount_amount)` |
| `total_ordered_amount` | `unsignedBigInteger` | DEFAULT `0` | Tổng tiền các đơn đã đặt chính thức (loại trừ `awaiting_payment` và `cancelled`) |
| `total_confirmed_amount` | `unsignedBigInteger` | DEFAULT `0` | Tổng tiền đã xác nhận nhận (tự đồng bộ khi webhook SePay hoặc duyệt tay) |
| `discrepancy_amount` | `bigInteger` | DEFAULT `0` | `total_confirmed_amount - final_bill_amount` |
| `bill_reference` | `string(120)` | NULLABLE | Mã hóa đơn / đơn giao hàng |
| `bill_image_path` | `string(255)` | NULLABLE | Ảnh hóa đơn tổng trong `storage/app/public` |
| `note` | `text` | NULLABLE | Ghi chú hóa đơn tổng |
| `last_reconciled_at` | `timestamp` | NULLABLE | Mốc cập nhật đối soát gần nhất |
| `created_at`, `updated_at` | `timestamps()` | | |
