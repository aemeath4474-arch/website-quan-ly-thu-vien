# Bookhub Phase 7 – P7.1: RBAC và kiểm soát truy cập

## Mục tiêu

Chuyển khu vực quản trị từ một lớp `admin` duy nhất sang kiểm soát theo quyền nghiệp vụ. Tài khoản `role=admin` vẫn giữ quyền quản trị toàn bộ. Nhân viên thông thường chỉ được truy cập các route tương ứng với permission được gán qua role.

## Phạm vi đã triển khai

- Mở rộng danh mục permission: `books.manage`, `inventory.manage`, `orders.manage`, `shipping.manage`, `finance.manage`, `readers.manage`, `users.manage`, `reports.view`, `roles.manage`, `audit.view`.
- Cập nhật `Phase6AccessSeeder` theo hướng idempotent; tạo/cập nhật vai trò mẫu và đồng bộ ma trận quyền mặc định.
- Chuyển các route `/admin/*` sang `auth` + permission tương ứng; không còn dùng `admin` middleware bao trùm toàn bộ route quản trị.
- Tài khoản admin hệ thống được `PermissionMiddleware` cho phép đi qua như trước.
- Bổ sung giao diện ma trận quyền theo vai trò và thao tác gán vai trò cho nhân viên.
- Ghi audit log khi thay đổi vai trò người dùng hoặc ma trận quyền.
- Chặn gán role nghiệp vụ trực tiếp cho tài khoản admin hệ thống.
- Bổ sung feature tests cho quyền được cấp, quyền bị từ chối và quyền admin.

## Ma trận quyền mặc định

| Vai trò | Quyền |
|---|---|
| Thủ thư | books.manage, orders.manage, readers.manage, reports.view |
| Nhân viên kho | inventory.manage, reports.view |
| Nhân viên tài chính | finance.manage, reports.view |
| Nhân viên xử lý đơn | orders.manage, shipping.manage, readers.manage |

Quản trị viên hệ thống (`users.role=admin`) không phụ thuộc ma trận này.

## Cập nhật

```bash
php artisan migrate
php artisan db:seed --class=Phase6AccessSeeder
php artisan route:list --path=admin
php artisan test --filter=RolePermissionTest
```

Không chạy `migrate:fresh` trên database đang sử dụng. Seeder chỉ bổ sung các quyền mặc định còn thiếu bằng `syncWithoutDetaching`; không tự xóa quyền tùy chỉnh đã được cấp trước đó.

## Kiểm thử chấp nhận

1. Admin truy cập được toàn bộ khu vực quản trị.
2. Nhân viên kho truy cập được kho nhưng bị từ chối khi truy cập tài chính.
3. Nhân viên tài chính không được duyệt đơn mượn nếu không có `orders.manage`.
4. Thay đổi vai trò và quyền đều tạo audit log.
5. Người chưa đăng nhập bị chuyển tới luồng đăng nhập; người đã đăng nhập nhưng thiếu quyền nhận HTTP 403.

## Giới hạn

- P7.1 mới hoàn thiện RBAC ở tầng route và màn hình quản lý role/permission. Một số controller có thể cần bổ sung kiểm tra quyền ở tầng service khi được gọi từ job/command/API trong các phase tiếp theo.
- Cần chạy test trên môi trường có Composer dependencies và database test; gói nguồn không kèm `vendor/`.
