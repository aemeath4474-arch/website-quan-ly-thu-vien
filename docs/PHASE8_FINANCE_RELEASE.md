# BOOKHUB PHASE 8 – FINANCE & LIBRARY ACCOUNTING

## 1. Mục tiêu và ranh giới

P8 tiếp tục Bookhub theo mô hình **hệ thống quản lý thư viện**. Không phát triển nghiệp vụ bán sách, giỏ hàng thương mại điện tử, đơn bán hàng hoặc khuyến mại.

Trọng tâm P8 là hoàn thiện nghiệp vụ tài chính phát sinh từ mượn/thuê/trả sách:

- Tiền đặt cọc theo đơn mượn/thuê và trạng thái thanh toán.
- Phí trễ hạn, bồi thường sách hỏng/mất; cho phép thu một phần hoặc toàn bộ.
- Yêu cầu hoàn tiền từ khoản thanh toán hoặc tiền cọc; tách duyệt hoàn và xác nhận đã chi tiền.
- Sổ thu – chi tập trung, tham chiếu được nguồn phát sinh và xuất CSV.
- Nhật ký kiểm toán cho các thao tác tài chính nhạy cảm.

P8 kế thừa P7.1 và các bảng Payment, Deposit, Fine, Refund, Wallet, BorrowOrder, Inventory hiện hữu. Không viết lại các luồng mượn, đặt trước, kho, giao nhận hoặc phân quyền đã có.

## 2. Thay đổi chính

### 2.1 Sổ tài chính

- Thêm bảng `financial_ledger_entries` dạng append-only ở tầng nghiệp vụ: thu/chi, loại nghiệp vụ, độc giả, đơn mượn, nguồn phát sinh, phương thức, mã tham chiếu duy nhất và thời điểm.
- `FinanceLedgerService` ghi bút toán idempotent theo `reference`; callback lặp hoặc thao tác lặp không tạo thêm bút toán cùng tham chiếu.
- Khi xác nhận thanh toán qua đối soát sao kê hoặc callback cổng thanh toán, hệ thống ghi nhận thu vào sổ.
- Khi hoàn tiền được xác nhận hoàn tất, hệ thống ghi nhận chi ra sổ.
- Không tự động ghi ngược toàn bộ lịch sử cũ vào sổ khi migrate. Có lệnh backfill riêng để rà soát thanh toán và hoàn tiền đã hoàn tất.

### 2.2 Tiền cọc

- Tạo tiền cọc gắn với đơn mượn/thuê và tạo Payment chờ xác minh.
- Khi Payment được xác nhận, Deposit chuyển sang `paid`.
- Hỗ trợ hoàn một phần/nhiều lần; theo dõi `refunded_amount` và trạng thái `partially_refunded`/`refunded`.
- Không cho hoàn vượt số tiền cọc đã thu sau khi trừ các yêu cầu đang chờ/đã duyệt.

### 2.3 Phí và bồi thường

- Tạo Fine dựa trên `order_id`; `user_id` được lấy từ đơn để tránh gán nhầm độc giả.
- Kiểm tra `order_item_id` nếu có phải thuộc đúng đơn.
- Thu phí từng phần; cập nhật `paid_amount` và trạng thái `unpaid`/`partial`/`paid`.
- Mỗi lần thu tạo Payment và bút toán thu riêng có tham chiếu duy nhất.

### 2.4 Quy trình hoàn tiền

- Trạng thái: `pending` → `approved` hoặc `rejected`; khoản đã duyệt mới được xác nhận `completed`.
- Bước hoàn tất bắt buộc có mã tham chiếu giao dịch chi tiền và phương thức chi.
- Chỉ tại bước hoàn tất mới tăng số đã hoàn trên Payment/Deposit và ghi bút toán chi.
- Giao diện nêu rõ việc duyệt không đồng nghĩa ngân hàng/cổng thanh toán đã chuyển tiền.

### 2.5 Báo cáo

