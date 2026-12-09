<?php
require_once __DIR__ . '/config/order_service.php';
$user = require_login(); // BR01
$pdo = getDB();
$maGH = ensure_user_cart((int) $user['MaTK']);

$stmt = $pdo->prepare(
    'SELECT ct.*, s.TenSP, s.Gia, s.SoLuong AS TonKho
     FROM CT_GIO_HANG ct
     JOIN SAN_PHAM s ON ct.MaSP = s.MaSP
     WHERE ct.MaGH = ?'
);
$stmt->execute([$maGH]);
$items = $stmt->fetchAll();

if (empty($items)) {
    set_flash('warning', 'Giỏ hàng phải có ít nhất 1 sản phẩm mới được thanh toán (BR02).');
    redirect('cart.php');
}

$tongTien = 0;
foreach ($items as $it) {
    $tongTien += (int) $it['Gia'] * (int) $it['SoLuong'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ten = trim($_POST['TenNguoiNhan'] ?? '');
    $sdt = trim($_POST['SDT'] ?? '');
    $diaChi = trim($_POST['DiaChi'] ?? '');
    $hinhThucTT = ($_POST['HinhThucTT'] ?? 'COD') === 'Online' ? 'Online' : 'COD';

    if ($ten === '' || mb_strlen($sdt) < 9 || mb_strlen($diaChi) < 5) {
        set_flash('danger', 'Vui lòng nhập đầy đủ họ tên, SĐT (≥ 9 số) và địa chỉ nhận hàng.');
    } else {
        if ($hinhThucTT === 'Online') {
            $_SESSION['pending_checkout'] = [
                'TenNguoiNhan' => $ten,
                'SDT' => $sdt,
                'DiaChi' => $diaChi,
                'TongTien' => $tongTien,
            ];
            redirect('payment_gateway.php');
        }

        try {
            $maDH = place_order_from_cart($user, $ten, $diaChi, $sdt, 'COD');
            set_flash('success', "Đặt hàng #$maDH thành công! Email xác nhận đã được ghi nhận (BR12).");
            redirect('order_detail.php?id=' . $maDH);
        } catch (Throwable $e) {
            set_flash('danger', $e->getMessage());
        }
    }
}

$pageTitle = 'Thanh toán & Đặt hàng';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <h3 class="fw-black mb-0">Thanh toán &amp; Đặt hàng</h3>
    <div class="d-flex align-items-center gap-3">
      <a href="<?= e(base_url('cart.php')) ?>" class="step-pill text-decoration-none"><span class="step-num">✓</span> Giỏ hàng</a>
      <span class="text-muted">→</span>
      <div class="step-pill active"><span class="step-num">2</span> Thanh toán</div>
      <span class="text-muted">→</span>
      <div class="step-pill"><span class="step-num">3</span> Hoàn tất</div>
    </div>
  </div>
  <form method="post" class="row g-4">
    <div class="col-lg-8 vstack gap-4">
      <div class="card border rounded-4 p-4">
        <h5 class="fw-bold mb-3">Thông tin nhận hàng</h5>
        <div class="row g-3">
          <div class="col-sm-6">
            <label class="form-label small fw-semibold">Tên người nhận <span class="text-danger">*</span></label>
            <input type="text" name="TenNguoiNhan" class="form-control" required value="<?= e($_POST['TenNguoiNhan'] ?? $user['HoTen']) ?>">
          </div>
          <div class="col-sm-6">
            <label class="form-label small fw-semibold">Số điện thoại <span class="text-danger">*</span></label>
            <input type="text" name="SDT" class="form-control" required value="<?= e($_POST['SDT'] ?? ($user['SDT'] ?? '')) ?>">
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold">Địa chỉ giao hàng <span class="text-danger">*</span></label>
            <input type="text" name="DiaChi" class="form-control" required value="<?= e($_POST['DiaChi'] ?? ($user['DiaChi'] ?? '')) ?>">
          </div>
        </div>
      </div>

      <div class="card border rounded-4 p-4">
        <h5 class="fw-bold mb-3">Hình thức thanh toán</h5>
        <div class="row g-3">
          <div class="col-sm-6">
            <label class="border rounded-3 p-3 d-flex gap-2 align-items-start w-100 cursor-pointer">
              <input type="radio" name="HinhThucTT" value="COD" checked class="mt-1">
              <div>
                <div class="fw-semibold"><i class="bi bi-truck text-danger me-1"></i>Thanh toán khi nhận hàng (COD)</div>
                <div class="small text-muted">Thanh toán tiền mặt cho shipper.</div>
              </div>
            </label>
          </div>
          <div class="col-sm-6">
            <label class="border rounded-3 p-3 d-flex gap-2 align-items-start w-100 cursor-pointer">
              <input type="radio" name="HinhThucTT" value="Online" class="mt-1">
              <div>
                <div class="fw-semibold"><i class="bi bi-credit-card text-danger me-1"></i>Thanh toán Online (Giả lập)</div>
                <div class="small text-muted">Chuyển sang cổng thanh toán mô phỏng (FR20).</div>
              </div>
            </label>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card border rounded-4 p-4 shadow-sm">
        <h5 class="fw-bold mb-3">Đơn hàng (<?= count($items) ?> sản phẩm)</h5>
        <div class="vstack gap-2 border-bottom pb-3 mb-3 small">
          <?php foreach ($items as $it): ?>
            <div class="d-flex justify-content-between gap-2">
              <div>
                <div class="fw-semibold"><?= e($it['TenSP']) ?></div>
                <div class="text-muted"><?= e($it['Size']) ?> · <?= e($it['Mau']) ?> × <?= (int) $it['SoLuong'] ?></div>
              </div>
              <span class="fw-bold"><?= format_vnd($it['Gia'] * $it['SoLuong']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-4">
          <span class="fw-semibold">Tổng thanh toán</span>
          <span class="fs-4 fw-black text-danger"><?= format_vnd($tongTien) ?></span>
        </div>
        <button type="submit" class="btn btn-brand w-100 py-2 fw-semibold">
          Xác nhận đặt hàng <i class="bi bi-arrow-right ms-1"></i>
        </button>
      </div>
    </div>
  </form>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
