<?php
require_once __DIR__ . '/../config/app.php';
$adminUser = require_admin();
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $maDH = (int) ($_POST['MaDH'] ?? 0);
    $nextStatus = $_POST['TrangThai'] ?? '';
    $allowedNext = [
        'Chờ xác nhận' => ['Đang giao', 'Đã hủy'],
        'Đang giao' => ['Hoàn thành'],
        'Hoàn thành' => [],
        'Đã hủy' => [],
    ];

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT * FROM DON_HANG WHERE MaDH = ? FOR UPDATE');
        $stmt->execute([$maDH]);
        $order = $stmt->fetch();
        if (!$order) {
            throw new RuntimeException('Không tìm thấy đơn hàng.');
        }
        $cur = $order['TrangThai'];
        if (!isset($allowedNext[$cur]) || !in_array($nextStatus, $allowedNext[$cur], true)) {
            throw new RuntimeException("Không thể chuyển trạng thái từ \"$cur\" sang \"$nextStatus\" (BR06).");
        }

        if ($nextStatus === 'Đã hủy') {
            $cts = $pdo->prepare('SELECT MaSP, SoLuong FROM CT_DON_HANG WHERE MaDH = ?');
            $cts->execute([$maDH]);
            foreach ($cts->fetchAll() as $ct) {
                $pdo->prepare('UPDATE SAN_PHAM SET SoLuong = SoLuong + ? WHERE MaSP = ?')
                    ->execute([$ct['SoLuong'], $ct['MaSP']]);
            }
        }

        if ($nextStatus === 'Hoàn thành') {
            $pdo->prepare("UPDATE DON_HANG SET TrangThai = ?, NgayHoanThanh = NOW() WHERE MaDH = ?")
                ->execute([$nextStatus, $maDH]);
        } else {
            $pdo->prepare('UPDATE DON_HANG SET TrangThai = ? WHERE MaDH = ?')
                ->execute([$nextStatus, $maDH]);
        }

        $pdo->commit();
        set_flash('success', "Đã cập nhật đơn hàng #$maDH sang \"$nextStatus\".");
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('danger', $e->getMessage());
    }
    redirect('admin/orders.php');
}

