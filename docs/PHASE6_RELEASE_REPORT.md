# Bookhub Phase 6 – P6.1 Release Report

## Delivered

| Hạng mục | Kết quả |
|---|---|
| Vòng đời giao nhận | Bổ sung `pending`, `packed`, `shipped`, `in_transit`, `out_for_delivery`, `delivery_failed`, `delivered`, `received` |
| Nhật ký giao nhận | Bảng `shipping_events`, ghi từng chuyển trạng thái |
| Quản trị giao nhận | Trang lọc/tìm đơn và cập nhật đơn vị vận chuyển, mã vận đơn, người nhận, địa chỉ, phí và ghi chú |
| Độc giả xác nhận nhận sách | Route có middleware auth và kiểm tra đơn thuộc người dùng hiện tại |
| State transition | Kiểm tra trạng thái hợp lệ, transaction và row lock ở Service |
| Tính phí trả trễ | Đưa quy tắc 5.000 đồng/ngày/bản vào `PricingService`, cho phép cấu hình |
| Bảo toàn dữ liệu | Chỉ thêm migration; không xóa/đổi tên bảng và cột cũ |

## File chính

- `app/Services/ShippingWorkflowService.php`
- `app/Services/PricingService.php`
- `app/Http/Controllers/Admin/ShippingController.php`
- `app/Http/Controllers/ShippingConfirmationController.php`
- `app/Models/ShippingEvent.php`
- `database/migrations/2026_12_03_000001_add_shipping_lifecycle_to_borrow_orders.php`
- `resources/views/admin/shipping/index.blade.php`
- `tests/Feature/ShippingWorkflowTest.php`
- `tests/Unit/PricingServiceTest.php`

## Kiểm tra đã thực hiện

- PHP 8.4.24.
- `php -l` toàn bộ file PHP trong `app`, `database`, `routes`, `tests`: **không phát hiện lỗi cú pháp**.
- Đã rà soát khai báo route và các controller/method mới bằng mã nguồn.

## Kiểm tra chưa thể thực hiện trong môi trường đóng gói

- `vendor/` không có trong ZIP nguồn, do đó `php artisan route:list` và PHPUnit không chạy được (Artisan dừng ở bước require `vendor/autoload.php`).
- Chưa chạy migration trên MySQL thực tế.
- Chưa chạy browser/UI end-to-end.
- Chưa kết nối hãng vận chuyển, webhook, VNPay hoặc MoMo.

## Điều kiện nghiệm thu trên máy phát triển

1. `composer install`
2. `php artisan migrate --pretend`
3. `php artisan migrate`
4. `php artisan test --filter=ShippingWorkflowTest`
5. `php artisan test --filter=PricingServiceTest`
6. `php artisan route:list --path=admin/shipping`
7. Thử duyệt đơn, đóng gói, bàn giao, cập nhật vận chuyển, báo đã giao và xác nhận từ đúng tài khoản độc giả.
8. Thử đăng nhập tài khoản khác và xác nhận đơn không thuộc tài khoản đó; kết quả phải là 404.

P6.1 là bước hoàn thiện nền tảng giao nhận. Không tuyên bố đây là bản đã tích hợp đầy đủ toàn bộ chức năng SP-25; các hạng mục P6.2–P6.6 được ghi trong `PHASE6_P6.1.md`.
