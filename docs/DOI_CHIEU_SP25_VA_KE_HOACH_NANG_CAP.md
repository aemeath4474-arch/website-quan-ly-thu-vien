# Đối chiếu Bookhub với SP-25 và kế hoạch nâng cấp

## Nguyên tắc
- Giữ Laravel 12 và kiến trúc hiện tại của Bookhub; không sao chép nguyên mã Laravel 8.75 của SP-25.
- Giữ các bảng và dữ liệu hiện có; mọi thay đổi cấu trúc được thực hiện bằng migration bổ sung.
- Giữ giao diện Blade hiện tại; các màn hình mới dùng `layouts.admin` và các thành phần giao diện đang có.
- Chỉ đánh dấu một nghiệp vụ là hoàn thành sau khi kiểm tra luồng xử lý, quyền truy cập, tính toàn vẹn dữ liệu và kiểm thử.

## Ma trận kiểm kê ban đầu

| Nghiệp vụ tham chiếu SP-25 | Hiện trạng Bookhub từ mã nguồn | Định hướng |
|---|---|---|
| Trang chủ, danh mục, tìm kiếm và chi tiết sách | Có HomeController, BookController và các view tương ứng | Hoàn thiện lọc, phân trang, SEO và trải nghiệm |
| Tài khoản độc giả, hồ sơ | Có đăng ký/đăng nhập, hồ sơ, đổi mật khẩu | Bổ sung xác thực email, khóa tài khoản và lịch sử hoạt động |
| Quản lý sách, tác giả, thể loại | Có CRUD quản trị | Bổ sung nhà xuất bản, mã vạch, trạng thái bản sách |
| Yêu thích, đánh giá | Có | Rà soát quyền sở hữu, kiểm duyệt và chống spam |
| Mượn/thuê, duyệt, trả từng phần, gia hạn | Có các luồng cơ bản trong BorrowOrderController | Hoàn thiện quy trình, tiền cọc, mất/hỏng, phạt và lịch sử trạng thái |
| Đặt trước/giữ chỗ và hàng chờ | Chưa thấy model/controller riêng | Xây dựng reservation và reservation items |
| Quản lý kho, nhiều vị trí | Chưa có trước nâng cấp | Đã bắt đầu: vị trí kho, tồn theo vị trí, giao dịch nhập/xuất |
| Nhập/xuất/kiểm kê và điều chuyển | Chưa có trước nâng cấp | Mở rộng phiếu, điều chuyển, kiểm kê, điều chỉnh có kiểm soát |
| Giao nhận/vận chuyển | Chưa thấy nghiệp vụ riêng | Xây dựng trạng thái giao nhận, đơn vị vận chuyển và minh chứng |
| Thanh toán | Có Payment, QR VietQR và xác minh chuyển khoản thủ công | Rà soát idempotency, đối soát và hoàn tiền; chỉ tích hợp cổng khi có thông tin merchant |
| Ví điện tử | Chưa thấy model/service | Xây dựng sổ cái giao dịch và khóa số dư an toàn nếu cần |
| Tiền phạt | Có late_fee và tạo khoản Payment khi trả trễ | Bổ sung bảng phí, miễn giảm, biên nhận và đối soát |
| Vai trò nhân viên | Middleware hiện tại chỉ phân biệt admin và user | Mở rộng thủ thư, kho, kế toán bằng permission có kiểm soát |
| Thông báo | Có notifications nội bộ và DueReminderService | Bổ sung lịch chạy, email và mẫu thông báo |
| Báo cáo | Dashboard hiện có một số số liệu tổng quan | Xây dựng báo cáo mượn, tồn, phí, doanh thu và xuất Excel/PDF |
| Nhật ký kiểm toán | Chưa thấy audit log riêng | Xây dựng audit trail cho thao tác nhạy cảm |
| Sao lưu/khôi phục | Chưa thấy service riêng | Xây dựng backup, xác thực quyền và quy trình khôi phục |
| API | Chưa thấy routes/api.php trong dự án hiện tại | Thiết kế API versioned sau khi ổn định nghiệp vụ lõi |

