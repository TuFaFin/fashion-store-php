<?php
require_once __DIR__ . '/../config/app.php';
$user = current_user();
$cartCount = get_cart_count();
$flashes = get_flashes();
$currentPage = basename($_SERVER['PHP_SELF']);
$activeLoai = isset($_GET['maLoai']) ? (int) $_GET['maLoai'] : 0;

$navCats = getDB()->query('SELECT MaLoai, TenLoai FROM LOAI_SP ORDER BY MaLoai ASC LIMIT 5')->fetchAll();
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= isset($pageTitle) ? e($pageTitle) . ' — LUMIÈRE' : 'LUMIÈRE — Thời Trang Hiện Đại' ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(base_url('public/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">

<div class="bg-dark text-white text-center py-1 px-2" style="font-size:11.5px;letter-spacing:0.06em;">
  MIỄN PHÍ GIAO HÀNG ĐƠN TỪ 499.000Đ &nbsp;•&nbsp; ĐỔI TRẢ MIỄN PHÍ 7 NGÀY &nbsp;•&nbsp; THANH TOÁN COD &amp; ONLINE
</div>

<nav class="navbar navbar-expand-xl bg-white border-bottom sticky-top py-2">
  <div class="container-fluid px-3 px-lg-4 mx-auto" style="max-width:1320px;">
    <a class="navbar-brand fw-black fs-4 d-flex align-items-center gap-1 me-xl-3 text-nowrap" href="<?= e(base_url('index.php')) ?>" style="letter-spacing:0.04em;">
      <span>LUMIÈRE</span>
      <span class="rounded-circle bg-danger d-inline-block" style="width:7px;height:7px;"></span>
    </a>

    <div class="d-flex align-items-center gap-2 order-xl-3 text-nowrap">
      <a href="<?= e(base_url('cart.php')) ?>" class="btn btn-outline-dark btn-sm rounded-pill px-3 text-nowrap">
        <i class="bi bi-bag"></i>
        <span class="d-none d-sm-inline ms-1">Giỏ hàng</span>
        <span class="badge bg-danger rounded-pill ms-1"><?= $cartCount ?></span>
      </a>

      <?php if ($user): ?>
        <div class="dropdown">
          <button class="btn btn-light border btn-sm rounded-pill px-3 dropdown-toggle d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown">
            <i class="bi bi-person-circle text-danger"></i>
            <span class="d-none d-md-inline" style="max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= e($user['HoTen']) ?></span>
          </button>
          <ul class="dropdown-menu dropdown-menu-end shadow-sm border rounded-3 small">
            <li><a class="dropdown-item" href="<?= e(base_url('profile.php')) ?>"><i class="bi bi-person me-2"></i>Tài khoản của tôi</a></li>
            <li><a class="dropdown-item" href="<?= e(base_url('orders.php')) ?>"><i class="bi bi-bag-check me-2"></i>Đơn hàng của tôi</a></li>
            <?php if (is_admin()): ?>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item fw-semibold text-danger" href="<?= e(base_url('admin/index.php')) ?>"><i class="bi bi-shield-check me-2"></i>Trang quản trị</a></li>
            <?php endif; ?>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-muted" href="<?= e(base_url('logout.php')) ?>"><i class="bi bi-box-arrow-right me-2"></i>Đăng xuất</a></li>
          </ul>
        </div>
      <?php else: ?>
        <a href="<?= e(base_url('login.php')) ?>" class="btn btn-outline-dark btn-sm rounded-pill px-3 text-nowrap">Đăng nhập</a>
        <a href="<?= e(base_url('register.php')) ?>" class="btn btn-brand btn-sm px-3 d-none d-sm-inline-block text-nowrap">Đăng ký</a>
      <?php endif; ?>

      <button class="navbar-toggler border-0 p-1 ms-1" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
        <span class="navbar-toggler-icon"></span>
      </button>
    </div>

    <div class="collapse navbar-collapse order-xl-2" id="mainNav">
      <ul class="navbar-nav me-auto mb-2 mb-xl-0 gap-xl-1 small fw-medium text-nowrap">
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'index.php' ? 'fw-bold text-danger' : '' ?>" href="<?= e(base_url('index.php')) ?>">Trang chủ</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= ($currentPage === 'products.php' && $activeLoai === 0) ? 'fw-bold text-danger' : '' ?>" href="<?= e(base_url('products.php')) ?>">Tất cả</a>
        </li>
        <?php foreach ($navCats as $nc): ?>
          <li class="nav-item">
            <a class="nav-link <?= ($currentPage === 'products.php' && $activeLoai === (int) $nc['MaLoai']) ? 'fw-bold text-danger' : '' ?>"
               href="<?= e(base_url('products.php?maLoai=' . (int) $nc['MaLoai'])) ?>">
              <?= e($nc['TenLoai']) ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>

      <form class="d-flex my-2 my-xl-0 me-xl-3" action="<?= e(base_url('products.php')) ?>" method="get">
        <div class="input-group input-group-sm flex-nowrap" style="width:165px;">
          <input type="text" name="q" value="<?= e($_GET['q'] ?? '') ?>" class="form-control rounded-start-pill bg-light border-end-0 ps-3" placeholder="Tìm sản phẩm...">
          <button class="btn btn-light border border-start-0 rounded-end-pill text-muted px-2" type="submit"><i class="bi bi-search"></i></button>
        </div>
      </form>
    </div>
  </div>
</nav>

<?php if (!empty($flashes)): ?>
<div class="container mt-3">
  <?php foreach ($flashes as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show rounded-3 shadow-sm border-0" role="alert">
      <?= e($f['message']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<main class="flex-grow-1">
