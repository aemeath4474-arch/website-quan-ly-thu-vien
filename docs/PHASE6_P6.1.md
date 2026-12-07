# Bookhub Phase 6 – P6.1: Hoàn thiện vòng đời giao nhận

## 1. Mục tiêu và nguyên tắc

P6.1 là bản nâng cấp tăng cường theo hướng incremental trên Bookhub Phase 4–5. Giữ Laravel 12, giao diện hiện tại, `borrow_orders`, `borrow_order_items`, `payments`, các Service kho/đặt trước và toàn bộ dữ liệu cũ. Không thay thế dự án bằng cấu trúc SP-25, không đổi tên bảng cũ và không xóa dữ liệu.

Đối chiếu SP-25 cho thấy Bookhub đã có luồng mượn/trả nội bộ nhưng thiếu nhật ký và trạng thái giao nhận. P6.1 triển khai phần nền tảng giao nhận theo hướng có kiểm soát:

- Thông tin người nhận, địa chỉ giao, đơn vị vận chuyển, mã vận đơn và phí giao.
- Trạng thái đóng gói, bàn giao, đang vận chuyển, đang giao, giao thất bại, đơn vị báo đã giao và người mượn xác nhận đã nhận.
- Nhật ký sự kiện theo từng đơn, có người thao tác, thời điểm, vị trí và mô tả.
- Kiểm tra chuyển trạng thái ở Service, khóa đơn trong transaction và từ chối chuyển trạng thái không hợp lệ.
- Người mượn chỉ được xác nhận nhận sách đối với đơn thuộc tài khoản của mình.

## 2. Luồng nghiệp vụ mới

```text
Đơn mượn được nhân viên duyệt
        |
        v
shipping_status = pending
        |
        v
Đóng gói (packed)
        |
        v
Bàn giao đơn vị vận chuyển (shipped)
        |
        v
Đang vận chuyển (in_transit)
        |
        +------> Đang giao (out_for_delivery)
        |                 |
        |                 +----> Giao thất bại (delivery_failed)
        |                 |             |
        |                 |             +----> quay lại in_transit/out_for_delivery
        |                 |
        |                 +----> Đơn vị báo đã giao (delivered)
        |
        +------> Giao thất bại / Đơn vị báo đã giao
                              |
                              v
                 Người mượn xác nhận (received)
```

Mỗi chuyển trạng thái được ghi vào `shipping_events`. Việc xác nhận nhận hàng không tự động thay đổi số lượng tồn kho; tồn kho chỉ thay đổi ở nghiệp vụ duyệt mượn/trả hiện hữu.

## 3. Thành phần thay đổi

### Backend
- `ShippingWorkflowService`: kiểm soát state transition, transaction, lock đơn và ghi sự kiện.
- `Admin/ShippingController`: danh sách đơn cần giao nhận và cập nhật trạng thái bởi admin.
- `ShippingConfirmationController`: endpoint người dùng xác nhận đã nhận sách, kiểm tra quyền sở hữu đơn.
- `ShippingEvent`: model nhật ký giao nhận.
- `BorrowOrder`: bổ sung quan hệ `shippingEvents` và các trường giao nhận.
- `PricingService`: tập trung phép tính phí trả trễ; giữ mức mặc định 5.000 đồng/ngày/bản như logic cũ.

### Database
Migration mới: `2026_12_03_000001_add_shipping_lifecycle_to_borrow_orders.php`
- Bổ sung cột giao nhận vào `borrow_orders`.
- Tạo `shipping_events` có khóa ngoại và chỉ mục theo đơn/thời gian.
- Không sửa/xóa cột nghiệp vụ cũ.
- Đơn hiện hữu nhận mặc định `shipping_status = not_required`; vẫn có thể bắt đầu quy trình bằng bước `packed` khi cần.

### Frontend
- Thêm mục **Giao nhận** trong menu quản trị.
- Trang `/admin/shipping` lọc theo trạng thái, tìm theo mã đơn/mã vận đơn/tên độc giả và cập nhật sự kiện.
- Trang chi tiết đơn hiển thị nhật ký giao nhận.
- Trang đơn của độc giả hiển thị trạng thái và nút xác nhận đã nhận khi đơn vị vận chuyển báo đã giao.

