# PHASE 8 – KIỂM TRA BẢN ĐÓNG GÓI

## Kết quả kiểm tra tĩnh

| Hạng mục | Kết quả |
|---|---|
| PHP syntax lint toàn dự án | PASS – 211 tệp PHP, 0 lỗi cú pháp tại thời điểm kiểm tra |
| Kiểm tra route của màn hình tài chính P8 | PASS – 7 route được tham chiếu trong view đều tồn tại |
| Kiểm tra action FinanceController | PASS – các action được khai báo trong nhóm route admin đều tồn tại |
| Kiểm tra tệp môi trường | PASS – gói chỉ có `.env.example`, không đóng gói `.env` cá nhân |
| Kiểm tra dữ liệu production | NOT RUN – không truy cập database của người dùng |

## Chưa thể xác nhận trong môi trường đóng gói

- PHPUnit chưa chạy vì source package không có thư mục `vendor/`; môi trường cũng chưa có Composer.
- Migration chưa chạy trên MySQL/SQLite thật. PHP hiện không có PDO driver SQLite; không có database thử nghiệm được cấu hình.
- Blade chưa được biên dịch bằng Laravel runtime vì thiếu `vendor/`.
- Chưa gọi VNPay/MoMo sandbox, ngân hàng hoặc thử webhook thật vì không có credentials/merchant environment.
- Chưa kiểm thử trình duyệt end-to-end.

## Kiểm thử cần chạy ở máy phát triển

```bash
composer install
php artisan migrate --pretend
php artisan migrate
php artisan db:seed --class=Phase8FinanceSeeder
php artisan test --filter=Phase8FinanceLedgerTest
php artisan route:list --path=admin/finance
```

Sau đó kiểm thử thủ công các tình huống:

1. Tạo tiền cọc, xác nhận thanh toán bằng đối soát ngân hàng; kiểm tra Deposit và sổ thu.
2. Thu phí bồi thường nhiều lần; xác nhận trạng thái chuyển `unpaid` → `partial` → `paid`.
3. Tạo yêu cầu hoàn cọc một phần, duyệt, xác nhận chi và kiểm tra số đã hoàn.
4. Tạo yêu cầu hoàn từ Payment thường; bảo đảm không thể hoàn Payment tiền cọc hoặc Payment thu phí qua luồng thanh toán chung.
5. Tạo hai yêu cầu hoàn gần đồng thời; không được hoàn vượt số tiền đã thu.
6. Gửi callback thanh toán lặp; chỉ có một bút toán theo mã tham chiếu.
7. Từ chối hoàn; số đã hoàn và sổ chi không thay đổi.
8. Chạy backfill hai lần; số bút toán không tăng ở lần chạy thứ hai.
9. Kiểm tra nhân viên không có quyền `finance.refund.approve` không thể duyệt hoặc xác nhận hoàn tiền.
10. Đối chiếu tổng thu/chi CSV với Payment, Refund và chứng từ quỹ/ngân hàng.
