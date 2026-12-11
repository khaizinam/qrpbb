# Bảng Thiết Kế Business Analysis (BA Design — v1.2)

**Dự án:** Web Đặt món cho Khách vãng lai, Thanh toán VietQR (SePay Webhook) & Đối soát hóa đơn theo nhóm  
**Domain:** `https://qr.khaizinam.io.vn`  
**Phiên bản tài liệu:** v1.2 (Hoàn thiện luồng khách vãng lai: lưu tạm đơn -> chọn thanh toán -> hiện QR -> polling nhận webhook -> hoàn tất & add vào bill nhóm)

---

## 1. Tác nhân hệ thống (Actors)

| Mã Actor | Tên vai trò | Mô tả | Yêu cầu đăng nhập / xác thực |
|---|---|---|---|
| **ACT-01** | **Chủ menu (Host / Organizer)** | Tạo tài khoản, cài đặt Access Password & thông tin SePay/ngân hàng (`user_settings`), tạo/sửa menu & món, mở/đóng đặt món, duyệt tay hoặc theo dõi webhook SePay và đối soát hóa đơn nhóm. | Laravel Auth (+ Access Password nếu bật) |
| **ACT-02** | **Khách vãng lai (Guest Participant)** | Không cần tài khoản. Mở link `/m/{shareToken}`, chọn món (lưu tạm tự động), chuyển sang màn hình thanh toán chọn phương thức (VietQR quét mã hoặc gửi bill), theo dõi hoàn tất tự động trên thiết bị. | Không đăng nhập (định danh qua `guest_token` Cookie) |
| **ACT-03** | **Hệ thống (System)** | Tính tiền theo snapshot, quản lý đơn lưu tạm `awaiting_payment` (không làm rác tổng hợp món), đối chiếu webhook, tự hoàn thiện `orders` + `order_items` và đồng bộ `group_bills`. | Nội bộ |
| **ACT-04** | **SePay Webhook** | Cổng biến động số dư gửi `HTTP POST` JSON khi có tiền chuyển vào tài khoản ngân hàng của chủ menu. | `webhook_token` trên URL + `Authorization: Apikey` |

---

## 2. Quy trình chuẩn cho Khách vãng lai (End-to-End Guest Checkout Flow)

```mermaid
flowchart TD
    G1["Khách mở /m/{shareToken}"] --> G2["Chọn món + nhập tên (Auto-save localStorage tránh mất khi F5)"]
    G2 --> G3["Bấm 'Lưu tạm & Chọn thanh toán'"]
    G3 --> G4["BE tạo/cập nhật đơn tạm (orders: awaiting_payment, order_code=QRxxxx, guest_token)"]
    G4 --> G5["Màn hình Thanh toán: Xem lại món / Sửa món / Chọn phương thức"]
    G5 -->|"Cách 1: Quét mã VietQR (Khuyên dùng)"| G6["Hiện ảnh QR động (STK + Bank + Số tiền + order_code) + Polling 3s"]
    G5 -->|"Cách 2: Gửi xác nhận thủ công / Ảnh bill"| G7["Khách bấm 'Tôi đã chuyển khoản' -> orders: pending_confirmation"]
    G6 --> G8["Khách quét QR trên app ngân hàng & chuyển khoản"]
    G8 --> W1["SePay gửi POST /api/webhooks/sepay/{webhookToken}"]
    W1 --> W2["BE verify Apikey + sepay_id + match order_code"]
    W2 --> W3["orders: confirmed; order_items: paid + paid_at"]
    W3 --> W4["ReconciliationService tự cộng vào group_bills"]
    W4 --> G9["Polling phát hiện confirmed -> Hiện màn hình Hoàn tất & Mã đơn"]
    G7 --> W4
```