## Đã triển khai trong đợt nâng cấp đầu tiên: quản lý kho nền tảng

1. Tạo `inventory_locations` để quản lý vị trí kho.
2. Tạo `inventory_stocks` để theo dõi số lượng sách theo từng vị trí.
3. Tạo `inventory_transactions` để lưu lịch sử nhập/xuất, số lượng trước/sau và người thao tác.
4. Tạo vị trí mặc định `MAIN - Kho chính`.
5. Backfill số lượng `books.total_copies` hiện có vào kho chính; không thay đổi dữ liệu sách hiện tại.
6. Bổ sung màn hình quản trị nhập/xuất kho, bộ lọc và lịch sử giao dịch.
7. Nhập kho làm tăng `total_copies` và `available_copies`; xuất kho chỉ cho phép xuất số lượng có thể cho mượn và làm giảm cả hai chỉ số.
8. Các thao tác thay đổi tồn kho được thực hiện trong DB transaction và khóa bản ghi sách/kho liên quan.

## Các giới hạn sau đợt 2–3
- Chứng từ nhập/xuất/điều chuyển/kiểm kê hiện chốt ngay khi gửi; chưa có quy trình lập nháp và duyệt nhiều cấp như các luồng chuyên sâu của SP-25.
- Chưa có nhà cung cấp, đơn đặt mua sách và phiếu nhập gắn với nhà cung cấp.
- Chưa có kho cách ly sách hỏng, lệnh sửa chữa và tái nhập kho sau sửa.
- Chưa có mã vạch/QR và kiểm kê bằng camera.
- Chưa có phân bổ trưng bày/thu hồi.
- Chưa có giỏ đặt mượn nhiều sách với lịch nhận/trả theo từng dòng như Reservation Cart của SP-25; hiện đặt trước theo từng đầu sách.
- Chưa có minh chứng ảnh khi nhận/trả sách và phân hệ vận chuyển/Shipping Log.
- Tồn theo vị trí được khởi tạo từ tổng số bản sách hiện có; trước khi vận hành nhiều kho thực tế cần đối chiếu kiểm kê từng vị trí.
- Chưa có cổng thanh toán tự động được xác nhận; luồng hiện có là chuyển khoản ngân hàng và quản trị viên đối soát sao kê.
- Chưa có kiểm thử tích hợp cho toàn bộ nghiệp vụ. Cần chạy test trên môi trường có Composer dependencies và bản sao database.

## Thứ tự triển khai đề xuất
1. Quản lý kho đầy đủ: vị trí, phiếu nhập/xuất, điều chuyển, kiểm kê, hư hỏng/thanh lý.
2. Hoàn thiện mượn/trả: đặt cọc, gia hạn, quá hạn, trả hỏng/mất, phí và miễn giảm.
3. Đặt trước và hàng chờ.
4. Giao nhận và minh chứng.
5. Phân quyền nhiều vai trò và audit log.
6. Thanh toán, hoàn tiền và ví (nếu nghiệp vụ yêu cầu).
7. Báo cáo, thông báo email, backup/restore.
8. API và kiểm thử hồi quy toàn hệ thống.

## Cài đặt và chạy migration ở máy cá nhân

