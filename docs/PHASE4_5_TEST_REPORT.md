# Biên bản kiểm tra – Bookhub đợt 4 và 5

Ngày tạo: 01/12/2026

## Đã kiểm tra tĩnh
- PHP CLI: 8.4.24.
- Cú pháp PHP: 155/155 tệp PHP trong dự án qua `php -l`, không có lỗi cú pháp.
- Đối chiếu route: toàn bộ action controller được khai báo trong `routes/web.php` đều trỏ tới tệp và method tồn tại (0 lỗi).
- Các route mới cho nhà cung cấp, đơn mua, phiếu nhập, cách ly/sửa chữa, trưng bày, barcode và giỏ đặt mượn đã được khai báo.
- Đã kiểm tra cấu trúc ZIP và loại file `.env`, `vendor`, database SQLite mặc định khỏi gói bàn giao.

## Kiểm thử được bổ sung nhưng chưa chạy
`tests/Feature/ProcurementAndReservationCartTest.php` có 8 kiểm thử:
1. Phiếu nhập phải gửi duyệt/duyệt trước khi thay đổi tồn.
2. Cách ly, sửa chữa và thanh lý giữ nhất quán tồn vật lý/khả dụng.
3. Phân bổ trưng bày và thu hồi.
4. Giỏ đặt mượn nhiều sách lưu lịch riêng.
5. Đơn mua, nhận hàng từng phần và giới hạn số lượng theo đơn.
6. Hủy lượt đang giữ tự động thử chuyển lượt FIFO tiếp theo.
7. Đơn thuê áp dụng giá thuê theo chu kỳ 7 ngày.
8. Gửi chọn một phần giỏ giữ nguyên các dòng chưa chọn.
8. Gửi chọn một phần giỏ giữ nguyên các dòng chưa chọn.

## Chưa thể xác nhận trong môi trường tạo gói
- PHPUnit: chưa chạy vì gói nguồn không có `vendor/` và môi trường không có Composer.
- Migration trên MySQL: chưa chạy vì không có database Bookhub đích.
- Migration trên SQLite: chưa chạy vì PHP không có PDO SQLite driver.
- Kiểm thử giao diện trình duyệt: chưa chạy.
- Camera scan: chưa triển khai; tra cứu barcode/ISBN đã có, hỗ trợ máy quét USB kiểu bàn phím.

## Hướng dẫn an toàn
1. Sao lưu database.
2. Giữ nguyên `.env` hiện có.
3. Chạy `composer install`.
4. Chạy `php artisan migrate --pretend` và xác minh đúng database.
5. Chạy `php artisan migrate`.
6. Chạy `php artisan test`.
7. Không chạy `migrate:fresh` hoặc `db:wipe` trên dữ liệu đang dùng.
