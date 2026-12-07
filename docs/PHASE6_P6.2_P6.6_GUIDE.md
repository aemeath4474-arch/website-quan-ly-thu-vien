# Bookhub Phase 6 – P6.2 đến P6.6

Bản này tiếp tục từ Bookhub Phase 6 P6.1. Các thay đổi là bổ sung theo hướng incremental; không xóa bảng nghiệp vụ hiện hữu và không thay thế dữ liệu cũ.

## P6.2 – Giao nhận mở rộng

- Mở rộng vòng đời giao sách và trả sách: `received → return_requested → return_shipped → return_in_transit → return_received`.
- Lưu mã vận đơn chiều đi/chiều về, mốc thời gian và nhật ký từng trạng thái.
- Cho độc giả gửi yêu cầu trả sách sau khi xác nhận đã nhận.
- Nhân viên tải ảnh/tài liệu minh chứng giao nhận (JPG/PNG/PDF, tối đa 5 MB); file lưu ở private local storage, không public trực tiếp.
- Có endpoint webhook vận chuyển tổng quát `POST /api/v1/shipping/webhook`, xác thực HMAC SHA-256 qua `X-Bookhub-Signature`.
- Có ShippingRateService dạng adapter. Vì mỗi hãng vận chuyển có API/schema khác nhau, endpoint báo giá phải được cấu hình và ánh xạ theo hợp đồng của nhà cung cấp; không giả định đã tích hợp GHN/GHTK/Viettel Post.

### Cấu hình vận chuyển

```env
SHIPPING_WEBHOOK_SECRET=secret-do-he-thong-tu-sinh
SHIPPING_QUOTE_URL=https://api-nha-van-chuyen.example/quote
SHIPPING_API_TOKEN=token-do-nha-van-chuyen-cap
```

Hợp đồng báo giá adapter gửi JSON gồm `from`, `to`, `weight_gram`, `declared_value`; phản hồi cần có `fee` (số), có thể có `service_name`, `estimated_days`, `provider`.
Webhook nhận `tracking_number`, `status`, `description`, `location`. Chỉ chấp nhận trạng thái nằm trong whitelist và đúng chữ ký.

## P6.3 – Tài chính và thanh toán

- PricingService tập trung tính tiền thuê theo ngày, tiền cọc, phí trả trễ, phí hư hỏng và số tiền cọc có thể hoàn.
- Tạo khoản cọc gắn với đơn và tạo Payment pending tương ứng để sử dụng luồng thanh toán hiện có.
- Ghi nhận khoản phạt/bồi thường; xác nhận thu tiền mặt sẽ tạo Payment tương ứng, chống thu trùng khi khoản phạt đã paid.
- Tạo yêu cầu hoàn tiền, phê duyệt/từ chối và lưu mã tham chiếu giao dịch hoàn.
- PaymentGatewayService hỗ trợ khởi tạo VNPay và MoMo theo cấu hình môi trường; callback kiểm tra chữ ký và số tiền trước khi đánh dấu Payment completed.
- Không tự động gọi lệnh hoàn tiền tại cổng thanh toán. Trạng thái `approved` chỉ là được duyệt nghiệp vụ; nhân viên cần thực hiện lệnh hoàn tiền trên cổng/ngân hàng rồi lưu mã tham chiếu.
- WalletService cung cấp ledger credit/debit có transaction lock, reference duy nhất và kiểm tra số dư; API chỉ đọc số dư/lịch sử, chưa mở nạp/rút ví cho khách.

### Cấu hình thanh toán

```env
VNPAY_URL=
VNPAY_TMN_CODE=
VNPAY_HASH_SECRET=
VNPAY_RETURN_URL=https://domain-cua-ban/payments/vnpay/return
# Cấu hình URL IPN tại cổng merchant: https://domain-cua-ban/payments/vnpay/ipn
MOMO_ENDPOINT=
MOMO_PARTNER_CODE=
MOMO_ACCESS_KEY=
MOMO_SECRET_KEY=
MOMO_RETURN_URL=https://domain-cua-ban/payments/momo/return
MOMO_IPN_URL=https://domain-cua-ban/payments/momo/ipn
```

Để trống cấu hình thì gateway không khởi tạo giao dịch thực. Chỉ thử nghiệm bằng merchant sandbox do nhà cung cấp cấp; không commit `.env`.

