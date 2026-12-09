<?php
require_once __DIR__ . '/../config/app.php';
$adminUser = require_admin();
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $maBL = (int) ($_POST['MaBL'] ?? 0);
    $st = $_POST['TrangThai'] === 'Khóa' ? 'Khóa' : 'Hiển thị';
    $pdo->prepare('UPDATE BINH_LUAN SET TrangThai = ? WHERE MaBL = ?')->execute([$st, $maBL]);
    set_flash('success', $st === 'Khóa' ? 'Đã khóa bình luận (ẩn khỏi trang khách - BR08).' : 'Đã mở khóa bình luận.');
    redirect('admin/comments.php');
}

$q = trim($_GET['q'] ?? '');
$stFilter = trim($_GET['trangThai'] ?? '');
$where = [];
$params = [];
if ($stFilter !== '') { $where[] = 'b.TrangThai = ?'; $params[] = $stFilter; }
if ($q !== '') {
    $where[] = '(b.TieuDe LIKE ? OR b.NoiDung LIKE ? OR s.TenSP LIKE ? OR t.HoTen LIKE ?)';
    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare(
    "SELECT b.*, t.HoTen, t.TenDN, s.TenSP, s.Size, s.Mau
     FROM BINH_LUAN b
     JOIN TAI_KHOAN t ON b.MaTK = t.MaTK
     JOIN SAN_PHAM s ON b.MaSP = s.MaSP
     $whereSql
     ORDER BY b.NgayBL DESC"
);
$stmt->execute($params);
$comments = $stmt->fetchAll();

$pageTitle = 'Quản lý Bình luận';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<form method="get" class="d-flex flex-wrap gap-2 mb-3">
  <input type="text" name="q" value="<?= e($q) ?>" class="form-control form-control-sm" style="width:240px;" placeholder="Tìm tiêu đề, nội dung, SP, khách...">
  <select name="trangThai" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
    <option value="">Tất cả trạng thái</option>
    <option value="Hiển thị" <?= $stFilter === 'Hiển thị' ? 'selected' : '' ?>>Hiển thị</option>
    <option value="Khóa" <?= $stFilter === 'Khóa' ? 'selected' : '' ?>>Khóa</option>
  </select>
  <button type="submit" class="btn btn-outline-dark btn-sm">Tìm</button>
</form>

<div class="card border rounded-4 overflow-hidden shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 small">
      <thead class="table-light">
        <tr>
          <th>Khách hàng</th>
          <th>Sản phẩm</th>
          <th>Nội dung</th>
          <th>Ngày</th>
          <th>Trạng thái</th>
          <th class="text-end">Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($comments as $c): ?>
          <tr>
            <td><strong><?= e($c['HoTen']) ?></strong><div class="text-muted">@<?= e($c['TenDN']) ?></div></td>
            <td><?= e($c['TenSP']) ?><div class="text-muted"><?= e($c['Size']) ?> · <?= e($c['Mau']) ?></div></td>
            <td><strong><?= e($c['TieuDe']) ?></strong><div class="text-muted"><?= e($c['NoiDung']) ?></div></td>
            <td class="text-muted"><?= format_dt($c['NgayBL']) ?></td>
            <td><span class="badge rounded-pill <?= status_badge_class($c['TrangThai']) ?>"><?= e($c['TrangThai']) ?></span></td>
            <td class="text-end">
              <form method="post">
                <input type="hidden" name="MaBL" value="<?= (int) $c['MaBL'] ?>">
                <?php if ($c['TrangThai'] === 'Hiển thị'): ?>
                  <input type="hidden" name="TrangThai" value="Khóa">
                  <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill">Khóa</button>
                <?php else: ?>
                  <input type="hidden" name="TrangThai" value="Hiển thị">
                  <button type="submit" class="btn btn-outline-success btn-sm rounded-pill">Mở khóa</button>
                <?php endif; ?>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
