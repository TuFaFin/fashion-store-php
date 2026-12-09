<?php
require_once __DIR__ . '/config/app.php';
$user = require_login();
$pdo = getDB();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM DON_HANG WHERE MaDH = ?');
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order || ((int) $order['MaTK'] !== (int) $user['MaTK'] && !is_admin())) {
    set_flash('danger', 'Không tìm thấy đơn hàng.');
    redirect('orders.php');
}

$ctStmt = $pdo->prepare(
    'SELECT ct.*, s.TenSP, s.Size, s.Mau, s.HinhAnh
     FROM CT_DON_HANG ct
     JOIN SAN_PHAM s ON ct.MaSP = s.MaSP
     WHERE ct.MaDH = ?'
);
$ctStmt->execute([$id]);
$items = $ctStmt->fetchAll();

// Xử lý POST: Hủy đơn (BR06) hoặc Yêu cầu đổi trả (FR09, BR09)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'cancel') {
        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare('SELECT TrangThai FROM DON_HANG WHERE MaDH = ? FOR UPDATE');
            $lock->execute([$id]);
            $st = $lock->fetchColumn();
            if ($st !== 'Chờ xác nhận') {
                throw new RuntimeException("Không thể hủy đơn đang ở trạng thái \"$st\" (BR06).");
            }
            foreach ($items as $ct) {
                $pdo->prepare('UPDATE SAN_PHAM SET SoLuong = SoLuong + ? WHERE MaSP = ?')
                    ->execute([$ct['SoLuong'], $ct['MaSP']]);
            }
            $pdo->prepare("UPDATE DON_HANG SET TrangThai = 'Đã hủy' WHERE MaDH = ?")->execute([$id]);
            $pdo->commit();
            set_flash('success', 'Đã hủy đơn hàng và hoàn lại tồn kho.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            set_flash('danger', $e->getMessage());
        }
        redirect('order_detail.php?id=' . $id);
    }

    if ($action === 'return') {
        $maSP = (int) ($_POST['MaSP'] ?? 0);
        $soLuong = max(1, (int) ($_POST['SoLuong'] ?? 1));
        $hinhThuc = ($_POST['HinhThuc'] ?? 'Đổi hàng') === 'Hoàn tiền' ? 'Hoàn tiền' : 'Đổi hàng';
        $lyDo = trim($_POST['LyDo'] ?? '');

        $completedAt = $order['NgayHoanThanh'] ?: $order['NgayDat'];
        $days = (time() - strtotime($completedAt)) / 86400;

        if ($order['TrangThai'] !== 'Hoàn thành') {
            set_flash('danger', 'Chỉ đơn hàng "Hoàn thành" mới được yêu cầu đổi trả (BR09).');
        } elseif ($days > 7) {
            set_flash('danger', 'Đã quá hạn 7 ngày kể từ ngày hoàn thành đơn hàng (BR09).');
        } elseif (mb_strlen($lyDo) < 5) {
            set_flash('danger', 'Vui lòng mô tả lý do đổi trả (tối thiểu 5 ký tự).');
        } else {
            $boughtItem = null;
            foreach ($items as $it) {
                if ((int) $it['MaSP'] === $maSP) {
                    $boughtItem = $it;
                    break;
                }
            }
            if (!$boughtItem) {
                set_flash('danger', 'Sản phẩm không nằm trong đơn hàng này.');
            } else {
                $chkRet = $pdo->prepare(
                    "SELECT COALESCE(SUM(SoLuong), 0) FROM DOI_TRA WHERE MaDH = ? AND MaSP = ? AND TrangThai != 'Từ chối'"
                );
                $chkRet->execute([$id, $maSP]);
                $already = (int) $chkRet->fetchColumn();
                if ($already + $soLuong > (int) $boughtItem['SoLuong']) {
                    set_flash('danger', 'Số lượng đổi trả vượt quá số lượng đã mua.');
                } else {
                    $pdo->prepare(
                        "INSERT INTO DOI_TRA (MaDH, MaSP, SoLuong, LyDo, HinhThuc, TrangThai, SoTienHoan)
                         VALUES (?, ?, ?, ?, ?, 'Chờ duyệt', 0)"
                    )->execute([$id, $maSP, $soLuong, $lyDo, $hinhThuc]);
                    set_flash('success', 'Đã gửi yêu cầu đổi trả! Nhân viên sẽ xử lý sớm.');
                }
            }
        }
        redirect('order_detail.php?id=' . $id);
    }
}