### Tại sao thiết kế bước **Lưu tạm (`awaiting_payment`)** trước khi hiện QR?
1. **Có sẵn `order_code` & `total_amount` cố định để nhúng vào VietQR:** Ngân hàng & SePay Webhook cần nội dung chuyển khoản chứa đúng `order_code` (VD `QR8F3A2B`) thì backend mới đối chiếu tự động được 100%.
2. **Không làm rác bảng Tổng hợp món & Bill nhóm:** Đơn `awaiting_payment` (khi khách mới bấm xem QR rồi bỏ ngang chưa trả) **không được cộng** vào bảng tổng hợp gọi đồ và `group_bills.total_ordered_amount`. Chỉ khi khách chuyển tiền xong (Webhook về -> `confirmed`) hoặc bấm gửi bill thủ công (`pending_confirmation`), đơn mới chính thức đi vào tổng hợp & bill nhóm.
3. **Cho phép khách vãng lai sửa/hủy trước khi trả mà không sinh rác:** Trên thiết bị đó (`guest_token`), khách bấm **"Sửa lại món"** sẽ cập nhật thẳng vào chính đơn `awaiting_payment` hiện tại (giữ nguyên 1 `order_code`) thay vì tạo thêm đơn mới.

---

## 3. Quy tắc nghiệp vụ cốt lõi (Business Rules)

| Mã BR | Tên quy tắc | Chi tiết nghiệp vụ |
|---|---|---|
| **BR-01** | **Đơn vị tiền tệ nguyên VND** | Toàn bộ giá món, tổng đơn, thực nhận, hóa đơn tổng, phụ phí, giảm giá và chênh lệch lưu và tính bằng số nguyên VND (`BIGINT`). Không dùng số thực. |
| **BR-02** | **Snapshot giá & tên món** | Lưu `item_name_snapshot` và `unit_price_snapshot` vào `order_items` lúc tạo/cập nhật đơn tạm. Khi đơn đã thanh toán hoặc sang `pending_confirmation`, sửa/xóa món trên menu không làm đổi số tiền đơn cũ. |
| **BR-03** | **Tính tiền phía Server** | Server bỏ qua giá/tổng tiền từ client; tra cứu `price` từ `menu_items` thuộc đúng `menu_id` và chỉ nhận món `is_available = true`, `quantity >= 1`. |
| **BR-04** | **Trạng thái Mở / Đóng Menu** | Khi `is_open = false`, chặn tạo đơn tạm mới, chặn sửa đơn tạm và chặn gửi xác nhận thủ công. Kiểm tra `is_open` trong DB transaction (`lockForUpdate`). |
| **BR-05** | **Định danh khách vãng lai (`guest_token`)** | Mỗi trình duyệt khách được cấp 1 `guest_token` (Cookie HttpOnly 30 ngày). Khách chỉ được sửa/hủy đơn `awaiting_payment` khớp `guest_token` của mình. Trên `/m/{shareToken}`, hiển thị danh sách **"Đơn của bạn trên thiết bị này"** để khách mở lại QR hoặc xem kết quả nếu lỡ đóng tab. |
| **BR-06** | **Cài đặt riêng theo User (`user_settings`)** | Lưu `access_password_hash`, `require_access_password`, ngân hàng mặc định (`default_bank_code`, STK, chủ TK) và cấu hình SePay (`sepay_enabled`, `sepay_webhook_token`, `sepay_api_key` mã hóa, `sepay_account_number`, `sepay_sub_account`, `sepay_payment_prefix`, `sepay_auto_confirm`). |
| **BR-07** | **Mốc thanh toán cấp Đơn & cấp Item** | Lưu ở cả `orders.payment_status` và `order_items.payment_status` + `paid_at`. Khi đơn được xác nhận (qua SePay webhook hoặc chủ menu duyệt tay), toàn bộ `order_items` của đơn chuyển `paid` + `paid_at = now()`. |
| **BR-08** | **Xác thực & Đối chiếu SePay Webhook** | 1. Tìm `user_settings` qua `sepay_webhook_token`, kiểm tra `sepay_enabled = true`.<br>2. Verify header `Authorization: Apikey <key>` bằng `hash_equals`.<br>3. Kiểm tra `transferType === 'in'` và `accountNumber`/`subAccount`.<br>4. Chống trùng lặp (`idempotency`) bằng `payment_transactions.sepay_id` (UNIQUE).<br>5. Tìm `order` (kể cả đang ở `awaiting_payment` hay `pending_confirmation`) theo `order_code`:<br>   - Nếu `paid_amount >= total_amount` -> `orders = confirmed`, `order_items = paid` + `paid_at`, **tự động add vào Tổng hợp món & `group_bills`**.<br>   - Nếu `paid_amount < total_amount` -> `orders = mismatch`, `order_items = mismatch`.<br>   - *Ngoại lệ đóng menu muộn:* Nếu khách chuyển tiền thật sau khi menu đã đóng (`is_open = false`), tiền thật vẫn được ghi nhận vào `payment_transactions` và gắn cờ `reconcile_note = "Khách CK sau khi đóng menu"` để chủ menu biết xử lý/hoàn tiền, tuyệt đối không làm mất dấu tiền. |
| **BR-09** | **Công thức tổng hợp vào `group_bills`** | Chỉ tính các đơn có `payment_status IN ('pending_confirmation', 'confirmed', 'mismatch', 'unpaid')` (loại trừ `awaiting_payment` và `cancelled`):<br>- `total_ordered_amount` = $\sum \text{orders.total\_amount}$<br>- `total_confirmed_amount` = $\sum$ (`paid_amount ?? total_amount` với `confirmed`, cộng `paid_amount ?? 0` với `mismatch`)<br>- `final_bill_amount` = $\max(0, \text{actual\_bill\_amount} + \text{extra\_fee} - \text{discount\_amount})$<br>- `discrepancy_amount` = `total_confirmed_amount - final_bill_amount`. |
| **BR-10** | **Upload ảnh chứng từ** | Ảnh bill CK (`orders.receipt_image_path`) và hóa đơn nhóm (`group_bills.bill_image_path`) chỉ nhận `jpg, jpeg, png, webp` tối đa `5MB`, lưu trên `storage/app/public`. |

