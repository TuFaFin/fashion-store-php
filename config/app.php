<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

/**
 * Tự động xác định BASE_URL dù đặt ở root hosting (htdocs/), thư mục con hoặc WampServer
 * Tương thích cả môi trường có open_basedir / symlink trên InfinityFree & cPanel.
 */
function base_url(string $path = ''): string
{
    static $baseUrl = null;
    if ($baseUrl === null) {
        $baseUrl = '';
        $appRoot = rtrim(str_replace('\\', '/', dirname(__DIR__)), '/');
        $appReal = @realpath(dirname(__DIR__));
        $appRealNorm = $appReal ? rtrim(str_replace('\\', '/', $appReal), '/') : $appRoot;

        $docRaw = $_SERVER['DOCUMENT_ROOT'] ?? '';
        $docNorm = rtrim(str_replace('\\', '/', $docRaw), '/');
        $docReal = $docRaw !== '' ? @realpath($docRaw) : false;
        $docRealNorm = $docReal ? rtrim(str_replace('\\', '/', $docReal), '/') : $docNorm;

        if ($docRealNorm !== '' && str_starts_with($appRealNorm, $docRealNorm)) {
            $baseUrl = substr($appRealNorm, strlen($docRealNorm));
        } elseif ($docNorm !== '' && str_starts_with($appRoot, $docNorm)) {
            $baseUrl = substr($appRoot, strlen($docNorm));
        } else {
            // Fallback không phụ thuộc DOCUMENT_ROOT khi open_basedir chặn realpath
            $scriptFile = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME'] ?? '');
            $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
            if ($scriptFile !== '' && $scriptName !== '') {
                $prefix = str_starts_with($scriptFile, $appRealNorm) ? $appRealNorm
                    : (str_starts_with($scriptFile, $appRoot) ? $appRoot : '');
                if ($prefix !== '') {
                    $relScript = substr($scriptFile, strlen($prefix));
                    if ($relScript !== '' && str_ends_with($scriptName, $relScript)) {
                        $baseUrl = substr($scriptName, 0, -strlen($relScript));
                    }
                }
            }
        }
        $baseUrl = rtrim($baseUrl, '/');
    }
    $clean = ltrim($path, '/');
    return $clean === '' ? ($baseUrl !== '' ? $baseUrl : '/') : $baseUrl . '/' . $clean;
}

function redirect(string $path): never
{
    header('Location: ' . base_url($path));
    exit;
}

function e(?string $str): string
{
    return htmlspecialchars((string) $str, ENT_QUOTES, 'UTF-8');
}

function format_vnd($amount): string
{
    return number_format((int) $amount, 0, ',', '.') . ' đ';
}

function format_dt(?string $dt): string
{
    if (!$dt) return '—';
    return date('d/m/Y H:i', strtotime($dt));
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = [
        'type' => $type, // success | danger | warning | info
        'message' => $message,
    ];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $flashes;
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $cachedUser = false;
    if ($cachedUser !== false) {
        return $cachedUser;
    }
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT MaTK, TenDN, HoTen, Email, SDT, DiaChi, VaiTro, TrangThai FROM TAI_KHOAN WHERE MaTK = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user || $user['TrangThai'] === 'Khóa') {
        unset($_SESSION['user_id']);
        $cachedUser = null;
        return null;
    }
    $cachedUser = $user;
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && $u['VaiTro'] === 'NhanVien';
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        set_flash('warning', 'Vui lòng đăng nhập để thực hiện thao tác này (BR01).');
        redirect('login.php');
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if ($user['VaiTro'] !== 'NhanVien') {
        set_flash('danger', 'Bạn không có quyền truy cập trang quản trị.');
        redirect('index.php');
    }
    return $user;
}

function get_cart_count(): int
{
    $user = current_user();
    if (!$user) return 0;
    $pdo = getDB();
    $stmt = $pdo->prepare(
        'SELECT COALESCE(SUM(ct.SoLuong), 0) AS total
         FROM GIO_HANG gh
         JOIN CT_GIO_HANG ct ON gh.MaGH = ct.MaGH
         WHERE gh.MaTK = ?'
    );
    $stmt->execute([$user['MaTK']]);
    return (int) $stmt->fetchColumn();
}

function ensure_user_cart(int $maTK): int
{
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT MaGH FROM GIO_HANG WHERE MaTK = ?');
    $stmt->execute([$maTK]);
    $maGH = $stmt->fetchColumn();
    if ($maGH) return (int) $maGH;

    $ins = $pdo->prepare('INSERT INTO GIO_HANG (MaTK) VALUES (?)');
    $ins->execute([$maTK]);
    return (int) $pdo->lastInsertId();
}

function status_badge_class(string $status): string
{
    return match ($status) {
        'Chờ xác nhận', 'Chờ duyệt', 'Chờ lấy', 'Hàng hư hỏng' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        'Đang giao', 'Đã duyệt', 'Đang vận chuyển' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
        'Hoàn thành', 'Hoàn tất', 'Hoạt động', 'Hiển thị', 'Nhập lại kho' => 'bg-success-subtle text-success-emphasis border border-success-subtle',
        'Đã hủy', 'Từ chối', 'Khóa', 'Hủy' => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
        default => 'bg-secondary-subtle text-secondary-emphasis',
    };
}

function color_hex(string $mau): string
{
    return match ($mau) {
        'Trắng' => '#ffffff',
        'Đen' => '#18181b',
        'Be' => '#e5d5bc',
        'Xanh navy' => '#1e3a5f',
        'Xám' => '#9ca3af',
        'Xanh denim' => '#3b5998',
        'Hồng pastel' => '#f9a8d4',
        'Nâu' => '#7c5338',
        'Xanh rêu' => '#4d6b3c',
        default => '#d4d4d8',
    };
}

/**
 * Giả lập gửi email: lưu nhật ký ra storage/mail_log.txt để kiểm chứng trên WampServer
 */
function send_simulated_mail(string $to, string $subject, string $body): void
{
    $dir = dirname(__DIR__) . '/storage';
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    $entry = "================ [" . date('Y-m-d H:i:s') . "] ================\n"
        . "Tới: $to\n"
        . "Tiêu đề: $subject\n"
        . "Nội dung:\n$body\n"
        . "==========================================================\n\n";
    file_put_contents($dir . '/mail_log.txt', $entry, FILE_APPEND);
}
