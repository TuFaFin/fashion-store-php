<?php
require_once __DIR__ . '/../config/app.php';
$adminUser = require_admin();
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $entity = $_POST['entity'] ?? 'category';
    $action = $_POST['action'] ?? '';

    if ($entity === 'category') {
        $tenLoai = trim($_POST['TenLoai'] ?? '');
        $maLoai = (int) ($_POST['MaLoai'] ?? 0);

        if ($action === 'create') {
            if (mb_strlen($tenLoai) < 2) {
                set_flash('danger', 'Tên loại sản phẩm phải từ 2 ký tự trở lên.');
            } else {
                $chk = $pdo->prepare('SELECT MaLoai FROM LOAI_SP WHERE TenLoai = ?');
                $chk->execute([$tenLoai]);
                if ($chk->fetch()) {
                    set_flash('danger', 'Tên loại sản phẩm đã tồn tại.');
                } else {
                    $pdo->prepare('INSERT INTO LOAI_SP (TenLoai) VALUES (?)')->execute([$tenLoai]);
                    set_flash('success', 'Thêm loại sản phẩm thành công!');
                }
            }
        } elseif ($action === 'update') {
            if (mb_strlen($tenLoai) < 2) {
                set_flash('danger', 'Tên loại sản phẩm không hợp lệ.');
            } else {
                $chk = $pdo->prepare('SELECT MaLoai FROM LOAI_SP WHERE TenLoai = ? AND MaLoai != ?');
                $chk->execute([$tenLoai, $maLoai]);
                if ($chk->fetch()) {
                    set_flash('danger', 'Tên loại sản phẩm đã tồn tại.');
                } else {
                    $pdo->prepare('UPDATE LOAI_SP SET TenLoai = ? WHERE MaLoai = ?')->execute([$tenLoai, $maLoai]);
                    set_flash('success', 'Cập nhật loại sản phẩm thành công!');
                }
            }
        } elseif ($action === 'delete') {
            $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM SAN_PHAM WHERE MaLoai = ?');
            $cntStmt->execute([$maLoai]);
            $cnt = (int) $cntStmt->fetchColumn();
            if ($cnt > 0) {
                set_flash('danger', "Không thể xóa loại sản phẩm vì đang có $cnt sản phẩm thuộc loại này (BR04).");
            } else {
                $pdo->prepare('DELETE FROM LOAI_SP WHERE MaLoai = ?')->execute([$maLoai]);
                set_flash('success', 'Xóa loại sản phẩm thành công!');
            }
        }
    } elseif ($entity === 'style') {
        $tenPC = trim($_POST['TenPC'] ?? '');
        $maPC = (int) ($_POST['MaPC'] ?? 0);

        if ($action === 'create') {
            if (mb_strlen($tenPC) < 2) {
                set_flash('danger', 'Tên phong cách phải từ 2 ký tự trở lên.');
            } else {
                $chk = $pdo->prepare('SELECT MaPC FROM PHONG_CACH WHERE TenPC = ?');
                $chk->execute([$tenPC]);
                if ($chk->fetch()) {
                    set_flash('danger', 'Tên phong cách đã tồn tại.');
                } else {
                    $pdo->prepare('INSERT INTO PHONG_CACH (TenPC) VALUES (?)')->execute([$tenPC]);
                    set_flash('success', 'Thêm phong cách thành công!');
                }
            }
        } elseif ($action === 'update') {
            if (mb_strlen($tenPC) < 2) {
                set_flash('danger', 'Tên phong cách không hợp lệ.');
            } else {
                $chk = $pdo->prepare('SELECT MaPC FROM PHONG_CACH WHERE TenPC = ? AND MaPC != ?');
                $chk->execute([$tenPC, $maPC]);
                if ($chk->fetch()) {
                    set_flash('danger', 'Tên phong cách đã tồn tại.');
                } else {
                    $pdo->prepare('UPDATE PHONG_CACH SET TenPC = ? WHERE MaPC = ?')->execute([$tenPC, $maPC]);
                    set_flash('success', 'Cập nhật phong cách thành công!');
                }
            }
        } elseif ($action === 'delete') {
            $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM SAN_PHAM WHERE MaPC = ?');
            $cntStmt->execute([$maPC]);
            $cnt = (int) $cntStmt->fetchColumn();
            if ($cnt > 0) {
                set_flash('danger', "Không thể xóa phong cách vì đang có $cnt sản phẩm (BR04).");
            } else {
                $pdo->prepare('DELETE FROM PHONG_CACH WHERE MaPC = ?')->execute([$maPC]);
                set_flash('success', 'Xóa phong cách thành công!');
            }
        }
    }
    redirect('admin/categories.php');
}