---

## 4. Vòng đời Đơn hàng của Khách vãng lai (`orders.payment_status`)

```mermaid
stateDiagram-v2
    [*] --> awaiting_payment: Khách bấm "Lưu tạm & Thanh toán"
    awaiting_payment --> awaiting_payment: Khách bấm "Sửa món" (menu còn mở)
    awaiting_payment --> cancelled: Khách hủy đơn tạm / hết hạn
    awaiting_payment --> confirmed: Nhận SePay Webhook khớp đủ tiền
    awaiting_payment --> mismatch: Nhận SePay Webhook thiếu tiền
    awaiting_payment --> pending_confirmation: Khách chọn "Xác nhận đã CK" / gửi bill thủ công
    pending_confirmation --> confirmed: SePay Webhook về sau hoặc Chủ menu duyệt
    pending_confirmation --> mismatch: Lệch số tiền
    pending_confirmation --> unpaid: Chủ menu đánh dấu chưa nhận tiền
    mismatch --> confirmed: Chuyển bù đủ tiền
```

---

## 5. Bảng đặc tả yêu cầu chức năng (Functional Requirements)

### FR-01: Đăng ký, Đăng nhập, Đăng xuất & Cài đặt User (`user_settings`)
- Đăng ký, đăng nhập (`email` hoặc `username`), tự tạo `user_settings` kèm `sepay_webhook_token`.
- Trang `/settings`: cài đặt Access Password (`require_access_password`), thông tin NH mặc định, và cấu hình SePay (`sepay_api_key`, `sepay_account_number`, `sepay_sub_account`, `sepay_payment_prefix`, URL webhook để copy lên SePay).

### FR-02: Dashboard của Chủ menu
- Danh sách menu: tên, ghi chú, trạng thái (`Đang mở` / `Đã đóng`), số đơn chính thức (không đếm đơn tạm `awaiting_payment`), số items đã thanh toán / tổng items, tổng tiền đã xác nhận, link chia sẻ + nút copy.

### FR-03: Tạo & Chỉnh sửa Menu, Danh sách món, Hóa đơn tổng
- Tạo/sửa menu (kế thừa NH từ `user_settings`), CRUD món (`menu_items`), nhập/lưu `group_bills`.

### FR-04: Trải nghiệm Đặt món & Thanh toán QR cho Khách vãng lai (`/m/{shareToken}`)
- **Bước 1 — Chọn món & Lưu tạm:**
  - Giao diện mobile-first: nhập tên khách (`localStorage` nhớ tên cho lần sau), tăng/giảm số lượng `+` / `-`, ghi chú từng món, giỏ hàng auto-save vào `localStorage` để F5 không mất.
  - Bấm **"Lưu tạm & Chọn thanh toán"** -> tạo/cập nhật đơn `awaiting_payment` với `order_code` (VD `QR8F3A2B`).
