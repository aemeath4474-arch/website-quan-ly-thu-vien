# BOOKHUB PHASE 7 – P7.1 RELEASE REPORT

## Bản phát hành
P7.1 – RBAC và kiểm soát truy cập theo nghiệp vụ.

## Thay đổi chính
1. Chuyển toàn bộ route back-office `/admin/*` từ middleware `admin` bao trùm sang `auth` kết hợp permission theo từng nhóm nghiệp vụ.
2. Quyền hệ thống của tài khoản `role=admin` được giữ nguyên thông qua `PermissionMiddleware`.
3. Bổ sung danh mục quyền: `books.manage`, `inventory.manage`, `orders.manage`, `shipping.manage`, `finance.manage`, `readers.manage`, `users.manage`, `reports.view`, `roles.manage`, `audit.view`.
4. Mở rộng seeder vai trò mẫu. Seeder dùng `syncWithoutDetaching`, không xóa các quyền tùy chỉnh đã được cấp.
5. Bổ sung màn hình ma trận quyền theo vai trò và gán vai trò cho nhân viên.
6. Ghi audit log khi thay đổi vai trò hoặc quyền.
7. Sidebar quản trị chỉ hiển thị nhóm chức năng mà người dùng có quyền truy cập.
8. Bổ sung feature tests cho trường hợp được phép, bị từ chối và tài khoản admin.

## Kiểm tra đã thực hiện
- PHP lint cho toàn bộ PHP files trong `app`, `routes`, `database` và `tests`: không có lỗi cú pháp.
- Static route scan: các route trong nhóm admin đều được gắn permission middleware.
- Composer/PHPUnit không chạy được trong môi trường đóng gói vì không có Composer và thư mục `vendor`.
- Chưa chạy migration trên MySQL thật hoặc kiểm thử trình duyệt.

## Cập nhật an toàn
1. Sao lưu database và `storage/app`.
2. Giải nén P7.1 vào thư mục staging.
3. So sánh mã nguồn trước khi tích hợp; không ghi đè `.env`, `storage` hoặc dữ liệu tải lên.
4. Chạy `composer install`, `php artisan migrate`, `php artisan db:seed --class=Phase6AccessSeeder`, `php artisan route:list --path=admin` và `php artisan test --filter=RolePermissionTest`.
5. Tạo tài khoản nhân viên thử nghiệm, gán role mẫu và kiểm tra truy cập theo ma trận quyền.
6. Chỉ triển khai production sau khi xác nhận admin vẫn truy cập đầy đủ và nhân viên không thể truy cập chéo module.

## Không thay đổi
- Không xóa hoặc đổi tên bảng nghiệp vụ hiện hữu.
- Không thay đổi giao diện người dùng công khai.
- Không thay đổi `.env`, dữ liệu người dùng hoặc ảnh tải lên.
- Không chạy `migrate:fresh`.

## Phần tiếp theo của Phase 7
- P7.2: Backup/restore an toàn và kiểm toán nâng cao.
- P7.3: Hoàn thiện pricing, deposit, fine, wallet, refund và đối soát.
- P7.4: Ngoại lệ giao nhận và đặt trước theo nhóm.
- P7.5: Báo cáo chuyên sâu và xuất Excel/PDF.
- P7.6: API nghiệp vụ đầy đủ và tích hợp.
