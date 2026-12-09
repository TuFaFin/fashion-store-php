<?php
require_once __DIR__ . '/../config/app.php';
$adminUser = require_admin();
$flashes = get_flashes();
$currentAdmin = basename($_SERVER['PHP_SELF']);
$currentTab = $_GET['tab'] ?? '';

$navGroups = [
    'Tổng quan' => [
        ['file' => 'index.php', 'label' => 'Dashboard', 'icon' => 'bi-speedometer2'],
    ],
    'Bán hàng & Kho' => [
        ['file' => 'categories.php', 'label' => 'Danh mục & Phong cách', 'icon' => 'bi-tags'],
        ['file' => 'products.php', 'label' => 'Sản phẩm & Tồn kho', 'icon' => 'bi-bag-heart'],
        ['file' => 'orders.php', 'label' => 'Đơn hàng', 'icon' => 'bi-receipt-cutoff'],
        ['file' => 'returns.php', 'label' => 'Đổi trả, Ship & Kho', 'icon' => 'bi-arrow-repeat'],
    ],
    'Khách hàng' => [
        ['file' => 'customers.php', 'label' => 'Khách hàng', 'icon' => 'bi-people'],
        ['file' => 'comments.php', 'label' => 'Bình luận', 'icon' => 'bi-chat-left-text'],
    ],
];
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= isset($pageTitle) ? e($pageTitle) . ' — Quản trị LUMIÈRE' : 'Quản trị LUMIÈRE' ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(base_url('public/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container-fluid p-0">
  <div class="row g-0">
    <aside class="col-lg-2 admin-sidebar p-3 d-flex flex-column">
      <div class="d-flex align-items-center justify-content-between border-bottom border-secondary border-opacity-50 pb-3 mb-3">
        <a href="<?= e(base_url('admin/index.php')) ?>" class="text-white text-decoration-none fw-bold fs-5 d-flex align-items-center gap-2">
          <span>LUMIÈRE</span>
          <span class="badge bg-danger rounded-pill" style="font-size:10px;letter-spacing:0.5px;">ADMIN</span>
        </a>
        <button class="btn btn-sm btn-outline-light d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#adminMenu">
          <i class="bi bi-list"></i>
        </button>
      </div>

      <div class="collapse d-lg-block flex-grow-1" id="adminMenu">
        <?php foreach ($navGroups as $groupLabel => $items): ?>
          <div class="text-uppercase text-secondary fw-bold px-2 mt-3 mb-1" style="font-size:11px;letter-spacing:0.08em;">
            <?= e($groupLabel) ?>
          </div>
          <ul class="nav flex-column gap-1 mb-2">
            <?php foreach ($items as $item): ?>
              <li class="nav-item">
                <a class="nav-link <?= $currentAdmin === $item['file'] ? 'active' : '' ?>" href="<?= e(base_url('admin/' . $item['file'])) ?>">
                  <i class="bi <?= e($item['icon']) ?> me-2"></i><?= e($item['label']) ?>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endforeach; ?>

        <hr class="border-secondary border-opacity-50 my-3">
        <div class="d-grid gap-2">
          <a href="<?= e(base_url('index.php')) ?>" class="btn btn-outline-light btn-sm rounded-pill">
            <i class="bi bi-shop me-1"></i>Xem cửa hàng
          </a>
          <a href="<?= e(base_url('logout.php')) ?>" class="btn btn-outline-danger btn-sm rounded-pill">
            <i class="bi bi-box-arrow-right me-1"></i>Đăng xuất
          </a>
        </div>
      </div>
    </aside>

    <div class="col-lg-10 d-flex flex-column min-vh-100">
      <header class="bg-white border-bottom px-4 py-3 d-flex justify-content-between align-items-center sticky-top">
        <h5 class="mb-0 fw-bold"><?= isset($pageTitle) ? e($pageTitle) : 'Quản trị hệ thống' ?></h5>
        <div class="d-flex align-items-center gap-2 small">
          <span class="text-muted d-none d-sm-inline">Nhân viên:</span>
          <span class="badge bg-dark-subtle text-dark rounded-pill px-3 py-2 fw-semibold">
            <i class="bi bi-person-badge me-1 text-danger"></i><?= e($adminUser['HoTen']) ?>
          </span>
        </div>
      </header>

      <div class="p-4 flex-grow-1">
        <?php foreach ($flashes as $f): ?>
          <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show rounded-3 shadow-sm border-0" role="alert">
            <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
        <?php endforeach; ?>
