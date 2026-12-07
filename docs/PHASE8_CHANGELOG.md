# Bookhub P8.1 – Change Log

- Tiếp tục trực tiếp trên source Bookhub P7.1; không tạo nhánh bán sách.
- Thêm financial ledger để ghi thu/chi với reference duy nhất, hỗ trợ idempotency.
- Ghi sổ khi thanh toán được xác nhận qua bank statement matcher hoặc payment gateway callback.
- Hoàn thiện hoàn tiền theo hai bước duyệt và xác nhận đã chi; lưu payout reference và phương thức chi.
- Theo dõi số tiền đã hoàn trên Payment/Deposit; hỗ trợ hoàn tiền cọc từng phần.
- Hoàn thiện thu phí/bồi thường một phần và cập nhật công nợ Fine.
- Bổ sung màn hình tài chính với KPI, danh sách cọc, phí, refund, sổ thu–chi và CSV export.
- Bổ sung `Phase8FinanceSeeder` và test cho ledger idempotency/validation.
- Bổ sung lệnh `bookhub:finance:backfill-ledger` để nạp lịch sử Payment/Refund đã hoàn tất theo nguyên tắc không ghi trùng.
- Không sửa `.env`, không xóa dữ liệu cũ, không đổi các luồng mượn/đặt trước/kho/giao nhận.