$q = trim($_GET['q'] ?? '');
$catSql = 'SELECT l.*, COUNT(s.MaSP) AS soSP
           FROM LOAI_SP l
           LEFT JOIN SAN_PHAM s ON l.MaLoai = s.MaLoai '
        . ($q !== '' ? 'WHERE l.TenLoai LIKE ? ' : '')
        . 'GROUP BY l.MaLoai ORDER BY l.MaLoai DESC';
$catStmt = $pdo->prepare($catSql);
$catStmt->execute($q !== '' ? ["%$q%"] : []);
$categories = $catStmt->fetchAll();

$pcSql = 'SELECT p.*, COUNT(s.MaSP) AS soSP
          FROM PHONG_CACH p
          LEFT JOIN SAN_PHAM s ON p.MaPC = s.MaPC '
       . ($q !== '' ? 'WHERE p.TenPC LIKE ? ' : '')
       . 'GROUP BY p.MaPC ORDER BY p.MaPC DESC';
$pcStmt = $pdo->prepare($pcSql);
$pcStmt->execute($q !== '' ? ["%$q%"] : []);
$styles = $pcStmt->fetchAll();

$pageTitle = 'Quản lý Danh mục & Phong cách';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <form method="get" class="d-flex gap-2">
    <input type="text" name="q" value="<?= e($q) ?>" class="form-control form-control-sm rounded-pill px-3" style="min-width:250px;" placeholder="Tìm loại sản phẩm hoặc phong cách...">
    <button type="submit" class="btn btn-outline-dark btn-sm rounded-pill px-3">Tìm</button>
    <?php if ($q !== ''): ?>
      <a href="<?= e(base_url('admin/categories.php')) ?>" class="btn btn-light btn-sm rounded-pill border">Xóa lọc</a>
    <?php endif; ?>
  </form>
  <span class="small text-muted">Quy tắc BR04: Không được xóa Loại hoặc Phong cách đã có sản phẩm.</span>
</div>

<div class="row g-4">
  <!-- Cột 1: Loại sản phẩm -->
  <div class="col-lg-6">
    <div class="card border rounded-4 shadow-sm overflow-hidden h-100">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0"><i class="bi bi-tags text-danger me-2"></i>Loại sản phẩm (<?= count($categories) ?>)</h6>
        <button type="button" class="btn btn-brand btn-sm px-3" data-bs-toggle="modal" data-bs-target="#addCatModal">
          <i class="bi bi-plus-lg me-1"></i>Thêm loại
        </button>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light">
            <tr>
              <th>Mã</th>
              <th>Tên loại sản phẩm</th>
              <th>Số SP</th>
              <th class="text-end">Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($categories as $c): ?>
              <tr>
                <td class="text-muted">#<?= (int) $c['MaLoai'] ?></td>
                <td class="fw-semibold"><?= e($c['TenLoai']) ?></td>
                <td><span class="badge bg-light text-dark border"><?= (int) $c['soSP'] ?> SP</span></td>
                <td class="text-end">
                  <button type="button" class="btn btn-outline-dark btn-sm rounded-pill"
                    onclick="openEditCat(<?= (int) $c['MaLoai'] ?>, <?= htmlspecialchars(json_encode($c['TenLoai']), ENT_QUOTES) ?>)">Sửa</button>
                  <form method="post" class="d-inline" onsubmit="return confirm('Xóa loại sản phẩm này?');">
                    <input type="hidden" name="entity" value="category">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="MaLoai" value="<?= (int) $c['MaLoai'] ?>">
                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill">Xóa</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Cột 2: Phong cách -->
  <div class="col-lg-6">
    <div class="card border rounded-4 shadow-sm overflow-hidden h-100">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0"><i class="bi bi-stars text-danger me-2"></i>Phong cách (<?= count($styles) ?>)</h6>
        <button type="button" class="btn btn-brand btn-sm px-3" data-bs-toggle="modal" data-bs-target="#addStyleModal">
          <i class="bi bi-plus-lg me-1"></i>Thêm phong cách
        </button>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light">
            <tr>
              <th>Mã</th>
              <th>Tên phong cách</th>
              <th>Số SP</th>
              <th class="text-end">Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($styles as $s): ?>
              <tr>
                <td class="text-muted">#<?= (int) $s['MaPC'] ?></td>
                <td class="fw-semibold"><?= e($s['TenPC']) ?></td>
                <td><span class="badge bg-light text-dark border"><?= (int) $s['soSP'] ?> SP</span></td>
                <td class="text-end">
                  <button type="button" class="btn btn-outline-dark btn-sm rounded-pill"
                    onclick="openEditStyle(<?= (int) $s['MaPC'] ?>, <?= htmlspecialchars(json_encode($s['TenPC']), ENT_QUOTES) ?>)">Sửa</button>
                  <form method="post" class="d-inline" onsubmit="return confirm('Xóa phong cách này?');">
                    <input type="hidden" name="entity" value="style">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="MaPC" value="<?= (int) $s['MaPC'] ?>">
                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill">Xóa</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Modals Loại SP -->
