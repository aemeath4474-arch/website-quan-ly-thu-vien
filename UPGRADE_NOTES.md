# Bookhub – ghi chú nâng cấp

## Đợt nâng cấp 01

- Giữ nguyên Laravel 12, các route, model, controller và giao diện hiện có.
- Bổ sung phân hệ quản lý kho nền tảng tại menu quản trị **Quản lý kho**.
- Bổ sung vị trí kho, tồn theo vị trí, lịch sử nhập/xuất, người thực hiện, số lượng trước/sau.
- Migration tự tạo vị trí `MAIN - Kho chính` và phân bổ số `books.total_copies` hiện có vào kho này.
- Nhập kho tăng tổng bản sách và số bản có thể cho mượn.
- Xuất kho kiểm tra tồn tại vị trí và số bản có thể cho mượn trước khi cập nhật.
- Có kiểm thử Feature cho nhập kho và trường hợp xuất vượt tồn.
- Ma trận đối chiếu và lộ trình chức năng nằm trong `docs/DOI_CHIEU_SP25_VA_KE_HOACH_NANG_CAP.md`.

## Cập nhật trên máy đang chạy Bookhub

1. Sao lưu database hiện tại.
2. Giữ nguyên `.env` đang dùng; gói nâng cấp không chứa `.env` để tránh ghi đè cấu hình và lộ thông tin bí mật.
3. Chép/ghi đè các file mã nguồn từ gói nâng cấp vào thư mục dự án Bookhub.
4. Chạy `composer install` nếu máy chưa cài dependencies.
5. Chạy `php artisan migrate --pretend` để kiểm tra migration.
6. Chạy `php artisan migrate` sau khi xác nhận đúng database.
7. Chạy `php artisan test --filter=InventoryManagementTest`.
8. Đăng nhập tài khoản admin và kiểm tra menu **Quản lý kho**.

**Không chạy** `php artisan migrate:fresh`, `db:wipe` hoặc xóa database hiện tại.

## Giới hạn kiểm thử trong môi trường đóng gói

Môi trường tạo gói không có thư mục `vendor` và không có dịch vụ MySQL của máy người dùng, do đó chưa thể chạy ứng dụng Laravel end-to-end trên đúng database cá nhân. Các file PHP đã được kiểm tra cú pháp; kiểm thử Feature được bổ sung để chạy trên máy phát triển sau khi cài Composer dependencies.


## Đợt nâng cấp 02–03: kho, mượn/trả và đặt trước

- Tạo chứng từ kho nhiều dòng: nhập, xuất, điều chuyển, kiểm kê và ghi giảm sách hỏng/mất.
- Thêm kiểm tra kho nguồn/kho đích đang hoạt động, chặn điều chuyển cùng kho và chặn trùng đầu sách trong cùng chứng từ.
- Tách tồn vật lý (`quantity`) và tồn khả dụng (`available_quantity`) ở từng vị trí.
- Bổ sung sổ giao dịch ghi nhận cả tồn vật lý và tồn khả dụng trước/sau.
- Backfill vị trí kho MAIN cho các khoản mượn đang lưu hành trước khi bổ sung vị trí kho vào chi tiết phiếu mượn.
- Bổ sung hàng chờ đặt trước theo FIFO, giữ sách 2 ngày, hủy/giải phóng khi hết hạn và chuyển yêu cầu sẵn sàng thành phiếu mượn mà không trừ tồn lần hai.
- Hoàn thiện trả từng cuốn với tình trạng tốt/hỏng/mất, phí trễ và phí bồi thường; ghi nhật ký kho khi duyệt mượn, trả tốt, tiếp nhận sách hỏng hoặc ghi giảm sách mất.
- Lịch giải phóng giữ chỗ hết hạn chạy qua `bookhub:expire-reservations` theo Scheduler.
- Bổ sung Feature tests cho luồng kho và đặt trước; sửa test nhập kho để xác minh số lượng giao dịch là lượng phát sinh, không phải số dư sau giao dịch.

### Migration bổ sung

- `2026_11_30_000002_create_inventory_documents_and_reservations.php`
- `2026_11_30_000003_extend_borrow_item_return_tracking.php`
- `2026_11_30_000004_add_available_quantity_to_inventory_stocks.php`
- `2026_11_30_000005_add_available_quantity_audit_columns.php`

Các migration chỉ tạo bảng mới hoặc thêm cột mới; migration 000003 gán các phiếu mượn đang lưu hành về kho MAIN; migration 000004 backfill tồn khả dụng; migration 000005 thêm cột audit khả dụng. Không dùng `migrate:fresh` và không xóa bảng/dữ liệu hiện có.

### Kiểm tra trong môi trường đóng gói

- PHP syntax: đã kiểm tra toàn bộ tệp PHP trong `app`, `database`, `routes`, `tests`.
- Controller actions: đã kiểm tra các route đều trỏ tới class/method tồn tại.
- Route registration: `php artisan route:list` chạy thành công.
- Blade: đã biên dịch trực tiếp 35 template bằng Blade compiler.
- PHPUnit: chưa chạy được vì PHP CLI thiếu `dom`, `mbstring`, `xmlwriter`.
- Migration thực tế: chưa chạy được vì PHP CLI thiếu PDO SQLite; chưa có kết nối MySQL của máy người dùng.
- Browser/UI end-to-end: chưa kiểm thử trên máy người dùng.

## Phase 6 – P6.1: vòng đời giao nhận

- Bổ sung trạng thái giao nhận, người nhận, địa chỉ, đơn vị vận chuyển, mã vận đơn và phí giao vào `borrow_orders`.
- Tạo `shipping_events` để lưu lịch sử từng lần chuyển trạng thái.
- Bổ sung `ShippingWorkflowService` có transaction, khóa đơn và kiểm soát chuyển trạng thái.
- Thêm trang quản trị giao nhận, timeline tại chi tiết đơn và xác nhận đã nhận sách từ tài khoản độc giả.
- Tập trung tính phí trả trễ vào `PricingService`, mặc định giữ mức 5.000 đồng/ngày/bản như bản trước; có thể cấu hình qua `BOOKHUB_LATE_FEE_PER_DAY`.
- Migration mới: `2026_12_03_000001_add_shipping_lifecycle_to_borrow_orders.php`.
- Xem `docs/PHASE6_P6.1.md` để biết luồng, cài đặt, kiểm thử và các phần P6.x tiếp theo.