$dtStmt = $pdo->prepare(
    'SELECT dt.*, s.TenSP
     FROM DOI_TRA dt
     JOIN SAN_PHAM s ON dt.MaSP = s.MaSP
     WHERE dt.MaDH = ?
     ORDER BY dt.NgayYeuCau DESC'
);
$dtStmt->execute([$id]);
$doiTras = $dtStmt->fetchAll();

$completedAt = $order['NgayHoanThanh'] ?: $order['NgayDat'];
$canReturn = $order['TrangThai'] === 'Hoàn thành' && ((time() - strtotime($completedAt)) / 86400) <= 7;

$pageTitle = 'Chi tiết đơn #' . $id;
require_once __DIR__ . '/includes/header.php';
?>
<div class="container py-4">
  <a href="<?= e(base_url('orders.php')) ?>" class="text-decoration-none text-muted small">
    <i class="bi bi-arrow-left me-1"></i>Quay lại đơn hàng của tôi
  </a>

  <div class="card border rounded-4 p-4 mt-2 shadow-sm">
    <div class="d-flex flex-wrap justify-content-between align-items-center border-bottom pb-3 mb-3 gap-2">
      <div>
        <h4 class="fw-bold mb-1">
          Đơn hàng #<?= (int) $order['MaDH'] ?>
          <span class="badge rounded-pill ms-2 <?= status_badge_class($order['TrangThai']) ?>"><?= e($order['TrangThai']) ?></span>
        </h4>
        <div class="small text-muted">
          Ngày đặt: <?= format_dt($order['NgayDat']) ?>
          <?php if ($order['NgayHoanThanh']): ?> · Hoàn thành: <?= format_dt($order['NgayHoanThanh']) ?><?php endif; ?>
        </div>
      </div>

      <div class="d-flex gap-2">
        <?php if ($order['TrangThai'] === 'Chờ xác nhận'): ?>
          <form method="post" onsubmit="return confirm('Xác nhận hủy đơn hàng #<?= (int) $order['MaDH'] ?>? Tồn kho sẽ được hoàn lại.');">
            <input type="hidden" name="action" value="cancel">
            <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">Hủy đơn hàng</button>
          </form>
        <?php endif; ?>
        <?php if ($canReturn): ?>
          <button type="button" class="btn btn-brand btn-sm px-3" data-bs-toggle="modal" data-bs-target="#returnModal">
            <i class="bi bi-arrow-repeat me-1"></i>Yêu cầu đổi trả
          </button>
        <?php endif; ?>
      </div>
    </div>

    <div class="row g-3 small mb-4">
      <div class="col-md-6">
        <div class="text-uppercase text-muted fw-bold">Thông tin nhận hàng</div>
        <div class="fw-semibold mt-1"><?= e($order['TenNguoiNhan']) ?> · <?= e($order['SDT']) ?></div>
        <div class="text-muted"><?= e($order['DiaChi']) ?></div>
      </div>
      <div class="col-md-6">
        <div class="text-uppercase text-muted fw-bold">Thanh toán</div>
        <div class="fw-semibold mt-1"><?= e($order['HinhThucTT']) ?></div>
        <div class="fs-5 fw-black text-danger mt-1">Tổng tiền: <?= format_vnd($order['TongTien']) ?></div>
      </div>
    </div>

    <h6 class="fw-bold text-uppercase small text-muted">Sản phẩm đã đặt</h6>
    <div class="table-responsive">
      <table class="table align-middle mb-0 small">
        <tbody>
          <?php foreach ($items as $ct): ?>
            <tr>
              <td style="width:60px;">
                <img src="<?= e(base_url($ct['HinhAnh'] ?: 'public/images/sp-1.jpg')) ?>" class="rounded border" style="width:48px;height:60px;object-fit:cover;">
              </td>
              <td>
                <a href="<?= e(base_url('product_detail.php?id=' . $ct['MaSP'])) ?>" class="fw-semibold text-dark text-decoration-none"><?= e($ct['TenSP']) ?></a>
                <div class="text-muted">Size <?= e($ct['Size']) ?> · <?= e($ct['Mau']) ?></div>
              </td>
              <td>SL: <?= (int) $ct['SoLuong'] ?> × <?= format_vnd($ct['DonGia']) ?></td>
              <td class="text-end fw-bold"><?= format_vnd($ct['DonGia'] * $ct['SoLuong']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php if (!empty($doiTras)): ?>
    <div class="card border rounded-4 p-4 mt-4">
      <h5 class="fw-bold mb-3">Lịch sử đổi trả của đơn này</h5>
      <div class="vstack gap-2 small">
        <?php foreach ($doiTras as $dt): ?>
          <div class="p-3 bg-light rounded-3 border">
            <div class="d-flex justify-content-between">
              <div>
                <strong>Yêu cầu #<?= (int) $dt['MaDT'] ?></strong>
                <span class="badge rounded-pill ms-1 <?= status_badge_class($dt['TrangThai']) ?>"><?= e($dt['TrangThai']) ?></span>
                <span class="badge bg-white text-dark border ms-1"><?= e($dt['HinhThuc']) ?></span>
              </div>
              <span class="text-muted"><?= format_dt($dt['NgayYeuCau']) ?></span>
            </div>
            <div class="mt-1"><?= e($dt['TenSP']) ?> (SL: <?= (int) $dt['SoLuong'] ?>) — Lý do: <?= e($dt['LyDo']) ?></div>
            <?php if ((int) $dt['SoTienHoan'] > 0): ?>
              <div class="text-success fw-bold mt-1">Số tiền hoàn: <?= format_vnd($dt['SoTienHoan']) ?></div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php if ($canReturn): ?>
<div class="modal fade" id="returnModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content rounded-4">
      <input type="hidden" name="action" value="return">
      <div class="modal-header">
        <h5 class="modal-title fw-bold">Yêu cầu đổi trả (BR09)</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body vstack gap-3">
        <div>
          <label class="form-label small fw-semibold">Sản phẩm</label>
          <select name="MaSP" class="form-select">
            <?php foreach ($items as $ct): ?>
              <option value="<?= (int) $ct['MaSP'] ?>"><?= e($ct['TenSP']) ?> (<?= e($ct['Size']) ?>/<?= e($ct['Mau']) ?>) — Đã mua: <?= (int) $ct['SoLuong'] ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="row g-2">
          <div class="col-6">
            <label class="form-label small fw-semibold">Số lượng</label>
            <input type="number" name="SoLuong" value="1" min="1" class="form-control">
          </div>
          <div class="col-6">
            <label class="form-label small fw-semibold">Hình thức</label>
            <select name="HinhThuc" class="form-select">
              <option value="Đổi hàng">Đổi hàng</option>
              <option value="Hoàn tiền">Hoàn tiền</option>
            </select>
          </div>
        </div>
        <div>
          <label class="form-label small fw-semibold">Lý do đổi trả</label>
          <textarea name="LyDo" rows="3" class="form-control" required placeholder="Mô tả lý do (≥ 5 ký tự)..."></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary rounded-pill" data-bs-dismiss="modal">Hủy</button>
        <button type="submit" class="btn btn-brand px-4">Gửi yêu cầu</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
