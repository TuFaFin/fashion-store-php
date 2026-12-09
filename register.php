<?php
require_once __DIR__ . '/config/app.php';
if (is_logged_in()) {
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tenDN = trim($_POST['TenDN'] ?? '');
    $hoTen = trim($_POST['HoTen'] ?? '');
    $email = trim($_POST['Email'] ?? '');
    $sdt = trim($_POST['SDT'] ?? '');
    $diaChi = trim($_POST['DiaChi'] ?? '');
    $matKhau = $_POST['MatKhau'] ?? '';
    $xacNhan = $_POST['XacNhanMatKhau'] ?? '';

    if ($tenDN === '' || $hoTen === '' || $email === '' || $matKhau === '') {
        set_flash('danger', 'Vui lòng nhập đầy đủ các trường bắt buộc.');
    } elseif (strlen($matKhau) < 6) {
        set_flash('danger', 'Mật khẩu phải từ 6 ký tự trở lên.');
    } elseif ($matKhau !== $xacNhan) {
        set_flash('danger', 'Xác nhận mật khẩu không khớp.');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash('danger', 'Email không đúng định dạng.');
    } else {
        $pdo = getDB();
        $chk = $pdo->prepare('SELECT MaTK, TenDN, Email FROM TAI_KHOAN WHERE TenDN = ? OR Email = ? LIMIT 1');
        $chk->execute([$tenDN, $email]);
        $dup = $chk->fetch();
        if ($dup) {
            set_flash('danger', $dup['TenDN'] === $tenDN ? 'Tên đăng nhập đã tồn tại.' : 'Email đã được sử dụng.');
        } else {
            try {
                $pdo->beginTransaction();
                $hash = password_hash($matKhau, PASSWORD_BCRYPT);
                $ins = $pdo->prepare(
                    "INSERT INTO TAI_KHOAN (TenDN, MatKhau, HoTen, Email, SDT, DiaChi, VaiTro, TrangThai)
                     VALUES (?, ?, ?, ?, ?, ?, 'KhachHang', 'Hoạt động')"
                );
                $ins->execute([$tenDN, $hash, $hoTen, $email, $sdt ?: null, $diaChi ?: null]);
                $newId = (int) $pdo->lastInsertId();

                // BR07: Mỗi khách hàng có đúng 1 giỏ hàng
                $pdo->prepare('INSERT INTO GIO_HANG (MaTK) VALUES (?)')->execute([$newId]);
                $pdo->commit();

                $_SESSION['user_id'] = $newId;
                set_flash('success', 'Đăng ký tài khoản thành công!');
                redirect('index.php');
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                set_flash('danger', 'Lỗi đăng ký: ' . $e->getMessage());
            }
        }
    }
}

$pageTitle = 'Đăng ký tài khoản';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-7 col-lg-6">
      <div class="card border-0 shadow-sm rounded-4 p-4">
        <h3 class="fw-bold text-center mb-1">Đăng ký tài khoản</h3>
        <p class="text-muted text-center small mb-4">Tạo tài khoản mua sắm trực tuyến tại LUMIÈRE</p>

        <form method="post" class="row g-3">
          <div class="col-sm-6">
            <label class="form-label small fw-semibold">Tên đăng nhập <span class="text-danger">*</span></label>
            <input type="text" name="TenDN" class="form-control" required value="<?= e($_POST['TenDN'] ?? '') ?>">
          </div>
          <div class="col-sm-6">
            <label class="form-label small fw-semibold">Họ và tên <span class="text-danger">*</span></label>
            <input type="text" name="HoTen" class="form-control" required value="<?= e($_POST['HoTen'] ?? '') ?>">
          </div>
          <div class="col-sm-6">
            <label class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
            <input type="email" name="Email" class="form-control" required value="<?= e($_POST['Email'] ?? '') ?>">
          </div>
          <div class="col-sm-6">
            <label class="form-label small fw-semibold">Số điện thoại</label>
            <input type="text" name="SDT" class="form-control" value="<?= e($_POST['SDT'] ?? '') ?>">
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold">Địa chỉ</label>
            <input type="text" name="DiaChi" class="form-control" value="<?= e($_POST['DiaChi'] ?? '') ?>">
          </div>
          <div class="col-sm-6">
            <label class="form-label small fw-semibold">Mật khẩu <span class="text-danger">*</span></label>
            <input type="password" name="MatKhau" class="form-control" required minlength="6">
          </div>
          <div class="col-sm-6">
            <label class="form-label small fw-semibold">Xác nhận mật khẩu <span class="text-danger">*</span></label>
            <input type="password" name="XacNhanMatKhau" class="form-control" required minlength="6">
          </div>
          <div class="col-12 mt-3">
            <button type="submit" class="btn btn-brand w-100 py-2 fw-semibold">Tạo tài khoản</button>
          </div>
        </form>

        <p class="text-center small mt-4 mb-0">
          Đã có tài khoản? <a href="<?= e(base_url('login.php')) ?>" class="text-danger fw-semibold">Đăng nhập</a>
        </p>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
