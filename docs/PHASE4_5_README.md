# Bookhub – Đợt 4 và 5

## Chức năng mới
- Nhà cung cấp, đơn đặt mua sách, phiếu nhập nháp/chờ duyệt/duyệt.
- Nhận hàng theo đơn mua và chặn nhập vượt số lượng đặt.
- Cách ly sách hỏng, sửa chữa, tái nhập khả dụng hoặc thanh lý.
- Phân bổ trưng bày và thu hồi.
- Barcode/ISBN lookup; scanner USB keyboard wedge được hỗ trợ, camera chưa tích hợp.
- Giỏ đặt mượn nhiều đầu sách, chọn mượn/thuê, số lượng và lịch nhận/trả/giờ nhận theo từng dòng; giá thuê tính theo chu kỳ 7 ngày.
- FIFO thử chuyển lượt khi giữ chỗ được giải phóng.

## Cài đặt
1. Sao lưu database MySQL.
2. Giữ file `.env` hiện có.
3. Chạy `composer install`.
4. Chạy `php artisan migrate --pretend`, xác minh đúng database.
5. Chạy `php artisan migrate`.
6. Chạy `php artisan test`.
7. Chạy `php artisan serve`.
8. Chạy thêm `php artisan schedule:work` để tác vụ hết hạn/nhắc hạn chạy trên local.

Không chạy `migrate:fresh`, `db:wipe` trên dữ liệu thật.

## Kiểm thử
Các test mới nằm tại `tests/Feature/ProcurementAndReservationCartTest.php`.
Nếu môi trường không có `vendor`/driver DB thì cần chạy Composer và cấu hình MySQL hoặc SQLite trước khi xác nhận test.
