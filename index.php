<?php
require_once __DIR__ . '/config/app.php';
$pdo = getDB();

$categories = $pdo->query(
    'SELECT l.*, COUNT(s.MaSP) AS soSP, MIN(s.HinhAnh) AS thumb
     FROM LOAI_SP l
     LEFT JOIN SAN_PHAM s ON l.MaLoai = s.MaLoai
     GROUP BY l.MaLoai
     ORDER BY l.MaLoai ASC'
)->fetchAll();

$styles = $pdo->query(
    'SELECT p.*, COUNT(s.MaSP) AS soSP
     FROM PHONG_CACH p
     LEFT JOIN SAN_PHAM s ON p.MaPC = s.MaPC
     GROUP BY p.MaPC
     ORDER BY p.MaPC ASC'
)->fetchAll();

$latestProducts = $pdo->query(
    'SELECT s.*, l.TenLoai, p.TenPC
     FROM SAN_PHAM s
     JOIN LOAI_SP l ON s.MaLoai = l.MaLoai
     JOIN PHONG_CACH p ON s.MaPC = p.MaPC
     ORDER BY s.MaSP DESC
     LIMIT 8'
)->fetchAll();

$pageTitle = 'Trang chủ';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Banner Editorial -->
<section class="hero-editorial text-white d-flex align-items-center">
  <img src="<?= e(base_url('public/images/hero-banner.jpg')) ?>" alt="LUMIERE Fashion Collection 2026" class="hero-editorial-bg">
  <div class="hero-editorial-overlay"></div>
  <div class="container position-relative py-5">
    <div class="row">
      <div class="col-lg-6">
        <span class="badge bg-white bg-opacity-10 border border-white border-opacity-25 text-white px-3 py-2 rounded-pill mb-3" style="letter-spacing:1.2px;font-size:11px;">
          NEW ARRIVAL · THU ĐÔNG 2026
        </span>
        <h1 class="display-4 fw-black mb-3 lh-sm">
          Tối giản.<br><span class="font-editorial fst-italic fw-normal text-white-50">Tinh tế mỗi ngày.</span>
        </h1>
        <p class="text-white text-opacity-75 mb-4 pe-lg-4">
          Bộ sưu tập áo thun compact cotton, sơ mi oxford, denim và blazer chọn lọc kỹ lưỡng — đường cắt chuẩn mực, dễ phối cho mọi khoảnh khắc.
        </p>
        <div class="d-flex flex-wrap gap-2">
          <a href="<?= e(base_url('products.php')) ?>" class="btn btn-accent px-4 py-2 fw-semibold">
            Mua sắm ngay <i class="bi bi-arrow-right ms-1"></i>
          </a>
          <a href="<?= e(base_url('products.php?maPC=1')) ?>" class="btn btn-outline-light rounded-pill px-4 py-2 fw-semibold">
            Bộ sưu tập Tối giản
          </a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Trust Strip -->
<section class="border-bottom bg-light">
  <div class="container py-3">
    <div class="row g-3 text-center text-md-start small">
      <div class="col-6 col-lg-3 d-flex align-items-center justify-content-center justify-content-lg-start gap-2">
        <i class="bi bi-truck fs-5 text-danger"></i>
        <div><strong>Freeship toàn quốc</strong><div class="text-muted" style="font-size:12px;">Cho mọi đơn hàng hôm nay</div></div>
      </div>
      <div class="col-6 col-lg-3 d-flex align-items-center justify-content-center justify-content-lg-start gap-2">
        <i class="bi bi-arrow-repeat fs-5 text-danger"></i>
        <div><strong>Đổi trả 7 ngày</strong><div class="text-muted" style="font-size:12px;">Hỗ trợ đổi size/màu nhanh chóng</div></div>
      </div>
      <div class="col-6 col-lg-3 d-flex align-items-center justify-content-center justify-content-lg-start gap-2">
        <i class="bi bi-shield-check fs-5 text-danger"></i>
        <div><strong>Thanh toán an toàn</strong><div class="text-muted" style="font-size:12px;">Hỗ trợ COD và Online tiện lợi</div></div>
      </div>
      <div class="col-6 col-lg-3 d-flex align-items-center justify-content-center justify-content-lg-start gap-2">
        <i class="bi bi-award fs-5 text-danger"></i>
        <div><strong>Chất liệu tuyển chọn</strong><div class="text-muted" style="font-size:12px;">Hoàn thiện tỉ mỉ từng đường may</div></div>
      </div>
    </div>
  </div>