<div class="modal fade" id="addCatModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content rounded-4">
      <input type="hidden" name="entity" value="category">
      <input type="hidden" name="action" value="create">
      <div class="modal-header"><h6 class="modal-title fw-bold">Thêm loại sản phẩm</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body"><label class="form-label small fw-semibold">Tên loại sản phẩm</label><input type="text" name="TenLoai" class="form-control" required></div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary btn-sm rounded-pill" data-bs-dismiss="modal">Hủy</button><button type="submit" class="btn btn-brand btn-sm px-4">Lưu</button></div>
    </form>
  </div>
</div>

<div class="modal fade" id="editCatModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content rounded-4">
      <input type="hidden" name="entity" value="category">
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="MaLoai" id="editCatId">
      <div class="modal-header"><h6 class="modal-title fw-bold">Cập nhật loại sản phẩm</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body"><label class="form-label small fw-semibold">Tên loại sản phẩm</label><input type="text" name="TenLoai" id="editCatName" class="form-control" required></div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary btn-sm rounded-pill" data-bs-dismiss="modal">Hủy</button><button type="submit" class="btn btn-brand btn-sm px-4">Cập nhật</button></div>
    </form>
  </div>
</div>

<!-- Modals Phong cách -->
<div class="modal fade" id="addStyleModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content rounded-4">
      <input type="hidden" name="entity" value="style">
      <input type="hidden" name="action" value="create">
      <div class="modal-header"><h6 class="modal-title fw-bold">Thêm phong cách</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body"><label class="form-label small fw-semibold">Tên phong cách</label><input type="text" name="TenPC" class="form-control" required></div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary btn-sm rounded-pill" data-bs-dismiss="modal">Hủy</button><button type="submit" class="btn btn-brand btn-sm px-4">Lưu</button></div>
    </form>
  </div>
</div>

<div class="modal fade" id="editStyleModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content rounded-4">
      <input type="hidden" name="entity" value="style">
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="MaPC" id="editStyleId">
      <div class="modal-header"><h6 class="modal-title fw-bold">Cập nhật phong cách</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body"><label class="form-label small fw-semibold">Tên phong cách</label><input type="text" name="TenPC" id="editStyleName" class="form-control" required></div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary btn-sm rounded-pill" data-bs-dismiss="modal">Hủy</button><button type="submit" class="btn btn-brand btn-sm px-4">Cập nhật</button></div>
    </form>
  </div>
</div>

<script>
function openEditCat(id, name) {
  document.getElementById('editCatId').value = id;
  document.getElementById('editCatName').value = name;
  new bootstrap.Modal(document.getElementById('editCatModal')).show();
}
function openEditStyle(id, name) {
  document.getElementById('editStyleId').value = id;
  document.getElementById('editStyleName').value = name;
  new bootstrap.Modal(document.getElementById('editStyleModal')).show();
}
</script>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
