<?php
/**
 * Cấu hình kết nối CSDL MySQL (PDO)
 * - Chạy local WampServer: giữ nguyên localhost / root / ''
 * - Up lên Shared Host (InfinityFree / cPanel): tạo file config/db.host.php
 *   (hoặc sửa trực tiếp 5 dòng define bên dưới theo thông số host cấp)
 */

if (file_exists(__DIR__ . '/db.host.php')) {
    require_once __DIR__ . '/db.host.php';
}

if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_PORT')) define('DB_PORT', '3306');
if (!defined('DB_NAME')) define('DB_NAME', 'fashion_store');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');

function getDB(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            $isLocal = in_array(DB_HOST, ['localhost', '127.0.0.1'], true);
            $detail = $isLocal ? htmlspecialchars($e->getMessage()) : 'Vui lòng kiểm tra thông số Host / Database / User / Password trong config/db.php hoặc config/db.host.php.';
            die(
                '<div style="font-family:Arial,sans-serif;max-width:640px;margin:40px auto;padding:20px;border:1px solid #fecdd3;background:#fff1f2;border-radius:12px;">'
                . '<h3 style="color:#be123c;margin-top:0;">Không thể kết nối CSDL MySQL</h3>'
                . '<p>Vui lòng kiểm tra kết nối MySQL và đảm bảo đã import CSDL (<code>database/fashion_store.sql</code> ở local hoặc <code>database/fashion_store_host.sql</code> trên host).</p>'
                . '<p style="color:#666;font-size:13px;">' . $detail . '</p>'
                . '</div>'
            );
        }
    }
    return $pdo;
}