- **Bước 2 — Chọn phương thức thanh toán & Quét QR:**
  - Hiển thị tóm tắt đơn tạm + nút **"Sửa lại món"** / **"Hủy đơn tạm"**.
  - Tab/Lựa chọn thanh toán:
    1. **Quét mã VietQR (Khuyên dùng khi bật SePay):** Hiện ảnh QR (`https://qr.sepay.vn/img?acc=...&bank=...&amount=...&des=QR8F3A2B&template=compact`), STK, chủ TK, số tiền, nội dung CK + nút Copy nhanh. JS tự động polling `GET /m/{shareToken}/orders/{orderCode}/status` mỗi 3 giây.
    2. **Xác nhận chuyển khoản thủ công / Tải ảnh bill:** Cho phép nhập mã/ghi chú CK hoặc chụp/chọn ảnh bill -> gửi thành `pending_confirmation`.
- **Bước 3 — Hoàn tất:**
  - Ngay khi SePay Webhook về, polling trên trình duyệt khách nhận `confirmed` -> hiện badge **"Đã thanh toán thành công — Đã thêm vào bill nhóm"** + tóm tắt các món đã chốt `paid`.
- **Khi menu ĐÃ ĐÓNG:**
  - Khóa đặt mới & sửa đơn tạm; hiển thị danh sách **"Đơn của bạn trên thiết bị này"** và ô tra cứu theo `order_code`.

### FR-05: Trang Tổng hợp các món & Đối soát tiền (`/menus/{menu}/reconcile`)
- Bảo vệ bằng Access Password nếu user bật `require_access_password`.
- **Phần 1 — Tổng hợp theo món:** Gom nhóm `order_items` từ các đơn chính thức (loại trừ `awaiting_payment`, `cancelled`), hiển thị tổng số lượng, số lượng đã thanh toán (`paid`) vs chưa thanh toán, tổng tiền dự kiến.
- **Phần 2 — Danh sách đơn từng người & Log SePay:** Hiển thị từng đơn, mốc từng item, bill ảnh, `payment_method`, kèm tab/mục nhỏ xem đơn tạm `awaiting_payment` đang chờ khách quét (nếu cần) và danh sách giao dịch SePay `unmatched` để ghép tay.
- **Phần 3 — Đối soát hóa đơn nhóm:** Hiển thị và cập nhật `group_bills` (`total_ordered_amount`, `total_confirmed_amount`, `final_bill_amount`, `discrepancy_amount`).

### FR-06: Đóng chọn món & Mở khóa menu
- Chuyển `is_open = false` / `true` (có kiểm tra Access Password nếu bật).

---

## 6. Tiêu chí nghiệm thu bổ sung (Guest Flow & QR)

| ID | Kịch bản kiểm thử | Kết quả kỳ vọng |
|---|---|---|
| **AC-14** | Khách vãng lai chọn món, F5 trình duyệt trước khi bấm thanh toán | Giỏ hàng & tên khách vẫn được giữ lại nhờ `localStorage`. |
| **AC-15** | Khách bấm "Lưu tạm & Thanh toán" (tạo `awaiting_payment`), chưa chuyển tiền và bỏ ngang | Đơn `awaiting_payment` có `order_code` để hiện QR, nhưng **không** cộng vào Tổng hợp món và **không** cộng vào `group_bills.total_ordered_amount`. |
| **AC-16** | Từ màn hình QR của đơn tạm, khách bấm "Sửa lại món" và đổi số lượng | Cập nhật trực tiếp trên chính `order_code` cũ, không sinh đơn rác mới, số tiền trên QR cập nhật theo tổng mới. |
| **AC-17** | Khách quét mã QR chuyển khoản đúng `order_code` và số tiền -> SePay gửi webhook về BE | BE cập nhật `orders = confirmed`, `order_items = paid` + `paid_at`, tự đồng bộ vào `group_bills`, và polling trên màn hình khách tự chuyển sang trạng thái Hoàn tất trong vòng vài giây. |
| **AC-18** | Khách khác mở `/m/{shareToken}` không thể sửa hoặc hủy đơn tạm của khách A | Server kiểm tra `guest_token` Cookie và từ chối nếu không khớp. |
