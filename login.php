<?php
require_once __DIR__ . '/config/app.php';
if (is_logged_in()) {
    redirect(is_admin() ? 'admin/index.php' : 'index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tenDN = trim($_POST['TenDN'] ?? '');
    $matKhau = $_POST['MatKhau'] ?? '';

    if ($tenDN === '' || $matKhau === '') {
        set_flash('danger', 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.');
    } else {
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT * FROM TAI_KHOAN WHERE TenDN = ? OR Email = ? LIMIT 1');
        $stmt->execute([$tenDN, $tenDN]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($matKhau, $user['MatKhau'])) {
            set_flash('danger', 'Tên đăng nhập hoặc mật khẩu không chính xác.');
        } elseif ($user['TrangThai'] === 'Khóa') {
            set_flash('danger', 'Tài khoản đã bị khóa. Vui lòng liên hệ quản trị viên.');
        } else {
            ensure_user_cart((int) $user['MaTK']);
            $_SESSION['user_id'] = (int) $user['MaTK'];
            set_flash('success', 'Đăng nhập thành công! Xin chào ' . $user['HoTen'] . '.');
            redirect($user['VaiTro'] === 'NhanVien' ? 'admin/index.php' : 'index.php');
        }
    }
}

$pageTitle = 'Đăng nhập';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container py-5">
  <div class="row justify-content-center align-items-center">
    <div class="col-md-6 col-lg-5">
      <div class="card border shadow-sm rounded-4 p-4 p-sm-5">
        <div class="text-center mb-4">
          <div class="d-inline-flex align-items-center gap-1 fw-bold fs-4 mb-1">
            <span>LUMIÈRE</span>
            <span class="rounded-circle bg-danger d-inline-block" style="width:7px;height:7px;"></span>
          </div>
          <h4 class="fw-bold mb-1">Đăng nhập tài khoản</h4>
          <p class="text-muted small mb-0">Trải nghiệm mua sắm tối giản &amp; theo dõi đơn hàng tiện lợi</p>
        </div>

        <form method="post">
          <div class="mb-3">
            <label class="form-label small fw-semibold">Tên đăng nhập hoặc Email</label>
            <div class="input-group">
              <span class="input-group-text bg-light border-end-0"><i class="bi bi-person text-muted"></i></span>
              <input type="text" name="TenDN" id="loginUser" class="form-control border-start-0" placeholder="Nhập tên đăng nhập hoặc email" required value="<?= e($_POST['TenDN'] ?? '') ?>">
            </div>
          </div>
          <div class="mb-4">
            <label class="form-label small fw-semibold">Mật khẩu</label>
            <div class="input-group">
              <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock text-muted"></i></span>
              <input type="password" name="MatKhau" id="loginPass" class="form-control border-start-0" placeholder="••••••••" required>
            </div>
          </div>
          <button type="submit" class="btn btn-brand w-100 py-2 fw-semibold">Đăng nhập</button>
        </form>

        <p class="text-center small text-muted mt-4 mb-0">
          Bạn chưa có tài khoản? <a href="<?= e(base_url('register.php')) ?>" class="text-danger fw-semibold text-decoration-none">Đăng ký ngay</a>
        </p>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
