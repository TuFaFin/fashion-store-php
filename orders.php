<?php
require_once __DIR__ . '/config/app.php';
$user = require_login();
$pdo = getDB();

$ordStmt = $pdo->prepare(
    'SELECT d.*, (SELECT COUNT(*) FROM CT_DON_HANG c WHERE c.MaDH = d.MaDH) AS soSP
     FROM DON_HANG d
     WHERE d.MaTK = ?
     ORDER BY d.NgayDat DESC'
);
$ordStmt->execute([$user['MaTK']]);
$orders = $ordStmt->fetchAll();

$retStmt = $pdo->prepare(
    'SELECT dt.*, s.TenSP
     FROM DOI_TRA dt
     JOIN DON_HANG d ON dt.MaDH = d.MaDH
     JOIN SAN_PHAM s ON dt.MaSP = s.MaSP
     WHERE d.MaTK = ?
     ORDER BY dt.NgayYeuCau DESC'
);
$retStmt->execute([$user['MaTK']]);
$returns = $retStmt->fetchAll();

$pageTitle = 'Đơn hàng của tôi';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container py-4">
  <h3 class="fw-bold mb-1">Đơn hàng của tôi</h3>
  <p class="text-muted small mb-4">Theo dõi trạng thái giao hàng, hủy đơn chưa giao hoặc yêu cầu đổi trả (≤ 7 ngày).</p>

  <?php if (empty($orders)): ?>
    <div class="border border-dashed rounded-4 bg-light p-5 text-center">
      <h6 class="fw-bold">Bạn chưa có đơn hàng nào</h6>
      <a href="<?= e(base_url('products.php')) ?>" class="btn btn-brand btn-sm px-4 mt-2">Khám phá sản phẩm</a>
    </div>
  <?php else: ?>
    <div class="vstack gap-3 mb-5">
      <?php foreach ($orders as $o): ?>
        <a href="<?= e(base_url('order_detail.php?id=' . $o['MaDH'])) ?>" class="card border rounded-4 p-3 text-decoration-none text-dark">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <strong>Đơn hàng #<?= (int) $o['MaDH'] ?></strong>
                <span class="badge rounded-pill <?= status_badge_class($o['TrangThai']) ?>"><?= e($o['TrangThai']) ?></span>
                <span class="badge bg-light text-dark border"><?= e($o['HinhThucTT']) ?></span>
              </div>
              <div class="small text-muted mt-1">
                Đặt lúc: <?= format_dt($o['NgayDat']) ?> · <?= (int) $o['soSP'] ?> dòng sản phẩm
              </div>
            </div>
            <div class="text-end">
              <div class="small text-muted">Tổng tiền</div>
              <div class="fw-bold text-danger"><?= format_vnd($o['TongTien']) ?></div>
            </div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($returns)): ?>
    <h4 class="fw-bold mb-3">Yêu cầu đổi trả của tôi</h4>
    <div class="vstack gap-2">
      <?php foreach ($returns as $r): ?>
        <div class="card border rounded-4 p-3 small">
          <div class="d-flex justify-content-between flex-wrap gap-2">
            <div>
              <strong>Yêu cầu #<?= (int) $r['MaDT'] ?></strong>
              <span class="badge rounded-pill <?= status_badge_class($r['TrangThai']) ?> ms-1"><?= e($r['TrangThai']) ?></span>
              <span class="badge bg-light text-dark border ms-1"><?= e($r['HinhThuc']) ?></span>
            </div>
            <span class="text-muted"><?= format_dt($r['NgayYeuCau']) ?></span>
          </div>
          <div class="mt-2">Sản phẩm: <strong><?= e($r['TenSP']) ?></strong> (SL: <?= (int) $r['SoLuong'] ?>) · Đơn #<?= (int) $r['MaDH'] ?></div>
          <div class="text-muted">Lý do: <?= e($r['LyDo']) ?></div>
          <?php if ((int) $r['SoTienHoan'] > 0): ?>
            <div class="text-success fw-bold mt-1">Số tiền hoàn: <?= format_vnd($r['SoTienHoan']) ?></div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
