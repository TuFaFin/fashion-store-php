# Hướng dẫn Up Website LUMIÈRE lên Host Miễn Phí & Chạy trên Điện Thoại

Dự án đã được cấu hình sẵn để chạy mượt trên các **Shared Host PHP + MySQL** (như **InfinityFree**, **AeonFree**, **Serv00**, hoặc **cPanel / DirectAdmin**) và mở bằng trình duyệt điện thoại qua 4G/Wi-Fi.

---

## Phần A — Các tệp đã được chuẩn bị sẵn cho Hosting
1. **`database/fashion_store_host.sql`**: Bản SQL bỏ 2 dòng `CREATE DATABASE` / `USE` để Import trực tiếp vào phpMyAdmin trên Shared Host mà không bị lỗi phân quyền `#1044 Access denied`.
2. **`config/db.host.example.php` & `config/db.php`**: Cho phép điền thông số MySQL của host nhanh chóng mà không ảnh hưởng bản chạy WampServer.
3. **`config/app.php`**: Tự nhận diện `BASE_URL` cả khi bị giới hạn `open_basedir` và cố định múi giờ Việt Nam (`Asia/Ho_Chi_Minh`) ngay cả khi máy chủ host đặt ở Mỹ/Châu Âu.
4. **Hệ thống `.htaccess` bảo mật**: Ngăn xem danh sách tệp, chặn truy cập từ trình duyệt vào `config/`, `database/`, `includes/`, `storage/`, và chặn chạy file PHP lạ trong `public/uploads/`.

---

## Phần B — Các bước Up lên Host Miễn Phí (Ví dụ với InfinityFree)

### Bước 1: Tạo tài khoản & tên miền miễn phí
1. Truy cập **https://www.infinityfree.com** → Đăng ký / Đăng nhập tài khoản (dùng Google hoặc Email).
2. Chọn **Create Account** → Chọn gói **Free Hosting** → Nhập tên miền phụ miễn phí bạn thích (ví dụ: `lumiere-shop.infinityfreeapp.com` hoặc đuôi `.rf.gd`).
3. Vào **Control Panel** (cPanel) của tài khoản vừa tạo.

### Bước 2: Tạo Cơ sở dữ liệu & Import `fashion_store_host.sql`
1. Trong Control Panel → mục **MySQL Databases** → Đặt tên DB (ví dụ `fashion`) → Bấm **Create Database**.
2. Ghi lại đủ **4 thông số** hiển thị ngay trên màn hình:
   - **MySQL Host Name**: ví dụ `sql100.infinityfree.com` *(không phải `localhost` trên InfinityFree!)*
   - **MySQL User Name**: ví dụ `if0_38xxxxxx`
   - **MySQL Database Name**: ví dụ `if0_38xxxxxx_fashion`
   - **MySQL Password**: bấm *Show/Hide* trong trang Account Details để lấy mật khẩu Hosting/MySQL.
3. Bấm **Admin** (nút phpMyAdmin ngay cạnh DB vừa tạo) → Chọn tab **Import** → Chọn tệp:
   `database/fashion_store_host.sql` → Kéo xuống bấm **Import / Go**.
4. Kiểm tra thấy đủ **12 bảng** (`TAI_KHOAN`, `SAN_PHAM`, `DON_HANG`...) là thành công.

### Bước 3: Điền thông số DB & Upload mã nguồn lên `htdocs/`
1. Giải nén gói **`fashion-store-host-ready.zip`** trên máy tính.
2. Vào thư mục **`config/`**, đổi tên tệp `db.host.example.php` thành **`db.host.php`** (hoặc sửa trực tiếp `config/db.php`) rồi điền đúng 4 thông số ở Bước 2:
   ```php
   define('DB_HOST', 'sql100.infinityfree.com');
   define('DB_PORT', '3306');
   define('DB_NAME', 'if0_38xxxxxx_fashion');
   define('DB_USER', 'if0_38xxxxxx');
   define('DB_PASS', 'MAT_KHAU_MYSQL_CUA_BAN');
   ```
3. Nén lại hoặc dùng **File Manager** (hoặc **FileZilla FTP**) upload **toàn bộ nội dung bên trong thư mục dự án** vào thẳng thư mục **`htdocs/`** trên host (sao cho `htdocs/index.php` nằm trực tiếp trong `htdocs/`).
   - *Lưu ý*: Đảm bảo các thư mục `public/uploads/` và `storage/` tồn tại trên host để Admin upload ảnh sản phẩm mới và hệ thống ghi được `storage/mail_log.txt`.
   - *Bật HTTPS miễn phí*: Trong dashboard InfinityFree chọn mục **Free SSL Certificates** để gắn chứng chỉ HTTPS cho tên miền miễn phí (giúp mở trên điện thoại không hiện cảnh báo "Không bảo mật").

### Bước 4: Mở Website trên Điện Thoại
1. Mở Safari (iPhone) hoặc Chrome (Android), truy cập đúng đường dẫn tên miền bạn vừa tạo:
   - Trang cửa hàng: `https://ten-mien-cua-ban.infinityfreeapp.com/`
   - Trang quản trị: `https://ten-mien-cua-ban.infinityfreeapp.com/admin/index.php`
2. Đăng nhập kiểm thử bằng tài khoản:
   - **Admin**: `admin` / `Admin@123`
   - **Khách hàng**: `khachhang` / `Khach@123`

> **Lưu ý khi thử trên InfinityFree:** Host miễn phí có thể chặn hoặc làm chậm tải các thư viện CDN lần đầu nếu mạng yếu; khi cần gửi link cho giảng viên chấm điểm dài hạn không giới hạn lượt truy cập, bạn có thể dùng hosting cPanel trả phí (cách làm giống hệt, chỉ khác `DB_HOST` trên cPanel thường là `localhost` và thư mục gốc là `public_html/`).
