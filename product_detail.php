<?php
require_once __DIR__ . '/config/app.php';
$pdo = getDB();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT s.*, l.TenLoai, p.TenPC
     FROM SAN_PHAM s
     JOIN LOAI_SP l ON s.MaLoai = l.MaLoai
     JOIN PHONG_CACH p ON s.MaPC = p.MaPC
     WHERE s.MaSP = ?'
);
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    set_flash('danger', 'Không tìm thấy sản phẩm.');
    redirect('products.php');
}

// Xử lý POST: Thêm vào giỏ hàng (FR06) hoặc Gửi bình luận (FR08)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $user = require_login(); // BR01

    if ($action === 'add_cart') {
        $qty = max(1, (int) ($_POST['SoLuong'] ?? 1));
        if ((int) $product['SoLuong'] <= 0) {
            set_flash('danger', 'Sản phẩm tạm thời hết hàng (BR03).');
        } else {
            $maGH = ensure_user_cart((int) $user['MaTK']);
            $chk = $pdo->prepare('SELECT SoLuong FROM CT_GIO_HANG WHERE MaGH = ? AND MaSP = ?');
            $chk->execute([$maGH, $id]);
            $existing = $chk->fetch();
            $newQty = ($existing ? (int) $existing['SoLuong'] : 0) + $qty;

            if ($newQty > (int) $product['SoLuong']) {
                set_flash('danger', 'Số lượng vượt quá tồn kho hiện tại (' . (int) $product['SoLuong'] . ') (BR03).');
            } else {
                if ($existing) {
                    $pdo->prepare('UPDATE CT_GIO_HANG SET SoLuong = ?, Size = ?, Mau = ? WHERE MaGH = ? AND MaSP = ?')
                        ->execute([$newQty, $product['Size'], $product['Mau'], $maGH, $id]);
                } else {
                    $pdo->prepare('INSERT INTO CT_GIO_HANG (MaGH, MaSP, SoLuong, Size, Mau) VALUES (?, ?, ?, ?, ?)')
                        ->execute([$maGH, $id, $qty, $product['Size'], $product['Mau']]);
                }
                set_flash('success', 'Đã thêm sản phẩm vào giỏ hàng!');
            }
        }
        redirect('product_detail.php?id=' . $id);
    }

    if ($action === 'comment') {
        $tieuDe = trim($_POST['TieuDe'] ?? '');
        $noiDung = trim($_POST['NoiDung'] ?? '');
        if (mb_strlen($tieuDe) < 2 || mb_strlen($noiDung) < 5) {
            set_flash('danger', 'Tiêu đề (≥ 2 ký tự) và nội dung bình luận (≥ 5 ký tự) không hợp lệ.');
        } else {
            $pdo->prepare(
                "INSERT INTO BINH_LUAN (MaTK, MaSP, TieuDe, NoiDung, TrangThai)
                 VALUES (?, ?, ?, ?, 'Hiển thị')"
            )->execute([$user['MaTK'], $id, $tieuDe, $noiDung]);
            set_flash('success', 'Gửi bình luận thành công!');
        }
        redirect('product_detail.php?id=' . $id);
    }
}

// Các biến thể cùng tên (Size / Màu)
$varStmt = $pdo->prepare('SELECT MaSP, Size, Mau, SoLuong FROM SAN_PHAM WHERE TenSP = ? ORDER BY MaSP ASC');
$varStmt->execute([$product['TenSP']]);
$variants = $varStmt->fetchAll();

// BR08: Chỉ hiện bình luận TrangThai = 'Hiển thị'
$cmtStmt = $pdo->prepare(
    "SELECT b.*, t.HoTen, t.TenDN
     FROM BINH_LUAN b
     JOIN TAI_KHOAN t ON b.MaTK = t.MaTK
     WHERE b.MaSP = ? AND b.TrangThai = 'Hiển thị'
     ORDER BY b.NgayBL DESC"
);
$cmtStmt->execute([$id]);
$comments = $cmtStmt->fetchAll();