1. Sao lưu database MySQL đang dùng trước khi cập nhật.
2. Giữ nguyên `.env` trên máy cá nhân; không ghi đè bằng file mẫu và không chia sẻ file này.
3. Cài dependencies theo `composer.lock` bằng `composer install`.
4. Kiểm tra `DB_CONNECTION`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME` trong `.env` đang trỏ đúng database Bookhub.
5. Chạy `php artisan migrate --pretend` để xem trước migration; kiểm tra lại database đích.
6. Nếu đúng, chạy `php artisan migrate`.
7. Đăng nhập tài khoản admin, mở mục **Quản lý kho**, kiểm tra số lượng ở kho chính so với `books.total_copies` trước khi nhập/xuất.

Không chạy `migrate:fresh`, `db:wipe` hoặc lệnh xóa database trên dữ liệu thật.

## Cập nhật sau giai đoạn 2 và 3 (30/11/2026)

| Nghiệp vụ tham chiếu SP-25 | Bookhub sau giai đoạn 2–3 | Ghi chú |
|---|---|---|
| Inventory theo vị trí | Đã có | Theo dõi số bản vật lý và số bản khả dụng riêng |
| Phiếu nhập nhiều dòng | Đã có | Chứng từ xử lý ngay khi gửi, chưa có bước duyệt phiếu |
| Phiếu xuất nhiều dòng | Đã có | Không cho xuất vượt tồn khả dụng |
| Điều chuyển kho | Đã có | Ghi nhận xuất ở kho nguồn và nhập ở kho đích |
| Kiểm kê | Đã có | Nhập số đếm thực tế, bảo toàn số bản đang lưu hành |
| Ghi giảm hỏng/mất | Đã có một phần | Ghi giảm số bản khả dụng; chưa có kho cách ly/sửa chữa |
| Đặt trước và hàng chờ | Đã có | FIFO theo thời gian tạo yêu cầu |
| Giữ sách sẵn sàng | Đã có | Trừ tồn khả dụng tại vị trí được chọn; thời hạn 2 ngày |
| Hủy/giải phóng giữ chỗ | Đã có | Tự giải phóng qua scheduled command hoặc khi hủy |
| Chuyển đặt trước thành phiếu mượn | Đã có | Không trừ tồn lần hai |
| Gia hạn | Đã có | Dùng chức năng hiện có |
| Trả từng cuốn | Đã có | Có phân loại tốt/hư hỏng/mất và ghi phí bồi thường |
| Nhắc hạn và thông báo đặt trước | Đã có một phần | Có thông báo nội bộ; scheduler cần chạy ở local |
| Phiếu nhập cần duyệt | Chưa có | Chứng từ hiện được chốt ngay |
| Nhà cung cấp/đơn đặt mua sách | Chưa có | Thuộc phần mở rộng tiếp theo |
| Mã vạch và kiểm kê bằng camera | Chưa có | Chưa triển khai |
| Phân bổ trưng bày/thu hồi | Chưa có | Chưa triển khai |
| Minh chứng ảnh khi trả sách | Chưa có | Chưa triển khai |

### Đồng bộ số lượng

- `books.total_copies`: tổng số bản vật lý.
- `books.available_copies`: tổng số bản đang khả dụng trên toàn hệ thống.
- `inventory_stocks.quantity`: số bản vật lý tại vị trí.
- `inventory_stocks.available_quantity`: số bản khả dụng tại vị trí.
- `inventory_transactions.available_quantity_before/after`: số bản khả dụng trước/sau giao dịch; các giao dịch cũ giữ giá trị `NULL` ở hai cột mới để không diễn giải sai lịch sử.
- Khi duyệt mượn, giảm khả dụng tại đúng vị trí kho; khi trả tốt, tăng lại đúng vị trí; trả hư hỏng không tăng khả dụng; mất sách làm giảm tổng vật lý.


## Kết quả kiểm tra bản làm lại trên nền Phase 1

- Đã kiểm tra cú pháp PHP cho toàn bộ mã nguồn PHP trong `app`, `database`, `routes`, `tests`.
- Đã xác minh các controller action được khai báo trong route đều tồn tại.
- `php artisan route:list` đăng ký thành công.
- Đã biên dịch trực tiếp 35 Blade template bằng Blade compiler.
- Chưa chạy PHPUnit do thiếu PHP extensions `dom`, `mbstring`, `xmlwriter` trong môi trường tạo gói.
- Chưa chạy migration thực tế do thiếu PDO SQLite; cần chạy `migrate --pretend` và `migrate` trên bản sao MySQL của người dùng.
- Chưa kiểm thử UI end-to-end trong trình duyệt.


## Cập nhật đợt 4–5 (01/12/2026)

### Quản lý kho nâng cao đã bổ sung
- Nhà cung cấp: mã, tên, liên hệ, điện thoại, email, địa chỉ; tạo, cập nhật và ngừng hợp tác.
- Đơn đặt mua sách: tạo nháp, gửi duyệt, duyệt; theo dõi số lượng đã nhận theo từng đầu sách.
- Phiếu nhập gắn nhà cung cấp/đơn mua: lập nháp, gửi duyệt, duyệt hoặc từ chối. Tồn kho chỉ tăng khi phiếu nhập được duyệt.
- Nhận hàng từng phần: cập nhật số đã nhận và trạng thái đơn mua `partially_received`/`received`; không cho nhập vượt số lượng đặt mua.
- Kho cách ly sách hỏng: chuyển số bản từ khả dụng sang cách ly, không giảm tổng bản vật lý.
- Sửa chữa: hoàn tất sửa chữa đưa sách về khả dụng; hoặc thanh lý giảm tồn vật lý.
- Phân bổ trưng bày/thu hồi: giảm/tăng tồn khả dụng và ghi sổ giao dịch.
- Mã vạch: thêm trường barcode duy nhất, cho phép tra cứu bằng barcode hoặc ISBN. Có thể dùng máy quét USB kiểu bàn phím; camera chưa tích hợp.

### Giỏ đặt mượn nhiều sách đã bổ sung
- Giỏ được lưu theo tài khoản; mỗi đầu sách là một dòng; giới hạn 5 cuốn tổng cộng và tối đa 2 bản cùng đầu sách.
- Mỗi dòng có hình thức mượn/thuê, số lượng, ngày nhận, ngày trả và giờ nhận riêng.
- Cho phép thêm, cập nhật, xóa dòng và gửi chọn một phần hoặc toàn bộ giỏ; mỗi dòng được tạo thành yêu cầu đặt trước riêng theo từng đầu sách.
- Kiểm tra trùng yêu cầu đang chờ/đã sẵn sàng của cùng độc giả và cùng đầu sách.
- Khi nhân viên giải phóng một lượt giữ sách do hủy/hết hạn, hệ thống thử chuyển lượt cho yêu cầu FIFO đầu tiên nếu tồn khả dụng đáp ứng.
- Phiếu mượn tạo từ đặt trước dùng ngày nhận/trả và hình thức mượn/thuê đã chọn; giá thuê Bookhub tính theo từng chu kỳ 7 ngày dựa trên `rental_price`; yêu cầu cũ chưa có ngày vẫn dùng mặc định hiện tại.

### Migration mới
- `2026_12_01_000001_add_procurement_quarantine_display.php`
- `2026_12_01_000002_create_reservation_cart.php`
- `2026_12_01_000003_create_purchase_orders.php`

Các migration chỉ bổ sung bảng/cột mới và không xóa bảng/dữ liệu Bookhub hiện tại. Vẫn cần sao lưu database trước khi chạy trên dữ liệu đang sử dụng.

### Giới hạn còn lại
- Chưa có camera scan barcode; hiện hỗ trợ tra cứu bằng máy quét USB giả lập bàn phím hoặc nhập mã.
- Chưa có phân hệ thanh lý tài sản nhiều cấp, biên bản/hình ảnh đính kèm và chữ ký.
- Chưa có tích hợp API nhà cung cấp hoặc đơn vị vận chuyển.
- Giỏ đặt mượn chưa tính tiền thuê/đặt cọc theo báo giá động; đây là bước nghiệp vụ tài chính tiếp theo.
- Gửi giỏ tạo các yêu cầu đặt trước độc lập; không phải một reservation header chung có workflow duyệt tổng.
- Không thể xác nhận migration/test trên MySQL thật nếu chưa có database đích và cấu hình máy người dùng.

### Kiểm tra thực hiện trong môi trường tạo ZIP
- PHP lint: sẽ ghi số lượng file và kết quả trong biên bản bàn giao.
- PHPUnit, chạy migration MySQL, kiểm thử browser: chưa xác nhận nếu không có `vendor`, extension và database phù hợp.