- Dashboard thu, chi, tiền cọc đang giữ, cọc chờ thanh toán, công nợ phí và yêu cầu hoàn.
- Lọc theo kỳ và xuất sổ tài chính CSV UTF-8.

## 3. Migration

File: `2026_12_04_000001_create_phase8_finance_ledger.php`

- Tạo `financial_ledger_entries`.
- Thêm `payments.refunded_amount`.
- Thêm `refunds.payout_method`, `refunds.processing_note`.
- Không xóa hoặc đổi tên bảng cũ.
- `down()` chỉ rollback các thành phần P8.

## 4. Quyền truy cập

- Kế thừa `finance.manage` của P7.1 cho màn hình tài chính và nghiệp vụ thu/hoàn.
- Bổ sung quyền `finance.ledger.view`, `finance.ledger.export`, `finance.refund.approve` bằng `Phase8FinanceSeeder`; thao tác duyệt và hoàn tất hoàn tiền đều yêu cầu `finance.refund.approve`.
- Seeder dùng `syncWithoutDetaching`, không xóa quyền đã cấp tùy chỉnh.

Chạy seeder sau migration:

```bash
php artisan db:seed --class=Phase8FinanceSeeder
```

## 5. Đối chiếu dữ liệu lịch sử

Sau khi backup và chạy migration, có thể chạy:

```bash
php artisan bookhub:finance:backfill-ledger
```

Lệnh chỉ đưa các Payment `completed` (loại trừ Payment có mã `FINE-*` để tránh đếm trùng các khoản thu phí đã được ghi sổ theo Fine) và Refund `completed` vào sổ. Tham chiếu duy nhất giúp chạy lại an toàn. Các khoản cọc có `refunded_amount` cũ nhưng không có bản ghi Refund hoàn tất không thể tự suy đoán chứng từ chi; cần đối chiếu chứng từ thực tế.

## 6. Kiểm thử và giới hạn xác minh

Có bổ sung `Phase8FinanceLedgerTest` kiểm tra tham chiếu idempotent và từ chối số tiền/hướng bút toán không hợp lệ.

Trong môi trường đóng gói hiện tại, có thể chạy PHP syntax lint. Chưa thể khẳng định PHPUnit, migration MySQL, callback VNPay/MoMo, đối soát ngân hàng hoặc UI end-to-end đã chạy thành công nếu môi trường không có `vendor`, database thử nghiệm và credentials sandbox.

## 7. Triển khai an toàn

1. Backup database và `storage/app`; kiểm tra khả năng restore bản backup.
2. Giải nén P8 vào staging; giữ nguyên `.env`, `storage`, tệp upload và cấu hình riêng.
3. Cài dependencies theo `composer.lock`.
4. Chạy `php artisan migrate --pretend`; rà soát database đích.
5. Chạy `php artisan migrate` trên bản sao database trước; không dùng `migrate:fresh`.
6. Chạy `php artisan db:seed --class=Phase8FinanceSeeder`.
7. Chạy `php artisan test --filter=Phase8FinanceLedgerTest`.
8. Đối chiếu Payment, Deposit, Fine, Refund và sổ mới; chạy backfill khi đã rà soát dữ liệu.
9. Thử: thu cọc, xác nhận payment, thu phí một phần, hoàn cọc một phần, từ chối hoàn, duyệt nhưng chưa chi, xác nhận chi, callback lặp và yêu cầu hoàn vượt số dư.
10. Chỉ triển khai production sau khi đối chiếu số liệu với chứng từ ngân hàng/quỹ.

## 8. Không làm trong P8

- Không phát triển bán sách, checkout bán hàng, voucher thương mại hoặc đơn hàng bán lẻ.
- Không thay đổi giao diện công khai ngoài các màn hình mượn/thuê hiện có.
- Không tự động thực hiện lệnh chuyển tiền thực tế khi chỉ mới duyệt Refund.
- Không tự động coi các bản ghi cũ thiếu chứng từ là đã thu/đã hoàn.
- Không xóa dữ liệu tài chính hoặc lịch sử giao dịch cũ.
