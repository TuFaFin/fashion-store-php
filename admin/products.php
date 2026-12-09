<?php
require_once __DIR__ . '/../config/app.php';
$adminUser = require_admin();
$pdo = getDB();

function handle_product_upload(array $file): ?string
{
    if (empty($file['name']) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (!in_array($ext, $allowed, true)) {
        throw new RuntimeException('Chỉ chấp nhận file ảnh (JPG, PNG, WEBP, GIF).');
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Kích thước ảnh tối đa 5MB.');
    }
    if (@getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('Tệp tải lên không phải hình ảnh hợp lệ.');
    }
    $uploadDir = dirname(__DIR__) . '/public/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    $newName = time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $newName)) {
        throw new RuntimeException('Không thể lưu file ảnh tải lên.');
    }
    return 'public/uploads/' . $newName;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $maSP = (int) ($_POST['MaSP'] ?? 0);

    try {
        if ($action === 'create' || $action === 'update') {
            $tenSP = trim($_POST['TenSP'] ?? '');
            $gia = (int) ($_POST['Gia'] ?? 0);
            $soLuong = (int) ($_POST['SoLuong'] ?? -1);
            $size = trim($_POST['Size'] ?? '');
            $mau = trim($_POST['Mau'] ?? '');
            $maLoai = (int) ($_POST['MaLoai'] ?? 0);
            $maPC = (int) ($_POST['MaPC'] ?? 0);
            $moTa = trim($_POST['MoTa'] ?? '');

            if ($tenSP === '' || $size === '' || $mau === '') {
                throw new RuntimeException('Vui lòng nhập đầy đủ Tên sản phẩm, Size và Màu.');
            }
            if ($gia <= 0) {
                throw new RuntimeException('Giá sản phẩm phải lớn hơn 0.');
            }
            if ($soLuong < 0) {
                throw new RuntimeException('Tồn kho không được âm (BR03).');
            }

            $uploadedPath = handle_product_upload($_FILES['image'] ?? []);

            if ($action === 'create') {
                $img = $uploadedPath ?: 'public/images/sp-1.jpg';
                $pdo->prepare(
                    'INSERT INTO SAN_PHAM (TenSP, Gia, MoTa, HinhAnh, Size, Mau, SoLuong, MaLoai, MaPC)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([$tenSP, $gia, $moTa ?: null, $img, $size, $mau, $soLuong, $maLoai, $maPC]);
                set_flash('success', 'Thêm sản phẩm thành công!');
            } else {
                $oldStmt = $pdo->prepare('SELECT HinhAnh FROM SAN_PHAM WHERE MaSP = ?');
                $oldStmt->execute([$maSP]);
                $oldImg = $oldStmt->fetchColumn();
                $img = $uploadedPath ?: ($oldImg ?: 'public/images/sp-1.jpg');

                $pdo->prepare(
                    'UPDATE SAN_PHAM SET TenSP=?, Gia=?, MoTa=?, HinhAnh=?, Size=?, Mau=?, SoLuong=?, MaLoai=?, MaPC=? WHERE MaSP=?'
                )->execute([$tenSP, $gia, $moTa ?: null, $img, $size, $mau, $soLuong, $maLoai, $maPC, $maSP]);
                set_flash('success', 'Cập nhật sản phẩm thành công!');
            }
        } elseif ($action === 'delete') {
            $used = (int) $pdo->query(
                "SELECT (SELECT COUNT(*) FROM CT_DON_HANG WHERE MaSP = $maSP)
                      + (SELECT COUNT(*) FROM CT_GIO_HANG WHERE MaSP = $maSP)
                      + (SELECT COUNT(*) FROM BINH_LUAN WHERE MaSP = $maSP)
                      + (SELECT COUNT(*) FROM DOI_TRA WHERE MaSP = $maSP)"
            )->fetchColumn();
            if ($used > 0) {
                throw new RuntimeException('Không thể xóa sản phẩm đã phát sinh đơn hàng/giỏ/bình luận. Hãy cập nhật tồn kho về 0.');
            }
            $pdo->prepare('DELETE FROM SAN_PHAM WHERE MaSP = ?')->execute([$maSP]);
            set_flash('success', 'Xóa sản phẩm thành công!');
        }
    } catch (Throwable $e) {
        set_flash('danger', $e->getMessage());
    }
    redirect('admin/products.php');
}

$q = trim($_GET['q'] ?? '');
$fLoai = (int) ($_GET['maLoai'] ?? 0);
$fPC = (int) ($_GET['maPC'] ?? 0);

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(s.TenSP LIKE ? OR s.Mau LIKE ? OR s.Size LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($fLoai > 0) { $where[] = 's.MaLoai = ?'; $params[] = $fLoai; }
if ($fPC > 0) { $where[] = 's.MaPC = ?'; $params[] = $fPC; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare(
    "SELECT s.*, l.TenLoai, p.TenPC
     FROM SAN_PHAM s
     JOIN LOAI_SP l ON s.MaLoai = l.MaLoai
     JOIN PHONG_CACH p ON s.MaPC = p.MaPC
     $whereSql
     ORDER BY s.MaSP DESC"
);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $pdo->query('SELECT * FROM LOAI_SP ORDER BY TenLoai ASC')->fetchAll();
$styles = $pdo->query('SELECT * FROM PHONG_CACH ORDER BY TenPC ASC')->fetchAll();

$pageTitle = 'Quản lý Sản phẩm';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <form method="get" class="d-flex flex-wrap gap-2">
    <input type="text" name="q" value="<?= e($q) ?>" class="form-control form-control-sm" style="width:200px;" placeholder="Tìm tên, màu, size...">
    <select name="maLoai" class="form-select form-select-sm" style="width:auto;">
      <option value="">Tất cả loại SP</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= (int) $c['MaLoai'] ?>" <?= $fLoai === (int) $c['MaLoai'] ? 'selected' : '' ?>><?= e($c['TenLoai']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="maPC" class="form-select form-select-sm" style="width:auto;">
      <option value="">Tất cả phong cách</option>
      <?php foreach ($styles as $st): ?>
        <option value="<?= (int) $st['MaPC'] ?>" <?= $fPC === (int) $st['MaPC'] ? 'selected' : '' ?>><?= e($st['TenPC']) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-outline-dark btn-sm">Lọc</button>
  </form>
  <button type="button" class="btn btn-brand btn-sm px-3" onclick="openProdModal()">
    <i class="bi bi-plus-lg me-1"></i>Thêm sản phẩm
  </button>
</div>

<div class="card border rounded-4 overflow-hidden shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 small">
      <thead class="table-light">
        <tr>
          <th>Sản phẩm</th>
          <th>Loại / Phong cách</th>
          <th>Biến thể</th>
          <th>Giá</th>
          <th>Tồn kho</th>
          <th class="text-end">Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($products as $p): ?>
          <tr>
            <td>
              <div class="d-flex align-items-center gap-2">
                <img src="<?= e(base_url($p['HinhAnh'] ?: 'public/images/sp-1.jpg')) ?>" class="rounded border" style="width:40px;height:50px;object-fit:cover;">
                <div>
                  <div class="fw-semibold"><?= e($p['TenSP']) ?></div>
                  <div class="text-muted" style="font-size:11px;">#<?= (int) $p['MaSP'] ?></div>
                </div>
              </div>
            </td>
            <td>
              <div><?= e($p['TenLoai']) ?></div>
              <div class="text-muted"><?= e($p['TenPC']) ?></div>
            </td>
            <td><span class="badge bg-light text-dark border"><?= e($p['Size']) ?> · <?= e($p['Mau']) ?></span></td>
            <td class="fw-bold"><?= format_vnd($p['Gia']) ?></td>
            <td>
              <span class="badge <?= (int) $p['SoLuong'] === 0 ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' ?>">
                <?= (int) $p['SoLuong'] ?>
              </span>
            </td>
            <td class="text-end">
              <button type="button" class="btn btn-outline-dark btn-sm"
                onclick='openProdModal(<?= json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Sửa</button>
              <form method="post" class="d-inline" onsubmit="return confirm('Xóa sản phẩm này?');">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="MaSP" value="<?= (int) $p['MaSP'] ?>">
                <button type="submit" class="btn btn-outline-danger btn-sm">Xóa</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Thêm / Sửa Sản phẩm -->
<div class="modal fade" id="prodModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <form method="post" enctype="multipart/form-data" class="modal-content rounded-4">
      <input type="hidden" name="action" id="prodAction" value="create">
      <input type="hidden" name="MaSP" id="prodId">
      <div class="modal-header">
        <h6 class="modal-title fw-bold" id="prodModalTitle">Thêm sản phẩm</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body row g-3">
        <div class="col-12">
          <label class="form-label small fw-semibold">Tên sản phẩm <span class="text-danger">*</span></label>
          <input type="text" name="TenSP" id="prodName" class="form-control" required>
        </div>
        <div class="col-sm-6">
          <label class="form-label small fw-semibold">Loại sản phẩm</label>
          <select name="MaLoai" id="prodLoai" class="form-select">
            <?php foreach ($categories as $c): ?>
              <option value="<?= (int) $c['MaLoai'] ?>"><?= e($c['TenLoai']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-sm-6">
          <label class="form-label small fw-semibold">Phong cách</label>
          <select name="MaPC" id="prodPC" class="form-select">
            <?php foreach ($styles as $st): ?>
              <option value="<?= (int) $st['MaPC'] ?>"><?= e($st['TenPC']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-sm-6">
          <label class="form-label small fw-semibold">Giá bán (VNĐ) <span class="text-danger">*</span></label>
          <input type="number" name="Gia" id="prodGia" min="1000" step="1000" class="form-control" required>
        </div>
        <div class="col-sm-6">
          <label class="form-label small fw-semibold">Tồn kho (BR03: ≥ 0) <span class="text-danger">*</span></label>
          <input type="number" name="SoLuong" id="prodSL" min="0" class="form-control" required value="10">
        </div>
        <div class="col-sm-6">
          <label class="form-label small fw-semibold">Size <span class="text-danger">*</span></label>
          <input type="text" name="Size" id="prodSize" class="form-control" required value="M">
        </div>
        <div class="col-sm-6">
          <label class="form-label small fw-semibold">Màu sắc <span class="text-danger">*</span></label>
          <input type="text" name="Mau" id="prodMau" class="form-control" required value="Đen">
        </div>
        <div class="col-12">
          <label class="form-label small fw-semibold">Ảnh sản phẩm (Upload từ máy, ≤ 5MB)</label>
          <input type="file" name="image" accept="image/*" class="form-control">
        </div>
        <div class="col-12">
          <label class="form-label small fw-semibold">Mô tả</label>
          <textarea name="MoTa" id="prodMoTa" rows="3" class="form-control"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Hủy</button>
        <button type="submit" class="btn btn-brand btn-sm px-4">Lưu sản phẩm</button>
      </div>
    </form>
  </div>
</div>

<script>
function openProdModal(p = null) {
  document.getElementById('prodAction').value = p ? 'update' : 'create';
  document.getElementById('prodModalTitle').textContent = p ? 'Cập nhật sản phẩm #' + p.MaSP : 'Thêm sản phẩm mới';
  document.getElementById('prodId').value = p ? p.MaSP : '';
  document.getElementById('prodName').value = p ? p.TenSP : '';
  document.getElementById('prodGia').value = p ? p.Gia : '';
  document.getElementById('prodSL').value = p ? p.SoLuong : 10;
  document.getElementById('prodSize').value = p ? p.Size : 'M';
  document.getElementById('prodMau').value = p ? p.Mau : 'Đen';
  document.getElementById('prodMoTa').value = p ? (p.MoTa || '') : '';
  if (p) {
    document.getElementById('prodLoai').value = p.MaLoai;
    document.getElementById('prodPC').value = p.MaPC;
  }
  new bootstrap.Modal(document.getElementById('prodModal')).show();
}
</script>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