$pageTitle = $product['TenSP'];
require_once __DIR__ . '/includes/header.php';
?>
<div class="container py-4">
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small mb-0">
      <li class="breadcrumb-item"><a href="<?= e(base_url('index.php')) ?>" class="text-muted text-decoration-none">Trang chủ</a></li>
      <li class="breadcrumb-item"><a href="<?= e(base_url('products.php?maLoai=' . $product['MaLoai'])) ?>" class="text-muted text-decoration-none"><?= e($product['TenLoai']) ?></a></li>
      <li class="breadcrumb-item active text-dark fw-semibold"><?= e($product['TenSP']) ?></li>
    </ol>
  </nav>

  <div class="row g-4 g-lg-5 align-items-start">
    <div class="col-md-6">
      <div class="border rounded-4 overflow-hidden bg-light shadow-sm">
        <img src="<?= e(base_url($product['HinhAnh'] ?: 'public/images/sp-1.jpg')) ?>" alt="<?= e($product['TenSP']) ?>" class="w-100" style="aspect-ratio:3/4;object-fit:cover;">
      </div>
    </div>

    <div class="col-md-6">
      <div class="d-flex gap-2 mb-2">
        <a href="<?= e(base_url('products.php?maLoai=' . $product['MaLoai'])) ?>" class="badge bg-light text-dark border text-decoration-none rounded-pill px-3 py-2"><?= e($product['TenLoai']) ?></a>
        <a href="<?= e(base_url('products.php?maPC=' . $product['MaPC'])) ?>" class="badge bg-danger-subtle text-danger text-decoration-none rounded-pill px-3 py-2"><?= e($product['TenPC']) ?></a>
      </div>

      <h2 class="fw-black mb-2"><?= e($product['TenSP']) ?></h2>

      <div class="d-flex justify-content-between align-items-center bg-light rounded-4 p-3 my-3">
        <span class="fs-2 fw-black text-danger"><?= format_vnd($product['Gia']) ?></span>
        <?php if ((int) $product['SoLuong'] <= 0): ?>
          <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-2">Hết hàng</span>
        <?php else: ?>
          <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2"><i class="bi bi-check2-circle me-1"></i>Còn <?= (int) $product['SoLuong'] ?> sản phẩm</span>
        <?php endif; ?>
      </div>

      <div class="small mb-2 d-flex align-items-center gap-2">
        <strong>Phiên bản đang chọn:</strong>
        <span class="color-dot" style="background:<?= e(color_hex($product['Mau'])) ?>;"></span>
        <span>Size <?= e($product['Size']) ?> · Màu <?= e($product['Mau']) ?></span>
      </div>

      <?php if (count($variants) > 1): ?>
        <div class="d-flex flex-wrap gap-2 mb-4">
          <?php foreach ($variants as $v): ?>
            <a href="<?= e(base_url('product_detail.php?id=' . $v['MaSP'])) ?>"
               class="btn btn-sm d-inline-flex align-items-center gap-2 <?= (int) $v['MaSP'] === $id ? 'btn-dark' : 'btn-outline-dark' ?> rounded-pill px-3">
              <span class="color-dot" style="background:<?= e(color_hex($v['Mau'])) ?>;"></span>
              <span>Size <?= e($v['Size']) ?> · <?= e($v['Mau']) ?> (<?= (int) $v['SoLuong'] > 0 ? 'Còn ' . (int) $v['SoLuong'] : 'Hết' ?>)</span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form method="post" class="d-flex align-items-center gap-3 my-4">
        <input type="hidden" name="action" value="add_cart">
        <div class="input-group rounded-pill overflow-hidden border" style="width:115px;">
          <span class="input-group-text bg-white border-0 small text-muted">SL</span>
          <input type="number" name="SoLuong" value="1" min="1" max="<?= max(1, (int) $product['SoLuong']) ?>"
                 class="form-control border-0 text-center fw-bold" <?= (int) $product['SoLuong'] <= 0 ? 'disabled' : '' ?>>
        </div>
        <button type="submit" class="btn btn-brand flex-grow-1 py-2 fw-semibold" <?= (int) $product['SoLuong'] <= 0 ? 'disabled' : '' ?>>
          <i class="bi bi-bag-plus me-2"></i><?= (int) $product['SoLuong'] <= 0 ? 'Tạm hết hàng' : 'Thêm vào giỏ hàng' ?>
        </button>
      </form>

      <div class="row g-2 small text-muted bg-light rounded-4 p-3 mb-4">
        <div class="col-sm-4"><i class="bi bi-truck text-danger me-1"></i>Freeship toàn quốc</div>
        <div class="col-sm-4"><i class="bi bi-arrow-repeat text-danger me-1"></i>Đổi size trong 7 ngày</div>
        <div class="col-sm-4"><i class="bi bi-patch-check text-danger me-1"></i>Ảnh chụp thực tế</div>
      </div>

      <div class="border-top pt-3">
        <h6 class="fw-bold text-uppercase small text-muted">Mô tả sản phẩm</h6>
        <p class="text-secondary small mb-0 lh-lg"><?= nl2br(e($product['MoTa'] ?: 'Chưa có mô tả.')) ?></p>
      </div>
    </div>
  </div>

  <!-- Bình luận (FR05, FR08, BR08) -->
  <section class="mt-5 pt-4 border-top">
    <h4 class="fw-bold mb-3"><i class="bi bi-chat-dots text-danger me-2"></i>Bình luận khách hàng (<?= count($comments) ?>)</h4>

    <?php if (is_logged_in()): ?>
      <form method="post" class="card bg-light border-0 rounded-4 p-4 mb-4">
        <input type="hidden" name="action" value="comment">
        <h6 class="fw-bold mb-3">Viết bình luận của bạn</h6>
        <div class="mb-2">
          <input type="text" name="TieuDe" class="form-control" required placeholder="Tiêu đề bình luận...">
        </div>
        <div class="mb-3">
          <textarea name="NoiDung" rows="3" class="form-control" required placeholder="Chia sẻ cảm nhận về sản phẩm..."></textarea>
        </div>
        <div>
          <button type="submit" class="btn btn-brand btn-sm px-4">Gửi bình luận</button>
        </div>
      </form>
    <?php else: ?>
      <div class="alert alert-light border rounded-3 small">
        <a href="<?= e(base_url('login.php')) ?>" class="text-danger fw-semibold">Đăng nhập</a> để gửi bình luận cho sản phẩm này (BR01).
      </div>
    <?php endif; ?>

    <?php if (empty($comments)): ?>
      <div class="border border-dashed rounded-4 p-4 text-center text-muted small">
        Chưa có bình luận nào được hiển thị cho sản phẩm này.
      </div>
    <?php else: ?>
      <div class="vstack gap-3">
        <?php foreach ($comments as $c): ?>
          <div class="card border rounded-4 p-3">
            <div class="d-flex justify-content-between align-items-center">
              <strong><?= e($c['HoTen']) ?></strong>
              <span class="small text-muted"><?= format_dt($c['NgayBL']) ?></span>
            </div>
            <div class="fw-semibold small mt-2"><?= e($c['TieuDe']) ?></div>
            <p class="small text-muted mb-0 mt-1"><?= nl2br(e($c['NoiDung'])) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
