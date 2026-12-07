# Bookhub P8 – Hotfix ghi nhận

## Lỗi 404 khi gửi yêu cầu từ giỏ đặt mượn

Nguyên nhân: route động `POST /gio-dat-muon/{book}` được khai báo trước route tĩnh
`POST /gio-dat-muon/gui-yeu-cau`. Chuỗi `gui-yeu-cau` có thể bị hiểu là tham số
`{book}`; implicit model binding không tìm thấy Book tương ứng và trả về 404 trước
khi `ReservationCartController::checkout()` được gọi.

Đã sửa trong `routes/web.php`: đưa route tĩnh `/gui-yeu-cau` lên trước route động
`/{book}`.

Đã thêm `tests/Feature/ReservationCartRouteTest.php` để bảo đảm URL POST checkout
được phân giải tới `ReservationCartController@checkout`.

Đã bỏ đoạn log chẩn đoán `BOOKHUB_CHECKOUT_REACHED` tạm thời khỏi Controller.

## Kiểm tra đã thực hiện trong môi trường đóng gói

- `php -l` thành công với 168 file PHP thuộc app, routes, database, tests, bootstrap và config.
- `php artisan route:list --path=gio-dat-muon` hiển thị đủ 5 route.
- Kiểm tra route matcher qua Tinker: `/gio-dat-muon/gui-yeu-cau` POST phân giải tới
  `reservation-cart.checkout` / `ReservationCartController@checkout`.

## Giới hạn kiểm thử

Không chạy được PHPUnit trong môi trường kiểm tra này do thiếu PHP extensions `dom`,
`mbstring` và `xmlwriter`. Hãy chạy lại `php artisan test` trên máy phát triển có đủ
extensions sau khi áp dụng bản cập nhật.

## Cập nhật trên máy Windows

1. Sao lưu thư mục Bookhub hiện tại.
2. Giải nén ZIP này vào thư mục dự án hiện tại, cho phép ghi đè các file trùng tên.
3. Không ghi đè hoặc xóa `.env`; bản ZIP không chứa `.env`, `vendor` hoặc `node_modules`.
4. Mở PowerShell tại thư mục dự án và chạy:
   - `php artisan optimize:clear`
   - `php artisan route:list --path=gio-dat-muon`
   - `php artisan test`
5. Khởi động lại máy chủ bằng `php artisan serve`.

Không chạy `migrate:fresh` và không xóa database.
