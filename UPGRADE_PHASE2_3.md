# Bookhub – Nâng cấp giai đoạn 2 và 3

## Phạm vi triển khai

Bản này được xây dựng trên `Bookhub_upgraded_phase1.zip`, giữ Laravel 12 và giao diện Blade/Bootstrap hiện hữu. Không thay thế các migration, bảng hoặc chức năng cũ.

### Giai đoạn 2 – Kho
- Chứng từ nhiều dòng: nhập, xuất, điều chuyển, kiểm kê và ghi giảm sách hỏng/mất.
- Lịch sử chứng từ theo mã phiếu, loại, kho nguồn/đích, người lập và thời gian.
- Tồn kho theo từng vị trí có hai đại lượng: `quantity` (số bản vật lý) và `available_quantity` (số bản khả dụng tại vị trí).
- Điều chuyển tạo cặp giao dịch xuất/nhập, không làm thay đổi tổng số bản toàn hệ thống.
- Kiểm kê nhận số đếm vật lý, bảo toàn số bản đang mượn; không cho giảm số vật lý thấp hơn số bản đang lưu hành.
- Ghi giảm chỉ cho phép xuất số bản khả dụng.

### Giai đoạn 3 – Mượn, trả và đặt trước
- Hàng chờ đặt trước theo thời điểm gửi, khóa sách khi đánh dấu sẵn sàng.
- Mỗi độc giả chỉ có một yêu cầu đang chờ/sẵn sàng cho cùng một đầu sách.
- Giữ sách tối đa 2 ngày; khi hết hạn, tác vụ `bookhub:expire-reservations` giải phóng số lượng và phát thông báo.
- Hủy yêu cầu đang chờ hoặc đã giữ sẽ giải phóng tồn khả dụng.
- Tạo phiếu mượn trực tiếp từ yêu cầu sẵn sàng, không trừ tồn lần thứ hai.
- Khi duyệt phiếu mượn, hệ thống gắn vị trí kho và giảm tồn khả dụng tại đúng vị trí.
- Khi trả từng cuốn, nhân viên chọn tình trạng tốt/hư hỏng/mất; sách tốt trở lại khả dụng, sách hư hỏng không được cho mượn, sách mất được ghi giảm tổng bản và tồn vật lý.
- Có trường ghi phí bồi thường; phí trễ và phí bồi thường được ghi nhận thành khoản thanh toán chờ thu.

## Migration mới

- `2026_11_30_000002_create_inventory_documents_and_reservations.php`
- `2026_11_30_000003_extend_borrow_item_return_tracking.php`
- `2026_11_30_000004_add_available_quantity_to_inventory_stocks.php`
- `2026_11_30_000005_add_available_quantity_audit_columns.php`

Các migration chỉ tạo bảng mới hoặc thêm cột mới; migration 000003 gán các lượt mượn đang lưu hành về kho MAIN, không xóa bảng/dữ liệu hiện có. Migration 000004 backfill `available_quantity` từ số khả dụng trên bảng `books`, phân bổ lần lượt theo vị trí kho. Migration 000005 bổ sung cột audit tồn khả dụng, không xóa hay ghi đè dữ liệu giao dịch cũ.

## Cài đặt local

1. Sao lưu database và thư mục dự án.
2. Giải nén bản nâng cấp vào thư mục làm việc mới hoặc đối chiếu/copy mã nguồn vào dự án; giữ nguyên `.env` của bạn.
3. Cài dependencies nếu thư mục `vendor` chưa có:
   `composer install`
4. Kiểm tra migration trước:
   `php artisan migrate --pretend`
5. Nếu danh sách migration phù hợp, chạy:
   `php artisan migrate`
6. Khởi động ứng dụng như thường lệ:
   `php artisan serve`
7. Để tự động giải phóng sách đặt trước hết hạn trong môi trường local, mở terminal riêng và chạy:
   `php artisan schedule:work`

Không chạy `migrate:fresh`, `db:wipe` hoặc seed lại database hiện tại.

## Đường dẫn mới

- Quản trị > Quản lý kho > Phiếu nhập/xuất/chuyển/kiểm kê: `/admin/inventory/documents`
- Quản trị > Đặt trước sách: `/admin/reservations`
- Độc giả > Đặt trước: `/dat-truoc`
- Chi tiết sách hết hàng: có biểu mẫu đặt trước khi đăng nhập.

## Kiểm thử và giới hạn xác minh

Đã bổ sung `tests/Feature/InventoryWorkflowAndReservationTest.php` với 11 tình huống:
- Điều chuyển kho không làm thay đổi tổng số bản sách và tạo hai dòng nhật ký.
- Nhập kho và ghi giảm cập nhật tồn vật lý/khả dụng.
- Kiểm kê bảo toàn số sách đang mượn/giữ.
- Không cho điều chuyển cùng một kho.
- Đặt trước sẵn sàng giữ tồn; hủy/ hết hạn giải phóng tồn.
- Hàng chờ tuân thủ thứ tự FIFO.
- Chuyển đặt trước sẵn sàng thành phiếu mượn không trừ tồn lần hai.

Đã chạy `php -l` cho toàn bộ tệp PHP trong `app`, `database`, `routes`, `tests`; tất cả đều qua kiểm tra cú pháp. Đã chạy `php artisan route:list` thành công và xác minh các route/controller action. Đã biên dịch trực tiếp 35 Blade template bằng Blade compiler. Bản làm lại bổ sung migration `000005` để ghi nhận cả tồn vật lý và tồn khả dụng trong sổ giao dịch.

Chưa chạy PHPUnit do môi trường PHP thiếu các extension `dom`, `mbstring`, `xmlwriter`; chưa chạy migration thực tế do thiếu `pdo_sqlite`. Chưa kiểm thử trực tiếp trên MySQL và trình duyệt local của người dùng. Cần chạy các lệnh sau trên máy local:

- `php artisan migrate --pretend`
- `php artisan migrate`
- `php artisan test`
- `php artisan route:list`
- `php artisan view:cache`

## Lưu ý nghiệp vụ

- Sách mới tạo qua màn hình quản trị được thêm vào kho `MAIN` với số bản vật lý/khả dụng theo biểu mẫu.
- Khi chỉnh sửa số lượng trong màn hình sách, thay đổi được đối chiếu với tồn theo vị trí; các trường hợp giảm tổng bản không tương ứng với số khả dụng giảm sẽ bị chặn để tránh xóa ngầm số sách đang mượn/hư hỏng/mất.
- Hư hỏng hiện được giữ trong tổng số bản vật lý nhưng không còn khả dụng. Chưa có kho cách ly riêng và chưa có quy trình sửa chữa/đưa sách hư hỏng trở lại lưu thông.
- Hàng chờ được quản lý theo đầu sách; chưa có tính năng tự động gửi email/SMS, tích hợp đơn vị vận chuyển hoặc quét mã vạch.
