<?php
require_once __DIR__ . '/config/app.php';
$user = require_login(); // BR01
$pdo = getDB();
$maGH = ensure_user_cart((int) $user['MaTK']); // BR07

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $maSP = (int) ($_POST['MaSP'] ?? 0);

    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM CT_GIO_HANG WHERE MaGH = ? AND MaSP = ?')->execute([$maGH, $maSP]);
        set_flash('success', 'Đã xóa sản phẩm khỏi giỏ hàng.');
        redirect('cart.php');
    }

    if ($action === 'update') {
        $qty = max(1, (int) ($_POST['SoLuong'] ?? 1));
        $newMaSP = (int) ($_POST['newMaSP'] ?? $maSP);

        $spStmt = $pdo->prepare('SELECT * FROM SAN_PHAM WHERE MaSP = ?');
        $spStmt->execute([$newMaSP]);
        $targetSp = $spStmt->fetch();

        if (!$targetSp) {
            set_flash('danger', 'Biến thể sản phẩm không tồn tại.');
        } elseif ($newMaSP === $maSP) {
            if ($qty > (int) $targetSp['SoLuong']) {
                set_flash('danger', 'Số lượng vượt tồn kho (' . (int) $targetSp['SoLuong'] . ') (BR03).');
            } else {
                $pdo->prepare('UPDATE CT_GIO_HANG SET SoLuong = ? WHERE MaGH = ? AND MaSP = ?')->execute([$qty, $maGH, $maSP]);
                set_flash('success', 'Đã cập nhật số lượng.');
            }
        } else {
            // Đổi biến thể Size/Màu
            try {
                $pdo->beginTransaction();
                $chk = $pdo->prepare('SELECT SoLuong FROM CT_GIO_HANG WHERE MaGH = ? AND MaSP = ?');
                $chk->execute([$maGH, $newMaSP]);
                $existingTarget = $chk->fetch();
                $merged = ($existingTarget ? (int) $existingTarget['SoLuong'] : 0) + $qty;

                if ($merged > (int) $targetSp['SoLuong']) {
                    throw new RuntimeException('Số lượng vượt tồn kho biến thể mới (' . (int) $targetSp['SoLuong'] . ') (BR03).');
                }

                $pdo->prepare('DELETE FROM CT_GIO_HANG WHERE MaGH = ? AND MaSP = ?')->execute([$maGH, $maSP]);
                if ($existingTarget) {
                    $pdo->prepare('UPDATE CT_GIO_HANG SET SoLuong = ? WHERE MaGH = ? AND MaSP = ?')->execute([$merged, $maGH, $newMaSP]);
                } else {
                    $pdo->prepare('INSERT INTO CT_GIO_HANG (MaGH, MaSP, SoLuong, Size, Mau) VALUES (?, ?, ?, ?, ?)')
                        ->execute([$maGH, $newMaSP, $merged, $targetSp['Size'], $targetSp['Mau']]);
                }
                $pdo->commit();
                set_flash('success', 'Đã cập nhật biến thể sản phẩm trong giỏ.');
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                set_flash('danger', $e->getMessage());
            }
        }
        redirect('cart.php');
    }
}

$itemsStmt = $pdo->prepare(
    'SELECT ct.*, s.TenSP, s.Gia, s.HinhAnh, s.SoLuong AS TonKho
     FROM CT_GIO_HANG ct
     JOIN SAN_PHAM s ON ct.MaSP = s.MaSP
     WHERE ct.MaGH = ?'
);
$itemsStmt->execute([$maGH]);
$items = $itemsStmt->fetchAll();

// Lấy danh sách biến thể cùng tên để đổi Size/Màu trong giỏ
$variantsByName = [];
if (!empty($items)) {
    $names = array_values(array_unique(array_column($items, 'TenSP')));
    $in = implode(',', array_fill(0, count($names), '?'));
    $vStmt = $pdo->prepare("SELECT MaSP, TenSP, Size, Mau, SoLuong FROM SAN_PHAM WHERE TenSP IN ($in)");
    $vStmt->execute($names);
    foreach ($vStmt->fetchAll() as $v) {
        $variantsByName[$v['TenSP']][] = $v;
    }
}

$tongTien = 0;
foreach ($items as $it) {
    $tongTien += (int) $it['Gia'] * (int) $it['SoLuong'];
}

