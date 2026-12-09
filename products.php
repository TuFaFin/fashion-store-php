<?php
require_once __DIR__ . '/config/app.php';
$pdo = getDB();

$q = trim($_GET['q'] ?? '');
$maLoai = isset($_GET['maLoai']) && $_GET['maLoai'] !== '' ? (int) $_GET['maLoai'] : null;
$maPC = isset($_GET['maPC']) && $_GET['maPC'] !== '' ? (int) $_GET['maPC'] : null;
$minGia = isset($_GET['minGia']) && $_GET['minGia'] !== '' ? max(0, (int) $_GET['minGia']) : null;
$maxGia = isset($_GET['maxGia']) && $_GET['maxGia'] !== '' ? max(0, (int) $_GET['maxGia']) : null;
$sort = $_GET['sort'] ?? 'newest';
$page = max(1, (int) ($_GET['page'] ?? 1));
$limit = 12;
$offset = ($page - 1) * $limit;

$where = [];
$params = [];

if ($q !== '') {
    $where[] = '(s.TenSP LIKE ? OR s.MoTa LIKE ? OR s.Mau LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($maLoai) {
    $where[] = 's.MaLoai = ?';
    $params[] = $maLoai;
}
if ($maPC) {
    $where[] = 's.MaPC = ?';
    $params[] = $maPC;
}
if ($minGia !== null) {
    $where[] = 's.Gia >= ?';
    $params[] = $minGia;
}
if ($maxGia !== null) {
    $where[] = 's.Gia <= ?';
    $params[] = $maxGia;
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$orderSql = match ($sort) {
    'price_asc' => 'ORDER BY s.Gia ASC',
    'price_desc' => 'ORDER BY s.Gia DESC',
    'name_asc' => 'ORDER BY s.TenSP ASC',
    default => 'ORDER BY s.MaSP DESC',
};

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM SAN_PHAM s $whereSql");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $limit));

$listSql = "SELECT s.*, l.TenLoai, p.TenPC
            FROM SAN_PHAM s
            JOIN LOAI_SP l ON s.MaLoai = l.MaLoai
            JOIN PHONG_CACH p ON s.MaPC = p.MaPC
            $whereSql
            $orderSql
            LIMIT $limit OFFSET $offset";
$listStmt = $pdo->prepare($listSql);
$listStmt->execute($params);
$products = $listStmt->fetchAll();

$categories = $pdo->query('SELECT * FROM LOAI_SP ORDER BY MaLoai ASC')->fetchAll();
$styles = $pdo->query('SELECT * FROM PHONG_CACH ORDER BY MaPC ASC')->fetchAll();

$pageTitle = 'Danh sách sản phẩm';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-end border-bottom pb-3 mb-4 gap-3">
    <div>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-1">
          <li class="breadcrumb-item"><a href="<?= e(base_url('index.php')) ?>" class="text-muted text-decoration-none">Trang chủ</a></li>
          <li class="breadcrumb-item active text-dark fw-semibold">Sản phẩm</li>
        </ol>
      </nav>
      <div class="d-flex align-items-center gap-2">
        <h3 class="fw-black mb-0">Bộ sưu tập thời trang</h3>
        <span class="badge bg-light text-dark border rounded-pill"><?= $total ?> mẫu</span>
      </div>
    </div>

    <form method="get" class="d-flex flex-wrap gap-2 align-items-center">
      <?php if ($maLoai): ?><input type="hidden" name="maLoai" value="<?= $maLoai ?>"><?php endif; ?>
      <?php if ($maPC): ?><input type="hidden" name="maPC" value="<?= $maPC ?>"><?php endif; ?>
      <?php if ($minGia !== null): ?><input type="hidden" name="minGia" value="<?= $minGia ?>"><?php endif; ?>
      <?php if ($maxGia !== null): ?><input type="hidden" name="maxGia" value="<?= $maxGia ?>"><?php endif; ?>
      <input type="text" name="q" value="<?= e($q) ?>" class="form-control form-control-sm rounded-pill px-3" style="width:200px;" placeholder="Tìm sản phẩm...">
      <select name="sort" class="form-select form-select-sm rounded-pill" style="width:170px;" onchange="this.form.submit()">
        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá: Thấp → Cao</option>
        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá: Cao → Thấp</option>
        <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Tên: A → Z</option>
      </select>
      <button type="submit" class="btn btn-brand btn-sm px-3">Lọc</button>
    </form>
  </div>

  <div class="row g-4">
    <!-- Bộ lọc bên trái -->
    <aside class="col-lg-3">
      <form method="get" class="card border rounded-4 p-3 shadow-sm">
        <input type="hidden" name="sort" value="<?= e($sort) ?>">
        <div class="mb-3">
          <label class="form-label small fw-bold text-uppercase text-muted">Từ khóa</label>
          <input type="text" name="q" value="<?= e($q) ?>" class="form-control form-control-sm" placeholder="Áo thun, jeans...">
        </div>

        <div class="mb-3">
          <label class="form-label small fw-bold text-uppercase text-muted">Loại sản phẩm</label>
          <select name="maLoai" class="form-select form-select-sm">
            <option value="">Tất cả loại</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= $c['MaLoai'] ?>" <?= $maLoai === (int) $c['MaLoai'] ? 'selected' : '' ?>>
                <?= e($c['TenLoai']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-bold text-uppercase text-muted">Phong cách</label>
          <select name="maPC" class="form-select form-select-sm">
            <option value="">Tất cả phong cách</option>
            <?php foreach ($styles as $s): ?>
              <option value="<?= $s['MaPC'] ?>" <?= $maPC === (int) $s['MaPC'] ? 'selected' : '' ?>>
                <?= e($s['TenPC']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-bold text-uppercase text-muted">Khoảng giá (VNĐ)</label>
          <div class="d-flex gap-2 mb-2">
            <input type="number" name="minGia" min="0" value="<?= $minGia !== null ? $minGia : '' ?>" class="form-control form-control-sm" placeholder="Từ">
            <input type="number" name="maxGia" min="0" value="<?= $maxGia !== null ? $maxGia : '' ?>" class="form-control form-control-sm" placeholder="Đến">
          </div>
          <div class="d-flex flex-wrap gap-1">
            <a href="<?= e(base_url('products.php?maxGia=350000')) ?>" class="badge bg-light text-dark border text-decoration-none">Dưới 350k</a>
            <a href="<?= e(base_url('products.php?minGia=350000&maxGia=600000')) ?>" class="badge bg-light text-dark border text-decoration-none">350k–600k</a>
            <a href="<?= e(base_url('products.php?minGia=600000')) ?>" class="badge bg-light text-dark border text-decoration-none">Trên 600k</a>
          </div>
        </div>

        <div class="d-grid gap-2">
          <button type="submit" class="btn btn-brand btn-sm">Áp dụng bộ lọc</button>
          <a href="<?= e(base_url('products.php')) ?>" class="btn btn-outline-secondary btn-sm rounded-pill">Đặt lại</a>
        </div>
      </form>
    </aside>

    <!-- Danh sách sản phẩm -->
    <div class="col-lg-9">
      <?php if (empty($products)): ?>
        <div class="border border-dashed rounded-4 bg-light p-5 text-center">
          <h6 class="fw-bold">Không tìm thấy sản phẩm phù hợp</h6>
          <p class="text-muted small">Hãy thử thay đổi từ khóa hoặc đặt lại bộ lọc.</p>
          <a href="<?= e(base_url('products.php')) ?>" class="btn btn-brand btn-sm px-4">Xem tất cả</a>
        </div>
      <?php else: ?>
        <div class="row g-3 g-md-4">
          <?php foreach ($products as $sp): ?>
            <div class="col-6 col-md-4">
              <a href="<?= e(base_url('product_detail.php?id=' . $sp['MaSP'])) ?>" class="text-decoration-none text-dark">
                <div class="card h-100 border product-card">
                  <div class="product-img-wrap">
                    <img src="<?= e(base_url($sp['HinhAnh'] ?: 'public/images/sp-1.jpg')) ?>" alt="<?= e($sp['TenSP']) ?>">
                    <?php if ((int) $sp['SoLuong'] <= 0): ?>
                      <span class="badge bg-dark position-absolute top-0 start-0 m-2 rounded-pill">Hết hàng</span>
                    <?php else: ?>
                      <span class="badge bg-white text-dark border position-absolute top-0 start-0 m-2 rounded-pill"><?= e($sp['TenPC']) ?></span>
                    <?php endif; ?>
                    <div class="product-quick-cta">Xem chi tiết <i class="bi bi-arrow-right-short"></i></div>
                  </div>
                  <div class="card-body d-flex flex-column p-3">
                    <div class="d-flex justify-content-between align-items-center small text-muted mb-1">
                      <span><?= e($sp['TenLoai']) ?></span>
                      <span class="d-inline-flex align-items-center gap-1">
                        <span class="color-dot" style="background:<?= e(color_hex($sp['Mau'])) ?>;"></span>
                        <span><?= e($sp['Size']) ?></span>
                      </span>
                    </div>
                    <h6 class="card-title fw-semibold mb-2 text-truncate"><?= e($sp['TenSP']) ?></h6>
                    <div class="mt-auto d-flex justify-content-between align-items-center">
                      <span class="fw-bold text-danger"><?= format_vnd($sp['Gia']) ?></span>
                      <span class="small text-muted"><?= e($sp['Mau']) ?></span>
                    </div>
                  </div>
                </div>
              </a>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- Phân trang -->
        <?php if ($totalPages > 1): ?>
          <nav class="mt-4 d-flex justify-content-center">
            <ul class="pagination pagination-sm">
              <?php for ($i = 1; $i <= $totalPages; $i++):
                $qs = http_build_query(array_filter([
                    'q' => $q ?: null,
                    'maLoai' => $maLoai,
                    'maPC' => $maPC,
                    'minGia' => $minGia,
                    'maxGia' => $maxGia,
                    'sort' => $sort,
                    'page' => $i,
                ], fn($v) => $v !== null && $v !== ''));
              ?>
                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                  <a class="page-link" href="<?= e(base_url('products.php?' . $qs)) ?>"><?= $i ?></a>
                </li>
              <?php endfor; ?>
            </ul>
          </nav>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
