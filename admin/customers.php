<?php
require_once __DIR__ . '/../config/app.php';
$adminUser = require_admin();
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $maTK = (int) ($_POST['MaTK'] ?? 0);

    $cStmt = $pdo->prepare(
        "SELECT t.*, (SELECT COUNT(*) FROM DON_HANG d WHERE d.MaTK = t.MaTK) AS soDon
         FROM TAI_KHOAN t WHERE t.MaTK = ? AND t.VaiTro = 'KhachHang'"
    );
    $cStmt->execute([$maTK]);
    $cust = $cStmt->fetch();

    if (!$cust) {
        set_flash('danger', 'Không tìm thấy khách hàng.');
    } elseif ($action === 'toggle_status') {
        $nextStatus = $cust['TrangThai'] === 'Hoạt động' ? 'Khóa' : 'Hoạt động';
        // BR05: Chỉ được khóa khách hàng chưa có đơn hàng
        if ($nextStatus === 'Khóa' && (int) $cust['soDon'] > 0) {
            set_flash('danger', 'Không thể khóa khách hàng "' . $cust['HoTen'] . '" vì đã có ' . (int) $cust['soDon'] . ' đơn hàng (BR05).');
        } else {
            $pdo->prepare('UPDATE TAI_KHOAN SET TrangThai = ? WHERE MaTK = ?')->execute([$nextStatus, $maTK]);
            set_flash('success', $nextStatus === 'Khóa' ? 'Đã khóa tài khoản khách hàng.' : 'Đã mở khóa tài khoản.');
        }
    } elseif ($action === 'reset_password') {
        $newPwd = trim($_POST['matKhauMoi'] ?? 'Reset@123');
        if (strlen($newPwd) < 6) {
            set_flash('danger', 'Mật khẩu mới phải từ 6 ký tự trở lên.');
        } else {
            $pdo->prepare('UPDATE TAI_KHOAN SET MatKhau = ? WHERE MaTK = ?')
                ->execute([password_hash($newPwd, PASSWORD_BCRYPT), $maTK]);
            send_simulated_mail(
                $cust['Email'],
                '[LUMIÈRE] Mật khẩu của bạn đã được đặt lại',
                "Xin chào {$cust['HoTen']},\n\nMật khẩu mới tạm thời cho tài khoản {$cust['TenDN']} là: $newPwd"
            );
            set_flash('success', "Đã đặt lại mật khẩu cho {$cust['HoTen']} thành \"$newPwd\" và gửi email.");
        }
    } elseif ($action === 'send_mail') {
        $subject = trim($_POST['subject'] ?? '');
        $content = trim($_POST['content'] ?? '');
        if ($subject === '' || $content === '') {
            set_flash('danger', 'Vui lòng nhập tiêu đề và nội dung email.');
        } else {
            send_simulated_mail($cust['Email'], $subject, "Xin chào {$cust['HoTen']},\n\n$content");
            set_flash('success', 'Đã gửi thư tới ' . $cust['Email'] . ' (lưu trong storage/mail_log.txt).');
        }
    }
    redirect('admin/customers.php');
}