## P6.4 – Độc giả, vai trò và kiểm toán

- Bổ sung reader profile, mã thẻ, CCCD (nếu nghiệp vụ thực sự cần), ngày sinh, trạng thái thẻ và hạn thẻ.
- Bổ sung roles, permissions, role_user, permission_role; seeder `Phase6AccessSeeder` tạo vai trò Thủ thư, Nhân viên kho, Tài chính, Xử lý đơn và các quyền mẫu.
- Bổ sung PermissionMiddleware và `User::hasPermission()`.
- Ghi audit log cho thay đổi trạng thái giao nhận, tải minh chứng, phân vai trò và thu khoản phạt.

Lưu ý: các route quản trị cũ vẫn được bảo vệ bởi middleware `admin` để không vô tình mở toàn bộ back-office cho nhân viên. Vai trò mới là nền tảng phân quyền; muốn cấp quyền truy cập từng màn hình cho nhân viên cần chuyển từng route sang permission middleware có chủ đích và kiểm thử theo vai trò trước khi bật production.

## P6.5 – Báo cáo

- Dashboard báo cáo theo khoảng ngày: đơn phát sinh, đơn đang mượn, thanh toán hoàn tất, đơn quá hạn và vị trí tồn thấp.
- Xuất CSV UTF-8 BOM cho đơn hàng, thanh toán và tồn kho; dữ liệu được chunk để tránh tải toàn bộ bảng vào RAM.
- Chưa tạo PDF/XLSX vì dự án hiện không khai báo thư viện tương ứng; có thể bổ sung sau khi chốt định dạng báo cáo.

## P6.6 – API và tích hợp mobile

- Người dùng tạo API token tại Hồ sơ cá nhân. Token chỉ hiển thị một lần, lưu dưới dạng SHA-256 hash và mặc định hết hạn sau 90 ngày.
- API bearer token, giới hạn 60 request/phút:
  - `GET /api/v1/me`
  - `GET /api/v1/books?q=...`
  - `GET /api/v1/orders`
  - `GET /api/v1/orders/{id}` (chỉ đơn của chính người dùng)
  - `GET /api/v1/notifications`
  - `GET /api/v1/wallet`
- Thu hồi token tại Hồ sơ cá nhân hoặc trang quản trị API tokens.
- API wallet chỉ đọc. API không cung cấp endpoint thanh toán, nạp ví hay thay đổi trạng thái đơn.

## Cập nhật an toàn

1. Sao lưu database và thư mục `storage/app` trước khi cập nhật.
2. Giải nén bản Phase 6 lên bản sao dự án hiện tại trước; kiểm tra diff, không chép đè `.env`, `storage`, ảnh tải lên hoặc dữ liệu người dùng.
3. Cài dependencies bằng `composer install` trên máy triển khai.
4. Cấu hình `.env` cho các nhà cung cấp nếu đã có tài khoản và endpoint thật.
5. Chạy `php artisan migrate` (KHÔNG chạy `migrate:fresh`).
6. Chạy `php artisan db:seed --class=Phase6AccessSeeder` để tạo vai trò/quyền mẫu.
7. Kiểm tra `php artisan route:list`, `php artisan test`, và chạy kiểm thử sandbox trước production.
8. Cấu hình backup, HTTPS, queue/scheduler và giám sát log.

## Giới hạn đã biết / cần kiểm thử tích hợp

- Chưa thể xác nhận kết nối VNPay/MoMo/nhà vận chuyển vì chưa có merchant credentials và API contract thực tế.
- MoMo/VNPay callback phải được kiểm thử sandbox theo đúng tài liệu merchant hiện hành, bao gồm retry, callback lặp, sai chữ ký, sai amount và timeout.
- Yêu cầu trả sách chỉ ghi nhận luồng vận chuyển trả; nhân viên vẫn phải kiểm tra tình trạng và dùng nghiệp vụ trả sách/kho hiện có để cập nhật tồn. Không tự động nhập lại tồn khi webhook báo đã nhận.
- Hoàn tiền mới có workflow duyệt và lưu tham chiếu; chưa tự động phát lệnh refund.
- Wallet ledger có service và API đọc, chưa có UI nạp/rút hoặc đối soát wallet.
- Chưa chạy được PHPUnit/Artisan trong môi trường đóng gói vì không có thư mục `vendor`; cần chạy sau `composer install`.