</section>

<!-- Danh mục nổi bật -->
<section class="container pt-5">
  <div class="d-flex justify-content-between align-items-end mb-4">
    <div>
      <div class="small text-uppercase text-danger fw-bold" style="letter-spacing:1px;">Danh mục</div>
      <h4 class="fw-black mb-0">Khám phá theo loại trang phục</h4>
    </div>
    <a href="<?= e(base_url('products.php')) ?>" class="text-dark text-decoration-none small fw-semibold text-nowrap">
      Xem tất cả <i class="bi bi-arrow-right"></i>
    </a>
  </div>

  <div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3">
    <?php foreach ($categories as $cat): ?>
      <div class="col">
        <a href="<?= e(base_url('products.php?maLoai=' . $cat['MaLoai'])) ?>" class="text-decoration-none text-dark">
          <div class="category-tile h-100">
            <div class="category-tile-img">
              <img src="<?= e(base_url($cat['thumb'] ?: 'public/images/sp-1.jpg')) ?>" alt="<?= e($cat['TenLoai']) ?>">
            </div>
            <div class="p-3 d-flex justify-content-between align-items-center bg-white">
              <span class="fw-bold small"><?= e($cat['TenLoai']) ?></span>
              <span class="badge bg-light text-muted border rounded-pill"><?= (int) $cat['soSP'] ?> mẫu</span>
            </div>
          </div>
        </a>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- Sản phẩm mới nhất -->
<section class="container py-5">
  <div class="d-flex justify-content-between align-items-end mb-4">
    <div>
      <div class="small text-uppercase text-danger fw-bold" style="letter-spacing:1px;">Hàng mới về</div>
      <h4 class="fw-black mb-0">Sản phẩm nổi bật mới nhất</h4>
    </div>
    <a href="<?= e(base_url('products.php')) ?>" class="btn btn-outline-dark btn-sm rounded-pill px-3">Xem toàn bộ kho</a>
  </div>

  <div class="row g-3 g-md-4">
    <?php foreach ($latestProducts as $sp): ?>
      <div class="col-6 col-md-4 col-lg-3">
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
</section>

<!-- Khám phá theo Phong cách -->
<section class="container pb-5">
  <div class="bg-dark text-white rounded-4 p-4 p-lg-5">
    <div class="row align-items-center g-4">
      <div class="col-lg-4">
        <div class="small text-uppercase text-danger fw-bold mb-2" style="letter-spacing:1px;">Style Edit</div>
        <h3 class="fw-black mb-2">Chọn phong cách riêng của bạn</h3>
        <p class="small text-white-50 mb-0">Lọc nhanh các thiết kế được phân loại theo gu ăn mặc thường ngày, công sở hay thể thao năng động.</p>
      </div>
      <div class="col-lg-8">
        <div class="row g-3">
          <?php foreach ($styles as $idx => $st): ?>
            <div class="col-6 col-md-3">
              <a href="<?= e(base_url('products.php?maPC=' . $st['MaPC'])) ?>" class="text-decoration-none">
                <div class="p-3 rounded-4 border <?= $idx === 0 ? 'border-danger bg-danger bg-opacity-10' : 'border-secondary bg-black bg-opacity-25' ?> text-white h-100">
                  <div class="small text-white-50">Phong cách</div>
                  <div class="fw-bold fs-6 mt-1"><?= e($st['TenPC']) ?></div>
                  <div class="small text-danger fw-semibold mt-2"><?= (int) $st['soSP'] ?> mẫu →</div>
                </div>
              </a>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
