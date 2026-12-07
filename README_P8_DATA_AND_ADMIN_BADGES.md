# Bookhub P8 – dữ liệu mẫu vận hành và thông báo quản trị

## Nội dung cập nhật

- Thêm `Phase8DemoOperationsSeeder` để bổ sung dữ liệu minh họa cho hàng chờ đặt trước, giao nhận, nhà cung cấp/đơn mua, phiếu nhập chờ duyệt, sửa chữa, hồ sơ độc giả, đặt cọc, phí phạt, hoàn tiền, giao dịch thanh toán, sổ cái và nhật ký.
- Seeder không chạy `migrate:fresh`, không xóa dữ liệu hiện có và không tự cộng/trừ tồn kho. Các phiếu nhập/sửa chữa tạo mới đều ở trạng thái chờ xử lý.
- Thêm bộ đếm chờ xử lý ở menu quản trị: đặt trước sách, đơn mượn/thuê, giao nhận, thanh toán, kho, mua hàng và hoàn tiền.
- Bộ đếm lấy trực tiếp từ database nên số sẽ giảm/tăng theo trạng thái nghiệp vụ sau khi tải lại trang quản trị.

## Cập nhật vào máy Windows

1. Sao lưu thư mục dự án và database trước khi cập nhật.
2. Giải nén gói cập nhật vào `C:\bookhub\Bookhub`, cho phép ghi đè file.
3. Giữ nguyên `.env`, `vendor`, `node_modules` và dữ liệu trong `storage` trên máy của bạn.
4. Chạy:

```powershell
cd C:\bookhub\Bookhub
php artisan optimize:clear
php artisan db:seed --class=Phase8DemoOperationsSeeder
```

Nếu Laravel báo thiếu bảng/cột, kiểm tra `php artisan migrate:status` trước. Chỉ chạy `php artisan migrate` khi xác nhận có migration đang pending; tuyệt đối không chạy `migrate:fresh` trên database đang sử dụng.

## Dữ liệu demo

Các mã demo có tiền tố `DEMO`, `RSV-DEMO`, `PO-DEMO`, `GR-DEMO`, `REP-DEMO`. Đây là dữ liệu phục vụ kiểm thử giao diện/nghiệp vụ, không phải giao dịch tiền thật. Không dùng tài khoản/mật khẩu demo trên môi trường công khai.

Tài khoản mẫu được tạo bởi `UserSeeder` nếu chưa có: `admin@example.test` (mật khẩu mặc định seeder: `Demo@12345`). Nếu tài khoản admin thực tế đã tồn tại, seeder không thay đổi mật khẩu của tài khoản đó.
