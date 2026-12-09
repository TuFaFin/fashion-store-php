<?php
require_once __DIR__ . '/config/order_service.php';
$user = require_login();

$pending = $_SESSION['pending_checkout'] ?? null;
if (!$pending) {
    redirect('checkout.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = $_POST['result'] ?? '';
    if ($result === 'success') {
        try {
            $maDH = place_order_from_cart(
                $user,
                $pending['TenNguoiNhan'],
                $pending['DiaChi'],
                $pending['SDT'],
                'Online'
            );
            unset($_SESSION['pending_checkout']);
            set_flash('success', "Thanh toán Online thành công! Đơn hàng #$maDH đã được tạo và gửi mail xác nhận.");
            redirect('order_detail.php?id=' . $maDH);
        } catch (Throwable $e) {
            unset($_SESSION['pending_checkout']);
            set_flash('danger', $e->getMessage());
            redirect('cart.php');
        }
    } else {
        unset($_SESSION['pending_checkout']);
        set_flash('danger', 'Thanh toán trực tuyến thất bại. Đơn hàng chưa được tạo, giỏ hàng vẫn giữ nguyên.');
        redirect('checkout.php');
    }
}

$pageTitle = 'Cổng thanh toán giả lập';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-5">
      <div class="card border-0 shadow rounded-4 p-4 text-center">
        <div class="text-success fw-bold small text-uppercase mb-3">
          <i class="bi bi-shield-check fs-4 d-block mb-1"></i>
          Cổng Thanh Toán Giả Lập (FR20)
        </div>

        <div class="bg-light rounded-3 p-3 mb-3">
          <div class="small text-muted">Số tiền cần thanh toán</div>
          <div class="fs-2 fw-black text-danger my-1"><?= format_vnd($pending['TongTien']) ?></div>
          <div class="small text-muted">
            Người nhận: <strong><?= e($pending['TenNguoiNhan']) ?></strong> · <?= e($pending['SDT']) ?>
          </div>
        </div>

        <p class="small text-muted mb-4">
          Chọn kết quả mô phỏng giao dịch thanh toán bên dưới:
        </p>

        <form method="post" class="vstack gap-2">
          <button type="submit" name="result" value="success" class="btn btn-success rounded-pill py-2 fw-semibold">
            <i class="bi bi-check-circle me-1"></i> Thanh toán thành công
          </button>
          <button type="submit" name="result" value="fail" class="btn btn-outline-danger rounded-pill py-2 fw-semibold">
            <i class="bi bi-x-circle me-1"></i> Thanh toán thất bại
          </button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