$q = trim($_GET['q'] ?? '');
$where = ["t.VaiTro = 'KhachHang'"];
$params = [];
if ($q !== '') {
    $where[] = '(t.TenDN LIKE ? OR t.HoTen LIKE ? OR t.Email LIKE ? OR t.SDT LIKE ?)';
    $params = ["%$q%", "%$q%", "%$q%", "%$q%"];
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

$stmt = $pdo->prepare(
    "SELECT t.*, (SELECT COUNT(*) FROM DON_HANG d WHERE d.MaTK = t.MaTK) AS soDon
     FROM TAI_KHOAN t
     $whereSql
     ORDER BY t.MaTK DESC"
);
$stmt->execute($params);
$customers = $stmt->fetchAll();

$pageTitle = 'Quản lý Khách hàng';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<form method="get" class="d-flex gap-2 mb-3" style="max-width:420px;">
  <input type="text" name="q" value="<?= e($q) ?>" class="form-control form-control-sm" placeholder="Tìm tên, email, SĐT...">
  <button type="submit" class="btn btn-outline-dark btn-sm">Tìm</button>
</form>

<div class="card border rounded-4 overflow-hidden shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 small">
      <thead class="table-light">
        <tr>
          <th>Khách hàng</th>
          <th>Liên hệ</th>
          <th>Số đơn</th>
          <th>Trạng thái</th>
          <th class="text-end">Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($customers as $c): ?>
          <tr>
            <td><strong><?= e($c['HoTen']) ?></strong><div class="text-muted">@<?= e($c['TenDN']) ?></div></td>
            <td><div><?= e($c['Email']) ?></div><div class="text-muted"><?= e($c['SDT'] ?: '—') ?></div></td>
            <td><span class="badge bg-light text-dark border"><?= (int) $c['soDon'] ?> đơn</span></td>
            <td><span class="badge rounded-pill <?= status_badge_class($c['TrangThai']) ?>"><?= e($c['TrangThai']) ?></span></td>
            <td class="text-end">
              <form method="post" class="d-inline" onsubmit="return confirm('Thay đổi trạng thái tài khoản này?');">
                <input type="hidden" name="action" value="toggle_status">
                <input type="hidden" name="MaTK" value="<?= (int) $c['MaTK'] ?>">
                <?php if ($c['TrangThai'] === 'Hoạt động'): ?>
                  <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill">Khóa</button>
                <?php else: ?>
                  <button type="submit" class="btn btn-outline-success btn-sm rounded-pill">Mở khóa</button>
                <?php endif; ?>
              </form>
              <button type="button" class="btn btn-outline-dark btn-sm rounded-pill"
                onclick="openResetModal(<?= (int) $c['MaTK'] ?>, <?= htmlspecialchars(json_encode($c['HoTen']), ENT_QUOTES) ?>)">Reset MK</button>
              <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill"
                onclick="openMailModal(<?= (int) $c['MaTK'] ?>, <?= htmlspecialchars(json_encode($c['Email']), ENT_QUOTES) ?>)">Gửi thư</button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="resetModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content rounded-4">
      <input type="hidden" name="action" value="reset_password">
      <input type="hidden" name="MaTK" id="resetUserId">
      <div class="modal-header"><h6 class="modal-title fw-bold" id="resetTitle">Reset mật khẩu</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <label class="form-label small fw-semibold">Mật khẩu mới tạm thời</label>
        <input type="text" name="matKhauMoi" value="Reset@123" class="form-control" required minlength="6">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Hủy</button>
        <button type="submit" class="btn btn-brand btn-sm px-4">Đặt lại &amp; Gửi mail</button>
      </div>
    </form>
  </div>
</div>

<div class="modal fade" id="mailModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content rounded-4">
      <input type="hidden" name="action" value="send_mail">
      <input type="hidden" name="MaTK" id="mailUserId">
      <div class="modal-header"><h6 class="modal-title fw-bold" id="mailTitle">Gửi thư</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body vstack gap-3">
        <div><label class="form-label small fw-semibold">Tiêu đề</label><input type="text" name="subject" class="form-control" required></div>
        <div><label class="form-label small fw-semibold">Nội dung</label><textarea name="content" rows="4" class="form-control" required></textarea></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Hủy</button>
        <button type="submit" class="btn btn-brand btn-sm px-4">Gửi email</button>
      </div>
    </form>
  </div>
</div>

<script>
function openResetModal(id, name) {
  document.getElementById('resetUserId').value = id;
  document.getElementById('resetTitle').textContent = 'Reset mật khẩu: ' + name;
  new bootstrap.Modal(document.getElementById('resetModal')).show();
}
function openMailModal(id, email) {
  document.getElementById('mailUserId').value = id;
  document.getElementById('mailTitle').textContent = 'Gửi thư tới ' + email;
  new bootstrap.Modal(document.getElementById('mailModal')).show();
}
</script>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
