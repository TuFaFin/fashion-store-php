<?php
require_once __DIR__ . '/config/app.php';
$user = require_login();
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'profile') {
        $hoTen = trim($_POST['HoTen'] ?? '');
        $email = trim($_POST['Email'] ?? '');
        $sdt = trim($_POST['SDT'] ?? '');
        $diaChi = trim($_POST['DiaChi'] ?? '');

        if ($hoTen === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('danger', 'Vui lòng nhập họ tên và email hợp lệ.');
        } else {
            $chk = $pdo->prepare('SELECT MaTK FROM TAI_KHOAN WHERE Email = ? AND MaTK != ?');
            $chk->execute([$email, $user['MaTK']]);
            if ($chk->fetch()) {
                set_flash('danger', 'Email đã được tài khoản khác sử dụng.');
            } else {
                $pdo->prepare('UPDATE TAI_KHOAN SET HoTen = ?, Email = ?, SDT = ?, DiaChi = ? WHERE MaTK = ?')
                    ->execute([$hoTen, $email, $sdt ?: null, $diaChi ?: null, $user['MaTK']]);
                set_flash('success', 'Cập nhật thông tin cá nhân thành công!');
                redirect('profile.php');
            }
        }
    } elseif ($action === 'password') {
        $old = $_POST['matKhauCu'] ?? '';
        $new = $_POST['matKhauMoi'] ?? '';
        $confirm = $_POST['xacNhanMoi'] ?? '';

        $stmt = $pdo->prepare('SELECT MatKhau FROM TAI_KHOAN WHERE MaTK = ?');
        $stmt->execute([$user['MaTK']]);
        $hash = $stmt->fetchColumn();

        if (!password_verify($old, $hash)) {
            set_flash('danger', 'Mật khẩu hiện tại không đúng.');
        } elseif (strlen($new) < 6) {
            set_flash('danger', 'Mật khẩu mới phải từ 6 ký tự trở lên.');
        } elseif ($new !== $confirm) {
            set_flash('danger', 'Xác nhận mật khẩu mới không khớp.');
        } else {
            $pdo->prepare('UPDATE TAI_KHOAN SET MatKhau = ? WHERE MaTK = ?')
                ->execute([password_hash($new, PASSWORD_BCRYPT), $user['MaTK']]);
            set_flash('success', 'Đổi mật khẩu thành công!');
            redirect('profile.php');
        }
    }
}

$pageTitle = 'Tài khoản của tôi';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center border-bottom pb-3 mb-4 gap-2">
    <div>
      <h3 class="fw-bold mb-1">Thông tin tài khoản</h3>
      <p class="text-muted small mb-0">Cập nhật hồ sơ cá nhân và mật khẩu đăng nhập</p>
    </div>
    <div>
      <span class="badge bg-dark rounded-pill px-3 py-2"><?= $user['VaiTro'] === 'NhanVien' ? 'Nhân viên (Admin)' : 'Khách hàng' ?></span>
      <span class="badge <?= status_badge_class($user['TrangThai']) ?> rounded-pill px-3 py-2"><?= e($user['TrangThai']) ?></span>
    </div>
  </div>

  <div class="row g-4">
    <div class="col-lg-6">
      <form method="post" class="card border-0 shadow-sm rounded-4 p-4">
        <input type="hidden" name="action" value="profile">
        <h5 class="fw-bold mb-3"><i class="bi bi-person me-2 text-danger"></i>Hồ sơ cá nhân</h5>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Tên đăng nhập</label>
          <input type="text" class="form-control bg-light" disabled value="<?= e($user['TenDN']) ?>">
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Họ và tên</label>
          <input type="text" name="HoTen" class="form-control" required value="<?= e($user['HoTen']) ?>">
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Email</label>
          <input type="email" name="Email" class="form-control" required value="<?= e($user['Email']) ?>">
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Số điện thoại</label>
          <input type="text" name="SDT" class="form-control" value="<?= e($user['SDT'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Địa chỉ</label>
          <input type="text" name="DiaChi" class="form-control" value="<?= e($user['DiaChi'] ?? '') ?>">
        </div>
        <button type="submit" class="btn btn-brand w-100 py-2 fw-semibold">Lưu thay đổi</button>
      </form>
    </div>

    <div class="col-lg-6">
      <form method="post" class="card border-0 shadow-sm rounded-4 p-4">
        <input type="hidden" name="action" value="password">
        <h5 class="fw-bold mb-3"><i class="bi bi-key me-2 text-danger"></i>Đổi mật khẩu</h5>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Mật khẩu hiện tại</label>
          <input type="password" name="matKhauCu" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Mật khẩu mới</label>
          <input type="password" name="matKhauMoi" class="form-control" required minlength="6">
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Xác nhận mật khẩu mới</label>
          <input type="password" name="xacNhanMoi" class="form-control" required minlength="6">
        </div>
        <button type="submit" class="btn btn-outline-dark rounded-pill w-100 py-2 fw-semibold">Cập nhật mật khẩu</button>
      </form>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
