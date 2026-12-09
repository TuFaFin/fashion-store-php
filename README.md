# LUMIÈRE — Website Bán Quần Áo Trực Tuyến (PHP + MySQL / WampServer)

## 1. Công nghệ sử dụng
- **Nền tảng chạy:** WampServer (Apache + MySQL/MariaDB + PHP 8.x)
- **Back-end:** PHP thuần (PDO MySQL Prepared Statements, `password_hash`/`password_verify` bcrypt, Session Auth, MySQL Transactions `FOR UPDATE` chống âm kho)
- **Front-end:** HTML5, CSS3 (`Be Vietnam Pro` + `Playfair Display`), Bootstrap 5 (CDN), Bootstrap Icons (CDN), Chart.js (CDN) — Responsive từ 360px trở lên
- **Hình ảnh sản phẩm:** 24 ảnh studio quần áo (`public/images/sp-1.jpg` .. `sp-24.jpg`) + ảnh Hero Banner (`public/images/hero-banner.jpg`) + hỗ trợ upload ảnh sản phẩm mới (`public/uploads/`)
- **Cơ sở dữ liệu:** MySQL 12 bảng chuẩn hóa (`database/fashion_store.sql`)

---

## 2. Hướng dẫn cài đặt và chạy trên WampServer
1. Khởi động **WampServer** (biểu tượng WAMP ở khay hệ thống chuyển sang màu **xanh lá**).
2. Copy thư mục dự án vào `C:\wamp64\www\fashion-store-php` (hoặc tên bất kỳ trong `C:\wamp64\www\`).
3. Mở **phpMyAdmin** (`http://localhost/phpmyadmin`), đăng nhập `root` (mật khẩu trống), chọn tab **Import** và nạp tệp `database/fashion_store.sql` (tự động tạo CSDL `fashion_store` cùng 12 bảng và 24 sản phẩm mẫu).
4. Kiểm tra cấu hình kết nối trong `config/db.php` (mặc định: host `localhost`, dbname `fashion_store`, user `root`, pass `''`).
5. Truy cập trình duyệt: `http://localhost/fashion-store-php/`

---

## 3. Tài khoản đăng nhập dùng thử (Không hiển thị trên màn hình Login)
> Để giao diện đăng nhập giống website thương mại điện tử thực tế, các nút điền nhanh tài khoản đã được gỡ khỏi `login.php`. Vui lòng sử dụng thông tin sau:

| Vai trò | Tên đăng nhập (`TenDN`) | Mật khẩu (`MatKhau`) | Trang đích sau khi đăng nhập |
| :--- | :--- | :--- | :--- |
| **Nhân viên (Admin)** | `admin` | `Admin@123` | `/admin/index.php` (Dashboard) |
| **Khách hàng** | `khachhang` | `Khach@123` | `/index.php` (Cửa hàng) |

---

## 4. Cấu trúc chức năng Quản lý (`/admin/` — Đã làm gọn 3 nhóm, 7 mục)

| Nhóm Menu | Mục trên Sidebar | Đường dẫn | Chức năng chi tiết |
| :--- | :--- | :--- | :--- |
| **Tổng quan** | 1. Dashboard | `admin/index.php` | Thống kê KPI doanh thu, đơn hàng, biểu đồ doanh thu ngày/tháng (Chart.js), tỷ lệ đơn hàng, Top 5 sản phẩm bán chạy. |
| **Bán hàng & Kho** | 2. Danh mục & Phong cách | `admin/categories.php` | Gộp chung CRUD bảng `LOAI_SP` & `PHONG_CACH` trên cùng màn hình; chặn xóa nếu đã có sản phẩm (BR04). |
| | 3. Sản phẩm & Tồn kho | `admin/products.php` | CRUD bảng `SAN_PHAM`, upload ảnh (`public/uploads/`), sửa giá & tồn kho (`>= 0`, BR03). |
| | 4. Đơn hàng | `admin/orders.php` | Xem chi tiết đơn hàng, duyệt chuyển trạng thái tuần tự `Chờ xác nhận` → `Đang giao` → `Hoàn thành`, hoặc `Hủy` hoàn kho (BR06). |
| | 5. Đổi trả, Ship & Kho | `admin/returns.php` | Gộp 3 tab nghiệp vụ hậu mãi: **Tab Đổi trả** (`DOI_TRA`: duyệt/từ chối, lập phiếu lấy hàng hoàn, kiểm kho kết thúc BR09–BR11), **Tab Phiếu ship** (`PHIEU_SHIP`: cập nhật vận đơn `Chờ lấy` → `Đang vận chuyển` → `Hoàn tất`), **Tab Phiếu kho** (`PHIEU_KHO`: lịch sử nhập lại kho / hàng hư hỏng / hủy). |
| **Khách hàng** | 6. Khách hàng | `admin/customers.php` | Xem danh sách khách (`TAI_KHOAN`), sửa thông tin, khóa/mở tài khoản (chỉ khóa được khi khách chưa có đơn — BR05), đặt lại mật khẩu, gửi mail thông báo (`storage/mail_log.txt`). |
| | 7. Bình luận | `admin/comments.php` | Kiểm duyệt danh sách bình luận (`BINH_LUAN`), ẩn/khóa hoặc mở hiển thị bình luận vi phạm (BR08). |

*(Các đường dẫn cũ `admin/styles.php`, `admin/shipping.php`, `admin/warehouse.php` vẫn được giữ dạng redirect sang trang gộp tương ứng để tránh lỗi truy cập link cũ).*

---

## 5. Bộ Test Case kiểm thử thực tế (Customer & Admin)

### A. Kiểm thử phía Khách hàng (`khachhang` / `Khach@123`)
| Mã TC | Kịch bản kiểm thử | Các bước thực hiện | Kết quả mong đợi |
| :--- | :--- | :--- | :--- |
| **TC01** | Bắt buộc đăng nhập khi mua hàng (BR01) | Đăng xuất (hoặc mở ẩn danh) → Vào chi tiết 1 sản phẩm → Bấm **Thêm vào giỏ hàng** hoặc truy cập trực tiếp `cart.php`. | Hệ thống chuyển hướng về `login.php` và hiển thị cảnh báo yêu cầu đăng nhập. |
| **TC02** | Tìm kiếm, lọc & đổi biến thể Size/Màu | Vào `products.php` → Chọn loại `Áo thun` + phong cách `Đường phố` → Mở `Áo thun Oversize Graphic Street` → Click nút biến thể Size `XL · Be`. | Danh sách lọc chính xác; trang chi tiết đổi đúng sang biến thể Size `XL`, Màu `Be` với ảnh & tồn kho tương ứng. |
| **TC03** | Kiểm tra giới hạn tồn kho trong Giỏ (BR03) | Đăng nhập `khachhang` → Thêm sản phẩm còn 12 cái vào giỏ → Vào `cart.php` nhập số lượng `999` (hoặc chỉnh DOM `max` rồi bấm **Cập nhật**). | Từ chối cập nhật, hiện thông báo vượt quá tồn kho hiện tại; tổng số lượng giữ nguyên giá trị hợp lệ. |
| **TC04** | Đặt hàng COD trừ kho & ghi Mail Log (BR12) | Tại `cart.php` có ít nhất 1 SP → Vào `checkout.php` → Nhập Họ tên, SĐT `≥ 9` số, Địa chỉ → Chọn **COD** → **Xác nhận đặt hàng**. | Tạo đơn `Chờ xác nhận`, số lượng tồn kho `SAN_PHAM` giảm tương ứng, giỏ hàng rỗng, `storage/mail_log.txt` ghi nhận email xác nhận đơn. |
| **TC05** | Đặt hàng Online mô phỏng (FR20) | Tại `checkout.php` chọn **Thanh toán Online (Giả lập)** → Bấm **Xác nhận đặt hàng** → Ở `payment_gateway.php` thử chọn *Hủy / Thất bại* rồi thử lại với *Thanh toán thành công*. | Chọn Thất bại không trừ kho/giữ nguyên giỏ hàng; chọn Thành công mới ghi đơn hoàn chỉnh vào CSDL và dọn giỏ hàng. |
| **TC06** | Khách hàng tự hủy đơn (BR06) | Vào `orders.php` → Mở đơn đang ở trạng thái **Chờ xác nhận** → Bấm **Hủy đơn hàng**. | Trạng thái đơn chuyển thành `Đã hủy`, tồn kho sản phẩm được cộng hoàn trả lại đúng số lượng đã đặt. |
| **TC07** | Gửi yêu cầu Đổi trả trong hạn 7 ngày (BR09) | Dùng đơn hàng đã ở trạng thái **Hoàn thành** (`NgayHoanThanh` trong 7 ngày) → Mở `order_detail.php` → Điền form *Yêu cầu đổi hàng / hoàn tiền* và gửi. | Tạo bản ghi `DOI_TRA` trạng thái `Chờ duyệt` cho đúng `MaDH` + `MaSP` đó. |

### B. Kiểm thử phía Quản trị (`admin` / `Admin@123`)
| Mã TC | Kịch bản kiểm thử | Các bước thực hiện | Kết quả mong đợi |
| :--- | :--- | :--- | :--- |
| **TC08** | Phân quyền truy cập Admin (BR01) | Đăng nhập bằng tài khoản `khachhang` → Gõ thẳng URL `/admin/index.php`. | Chặn truy cập và điều hướng ra khỏi vùng quản trị. |
| **TC09** | Bảo vệ ràng buộc xóa Danh mục (BR04) | Vào `admin/categories.php` → Bấm xóa loại `Áo thun` (đang có 6 SP) → Sau đó thêm mới loại `Phụ kiện test` rồi xóa chính loại vừa thêm. | Chặn xóa `Áo thun` với cảnh báo BR04; loại `Phụ kiện test` (0 sản phẩm) xóa thành công. |
| **TC10** | Quy trình duyệt đơn tuần tự (BR06) | Vào `admin/orders.php` → Chọn đơn **Chờ xác nhận** → Bấm `Giao hàng` (`Đang giao`) → Sau đó bấm `Hoàn thành`. | Không cho phép nhảy cóc hoặc quay ngược từ `Hoàn thành` về `Chờ xác nhận`; khi `Hoàn thành` cập nhật `NgayHoanThanh`. |
| **TC11** | Quy trình Đổi trả + Ship + Kho (BR10, BR11) | Vào `admin/returns.php` → Duyệt yêu cầu `Chờ duyệt` (TC07) → Lập phiếu ship `Lấy hàng hoàn` → Bấm kiểm kho **Nguyên vẹn** (hoặc **Hư hỏng**). | Kiểm kho `Nguyên vẹn` cộng lại tồn kho + lập phiếu `Nhập lại kho`; kiểm kho `Hư hỏng` không cộng kho + lập 2 phiếu (`Hàng hư hỏng` & `Hủy`); sang tab **Phiếu ship** & **Phiếu kho** thấy đủ dữ liệu liên kết. |
| **TC12** | Khóa Khách hàng (BR05) & Khóa Bình luận (BR08) | Vào `admin/customers.php` thử khóa khách `khachhang` (đã có đơn) vs tạo user mới chưa mua hàng rồi khóa; vào `admin/comments.php` bấm **Khóa** 1 bình luận. | `khachhang` đã có đơn bị chặn khóa (BR05); khách chưa có đơn khóa/mở khóa được; bình luận bị khóa biến mất khỏi `product_detail.php`. |

---

## 6. Sao lưu CSDL hằng ngày
Chạy tệp `database/backup_mysql.bat` (dùng `mysqldump` của WampServer) hoặc cấu hình Windows Task Scheduler chạy định kỳ mỗi ngày lúc `02:00`.