$pageTitle = 'Giỏ hàng';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <h3 class="fw-black mb-0">Giỏ hàng của bạn</h3>
    <div class="d-flex align-items-center gap-3">
      <div class="step-pill active"><span class="step-num">1</span> Giỏ hàng</div>
      <span class="text-muted">→</span>
      <div class="step-pill"><span class="step-num">2</span> Thanh toán</div>
      <span class="text-muted">→</span>
      <div class="step-pill"><span class="step-num">3</span> Hoàn tất</div>
    </div>
  </div>

  <?php if (empty($items)): ?>
    <div class="border border-dashed rounded-4 bg-light p-5 text-center">
      <h5 class="fw-bold">Giỏ hàng đang trống</h5>
      <p class="text-muted small">Giỏ hàng phải có ít nhất 1 sản phẩm mới được thanh toán (BR02).</p>
      <a href="<?= e(base_url('products.php')) ?>" class="btn btn-brand px-4">Tiếp tục mua sắm</a>
    </div>
  <?php else: ?>
    <div class="row g-4">
      <div class="col-lg-8 vstack gap-3">
        <?php foreach ($items as $it):
          $vars = $variantsByName[$it['TenSP']] ?? [];
        ?>
          <div class="card border rounded-4 p-3">
            <div class="d-flex flex-column flex-sm-row gap-3 align-items-sm-center">
              <img src="<?= e(base_url($it['HinhAnh'] ?: 'public/images/sp-1.jpg')) ?>" alt="" class="rounded-3 border" style="width:80px;height:105px;object-fit:cover;">
              <div class="flex-grow-1">
                <a href="<?= e(base_url('product_detail.php?id=' . $it['MaSP'])) ?>" class="fw-bold text-dark text-decoration-none"><?= e($it['TenSP']) ?></a>
                <div class="text-danger fw-bold small my-1"><?= format_vnd($it['Gia']) ?></div>

                <form method="post" class="d-flex flex-wrap gap-2 align-items-center mt-2">
                  <input type="hidden" name="action" value="update">
                  <input type="hidden" name="MaSP" value="<?= (int) $it['MaSP'] ?>">
                  <?php if (count($vars) > 1): ?>
                    <select name="newMaSP" class="form-select form-select-sm" style="width:auto;">
                      <?php foreach ($vars as $v): ?>
                        <option value="<?= (int) $v['MaSP'] ?>" <?= (int) $v['MaSP'] === (int) $it['MaSP'] ? 'selected' : '' ?>>
                          Size <?= e($v['Size']) ?> · <?= e($v['Mau']) ?> (Kho: <?= (int) $v['SoLuong'] ?>)
                        </option>
                      <?php endforeach; ?>
                    </select>
                  <?php else: ?>
                    <span class="badge bg-light text-dark border">Size <?= e($it['Size']) ?> · <?= e($it['Mau']) ?></span>
                  <?php endif; ?>

                  <input type="number" name="SoLuong" value="<?= (int) $it['SoLuong'] ?>" min="1" max="<?= max(1, (int) $it['TonKho']) ?>" class="form-control form-control-sm text-center" style="width:75px;">
                  <button type="submit" class="btn btn-outline-dark btn-sm rounded-pill">Cập nhật</button>
                </form>
              </div>

              <div class="text-sm-end">
                <div class="fw-bold mb-2"><?= format_vnd($it['Gia'] * $it['SoLuong']) ?></div>
                <form method="post" onsubmit="return confirm('Xóa sản phẩm này khỏi giỏ?');">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="MaSP" value="<?= (int) $it['MaSP'] ?>">
                  <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill"><i class="bi bi-trash"></i></button>
                </form>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="col-lg-4">
        <div class="card border rounded-4 p-4 shadow-sm">
          <h5 class="fw-bold mb-3">Tóm tắt đơn hàng</h5>
          <div class="d-flex justify-content-between small text-muted mb-2">
            <span>Tạm tính</span>
            <span><?= format_vnd($tongTien) ?></span>
          </div>
          <div class="d-flex justify-content-between small text-muted border-bottom pb-3 mb-3">
            <span>Phí vận chuyển</span>
            <span class="text-success fw-semibold">Miễn phí</span>
          </div>
          <div class="d-flex justify-content-between align-items-center mb-4">
            <span class="fw-semibold">Tổng cộng</span>
            <span class="fs-4 fw-black text-danger"><?= format_vnd($tongTien) ?></span>
          </div>
          <a href="<?= e(base_url('checkout.php')) ?>" class="btn btn-brand w-100 py-2 fw-semibold">
            Tiến hành đặt hàng <i class="bi bi-arrow-right ms-1"></i>
          </a>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