## 4. Quy tắc an toàn

- Mọi chuyển trạng thái đều được xác thực trong Service; không tin trạng thái gửi từ trình duyệt.
- Khóa bản ghi đơn bằng `lockForUpdate()` trong transaction để tránh hai thao tác đồng thời.
- Không cho phép bỏ qua bước hoặc xác nhận `received` khi chưa có `delivered`.
- Người dùng không thể xác nhận đơn của tài khoản khác (404).
- Nhật ký không bị ghi đè; mỗi lần chuyển trạng thái tạo một dòng mới.
- P6.1 không tích hợp API hãng vận chuyển và không tự thu phí ship. Carrier, mã vận đơn và phí giao hiện được nhân viên nhập thủ công. Chỉ tích hợp API sau khi chốt nhà cung cấp, credential, webhook và quy tắc phí.

## 5. Kiểm thử bổ sung

- `tests/Feature/ShippingWorkflowTest.php`: chuỗi trạng thái hợp lệ, ghi nhật ký và metadata; chặn chuyển trạng thái sai; chặn giao nhận khi đơn còn pending.
- `tests/Unit/PricingServiceTest.php`: phí trễ theo số ngày, số bản và cấu hình; không thu phí nếu trả đúng hạn.

## 6. Cài đặt / cập nhật

1. Sao lưu thư mục dự án và database.
2. Giữ nguyên `.env` đang chạy.
3. Giải nén gói P6.1; chép các file mới và file đã cập nhật vào dự án, không xóa thư mục `storage` hoặc dữ liệu người dùng.
4. Chạy `composer install` nếu môi trường chưa có dependencies.
5. Kiểm tra `.env` trỏ đúng database và sao lưu đã hoàn tất.
6. Chạy `php artisan migrate --pretend` để xem trước migration.
7. Nếu đúng database, chạy `php artisan migrate`.
8. Chạy `php artisan test --filter=ShippingWorkflowTest` và `php artisan test --filter=PricingServiceTest`.
9. Đăng nhập admin, mở **Giao nhận**, thử một đơn đã duyệt; kiểm tra nhật ký trong chi tiết đơn.
10. Đăng nhập tài khoản độc giả sở hữu đơn, xác nhận đã nhận sau khi admin chuyển trạng thái `delivered`.

**Không chạy** `migrate:fresh`, `db:wipe` hoặc xóa database.

## 7. Những phần so với SP-25 còn để ở các P6.x tiếp theo

P6.1 hoàn thiện lớp workflow giao nhận nội bộ, chưa tuyên bố hoàn tất mọi khoảng cách với SP-25. Các hạng mục tiếp theo cần thực hiện sau khi xác nhận P6.1 chạy ổn định:

- P6.2: tích hợp nhà vận chuyển thực tế, webhook, retry, idempotency, phí vận chuyển tự động và ảnh minh chứng giao/nhận/trả.
- P6.3: mô hình tài chính đầy đủ gồm tiền cọc, công nợ, phí phạt, bồi thường, hoàn tiền và sổ giao dịch; không tạo ví trước khi chốt chính sách nghiệp vụ.
- P6.4: phân quyền chi tiết, hồ sơ/thẻ độc giả, vai trò thủ thư/nhân viên kho/kế toán và audit log.
- P6.5: báo cáo đa chiều và xuất Excel/PDF.
- P6.6: API mobile, thông báo realtime, tích hợp email và tìm kiếm nâng cao.

Các hạng mục trên cần được phát triển theo migration bổ sung, không sao chép nguyên migration hay bảng của SP-25 vì hai dự án có mô hình dữ liệu khác nhau.

## 8. Giới hạn xác minh trong gói bàn giao

Gói nguồn đầu vào không có thư mục `vendor`; do đó không thể chạy Laravel Artisan, PHPUnit, migration thực tế hoặc kiểm thử browser trong môi trường đóng gói này. PHP lint được chạy cho toàn bộ file PHP trong `app`, `database`, `routes`, `tests`. Kiểm thử Feature/Unit đã được viết nhưng cần chạy trên máy phát triển có Composer dependencies và database test. Cần chạy `migrate --pretend` trước khi cập nhật database thật.
