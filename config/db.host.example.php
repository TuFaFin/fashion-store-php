<?php
/**
 * File mẫu cấu hình khi up lên Shared Host (InfinityFree / cPanel / DirectAdmin).
 * Cách dùng: Đổi tên file này thành "db.host.php" (hoặc sửa trực tiếp config/db.php)
 * rồi điền đúng thông số MySQL từ trang quản trị Hosting.
 */

define('DB_HOST', 'sqlXXX.infinityfree.com'); // VD InfinityFree: sql100.infinityfree.com | cPanel: localhost
define('DB_PORT', '3306');
define('DB_NAME', 'if0_XXXXXXXX_fashion');    // Tên Database đã tạo trên host
define('DB_USER', 'if0_XXXXXXXX');            // MySQL Username trên host
define('DB_PASS', 'MAT_KHAU_HOST_CUA_BAN');   // MySQL Password trên host