$q = trim($_GET['q'] ?? '');
$stFilter = trim($_GET['trangThai'] ?? '');
$where = [];
$params = [];
if ($stFilter !== '') {
    $where[] = 'd.TrangThai = ?';
    $params[] = $stFilter;
}
if ($q !== '') {
    $where[] = '(d.TenNguoiNhan LIKE ? OR d.SDT LIKE ? OR d.MaDH = ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
    $params[] = (int) $q;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare(
    "SELECT d.*, t.TenDN, t.HoTen AS TenTK
     FROM DON_HANG d
     JOIN TAI_KHOAN t ON d.MaTK = t.MaTK
     $whereSql
     ORDER BY d.NgayDat DESC"
);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Chi tiết theo từng đơn để hiển thị trong modal
$detailsMap = [];
if (!empty($orders)) {
    $ids = array_column($orders, 'MaDH');
    $in = implode(',', array_map('intval', $ids));
    $ctRows = $pdo->query(
        "SELECT ct.*, s.TenSP, s.Size, s.Mau
         FROM CT_DON_HANG ct
         JOIN SAN_PHAM s ON ct.MaSP = s.MaSP
         WHERE ct.MaDH IN ($in)"
    )->fetchAll();
    foreach ($ctRows as $r) {
        $detailsMap[$r['MaDH']][] = $r;
    }
}

$pageTitle = 'Quản lý Đơn hàng';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<form method="get" class="d-flex flex-wrap gap-2 mb-3">
  <input type="text" name="q" value="<?= e($q) ?>" class="form-control form-control-sm" style="width:240px;" placeholder="Tìm mã đơn, người nhận, SĐT...">
  <select name="trangThai" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
    <option value="">Tất cả trạng thái</option>
    <?php foreach (['Chờ xác nhận', 'Đang giao', 'Hoàn thành', 'Đã hủy'] as $st): ?>
      <option value="<?= e($st) ?>" <?= $stFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
    <?php endforeach; ?>
  </select>
  <button type="submit" class="btn btn-outline-dark btn-sm">Tìm</button>
</form>

<div class="card border rounded-4 overflow-hidden shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 small">
      <thead class="table-light">
        <tr>
          <th>Mã ĐH</th>
          <th>Người nhận</th>
          <th>Ngày đặt</th>
          <th>Thanh toán</th>
          <th>Tổng tiền</th>
          <th>Trạng thái</th>
          <th class="text-end">Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td class="fw-bold">#<?= (int) $o['MaDH'] ?></td>
            <td>
              <div class="fw-semibold"><?= e($o['TenNguoiNhan']) ?></div>
              <div class="text-muted"><?= e($o['SDT']) ?></div>
            </td>
            <td class="text-muted"><?= format_dt($o['NgayDat']) ?></td>
            <td><?= e($o['HinhThucTT']) ?></td>
            <td class="fw-bold text-danger"><?= format_vnd($o['TongTien']) ?></td>
            <td><span class="badge rounded-pill <?= status_badge_class($o['TrangThai']) ?>"><?= e($o['TrangThai']) ?></span></td>
            <td class="text-end">
              <?php if ($o['TrangThai'] === 'Chờ xác nhận'): ?>
                <form method="post" class="d-inline" onsubmit="return confirm('Chuyển đơn #<?= (int) $o['MaDH'] ?> sang Đang giao?');">
                  <input type="hidden" name="MaDH" value="<?= (int) $o['MaDH'] ?>">
                  <input type="hidden" name="TrangThai" value="Đang giao">
                  <button type="submit" class="btn btn-dark btn-sm rounded-pill">→ Đang giao</button>
                </form>
                <form method="post" class="d-inline" onsubmit="return confirm('Hủy đơn #<?= (int) $o['MaDH'] ?> và hoàn tồn kho?');">
                  <input type="hidden" name="MaDH" value="<?= (int) $o['MaDH'] ?>">
                  <input type="hidden" name="TrangThai" value="Đã hủy">
                  <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill">Hủy đơn</button>
                </form>
              <?php elseif ($o['TrangThai'] === 'Đang giao'): ?>
                <form method="post" class="d-inline" onsubmit="return confirm('Xác nhận đơn #<?= (int) $o['MaDH'] ?> Hoàn thành?');">
                  <input type="hidden" name="MaDH" value="<?= (int) $o['MaDH'] ?>">
                  <input type="hidden" name="TrangThai" value="Hoàn thành">
                  <button type="submit" class="btn btn-success btn-sm rounded-pill">→ Hoàn thành</button>
                </form>
              <?php endif; ?>
              <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill"
                onclick='showOrderDetail(<?= json_encode($o, JSON_HEX_APOS | JSON_HEX_QUOT) ?>, <?= json_encode($detailsMap[$o["MaDH"]] ?? [], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                Chi tiết
              </button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="orderDetailModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content rounded-4">
      <div class="modal-header">
        <h6 class="modal-title fw-bold" id="odTitle">Chi tiết đơn hàng</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body small" id="odBody"></div>
    </div>
  </div>
</div>

<script>
function showOrderDetail(o, items) {
  document.getElementById('odTitle').textContent = 'Chi tiết đơn hàng #' + o.MaDH + ' (' + o.TrangThai + ')';
  let html = '<p><strong>Người nhận:</strong> ' + o.TenNguoiNhan + ' — ' + o.SDT + '<br><strong>Địa chỉ:</strong> ' + o.DiaChi + '</p>';
  html += '<table class="table table-sm"><thead><tr><th>Sản phẩm</th><th>SL</th><th class="text-end">Thành tiền</th></tr></thead><tbody>';
  items.forEach(it => {
    html += '<tr><td>' + it.TenSP + ' (' + it.Size + '/' + it.Mau + ')</td><td>' + it.SoLuong + '</td><td class="text-end">' + (it.SoLuong * it.DonGia).toLocaleString('vi-VN') + ' đ</td></tr>';
  });
  html += '</tbody></table><div class="text-end fw-bold text-danger">Tổng tiền: ' + Number(o.TongTien).toLocaleString('vi-VN') + ' đ</div>';
  document.getElementById('odBody').innerHTML = html;
  new bootstrap.Modal(document.getElementById('orderDetailModal')).show();
}
</script>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
