<?php
$pageTitle = 'Dashboard Thống kê';
require_once __DIR__ . '/../includes/admin_header.php';
$pdo = getDB();

$tongDoanhThu = (int) $pdo->query("SELECT COALESCE(SUM(TongTien), 0) FROM DON_HANG WHERE TrangThai = 'Hoàn thành'")->fetchColumn();
$doanhThuDuKien = (int) $pdo->query("SELECT COALESCE(SUM(TongTien), 0) FROM DON_HANG WHERE TrangThai != 'Đã hủy'")->fetchColumn();
$tongDon = (int) $pdo->query('SELECT COUNT(*) FROM DON_HANG')->fetchColumn();
$tongKhach = (int) $pdo->query("SELECT COUNT(*) FROM TAI_KHOAN WHERE VaiTro = 'KhachHang'")->fetchColumn();
$tongSP = (int) $pdo->query('SELECT COUNT(*) FROM SAN_PHAM')->fetchColumn();
$doiTraCho = (int) $pdo->query("SELECT COUNT(*) FROM DOI_TRA WHERE TrangThai = 'Chờ duyệt'")->fetchColumn();

// Doanh thu theo ngày
$dailyRows = $pdo->query(
    "SELECT DATE_FORMAT(NgayDat, '%d/%m') AS label, SUM(TongTien) AS rev
     FROM DON_HANG
     WHERE TrangThai != 'Đã hủy'
     GROUP BY DATE(NgayDat), DATE_FORMAT(NgayDat, '%d/%m')
     ORDER BY DATE(NgayDat) ASC
     LIMIT 14"
)->fetchAll();

// Doanh thu theo tháng
$monthlyRows = $pdo->query(
    "SELECT DATE_FORMAT(NgayDat, '%m/%Y') AS label, SUM(TongTien) AS rev
     FROM DON_HANG
     WHERE TrangThai != 'Đã hủy'
     GROUP BY YEAR(NgayDat), MONTH(NgayDat), DATE_FORMAT(NgayDat, '%m/%Y')
     ORDER BY YEAR(NgayDat) ASC, MONTH(NgayDat) ASC
     LIMIT 12"
)->fetchAll();

// Số đơn theo trạng thái
$statusCounts = ['Chờ xác nhận' => 0, 'Đang giao' => 0, 'Hoàn thành' => 0, 'Đã hủy' => 0];
foreach ($pdo->query('SELECT TrangThai, COUNT(*) AS c FROM DON_HANG GROUP BY TrangThai')->fetchAll() as $r) {
    $statusCounts[$r['TrangThai']] = (int) $r['c'];
}

// Top sản phẩm bán chạy
$topProducts = $pdo->query(
    "SELECT s.MaSP, s.TenSP, s.Size, s.Mau, SUM(ct.SoLuong) AS slBan, SUM(ct.SoLuong * ct.DonGia) AS doanhThu
     FROM CT_DON_HANG ct
     JOIN DON_HANG d ON ct.MaDH = d.MaDH
     JOIN SAN_PHAM s ON ct.MaSP = s.MaSP
     WHERE d.TrangThai != 'Đã hủy'
     GROUP BY s.MaSP, s.TenSP, s.Size, s.Mau
     ORDER BY slBan DESC
     LIMIT 5"
)->fetchAll();
?>

<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="card border rounded-4 p-3 shadow-sm">
      <div class="small text-muted text-uppercase fw-semibold">Doanh thu hoàn thành</div>
      <div class="fs-4 fw-black mt-1"><?= format_vnd($tongDoanhThu) ?></div>
      <div class="small text-muted">Dự kiến: <?= format_vnd($doanhThuDuKien) ?></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card border rounded-4 p-3 shadow-sm">
      <div class="small text-muted text-uppercase fw-semibold">Tổng đơn hàng</div>
      <div class="fs-4 fw-black mt-1"><?= $tongDon ?></div>
      <div class="small text-muted"><?= $tongSP ?> biến thể sản phẩm</div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card border rounded-4 p-3 shadow-sm">
      <div class="small text-muted text-uppercase fw-semibold">Khách hàng</div>
      <div class="fs-4 fw-black mt-1"><?= $tongKhach ?></div>
      <div class="small text-muted">Tài khoản đăng ký</div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card border rounded-4 p-3 shadow-sm">
      <div class="small text-muted text-uppercase fw-semibold">Đổi trả chờ duyệt</div>
      <div class="fs-4 fw-black text-danger mt-1"><?= $doiTraCho ?></div>
      <div class="small text-muted"><a href="<?= e(base_url('admin/returns.php')) ?>" class="text-decoration-none">Xem yêu cầu →</a></div>
    </div>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-lg-8">
    <div class="card border rounded-4 p-4 shadow-sm h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0">Biểu đồ doanh thu</h6>
        <div class="btn-group btn-group-sm">
          <button type="button" class="btn btn-dark" id="btnDay" onclick="switchChart('day')">Theo ngày</button>
          <button type="button" class="btn btn-outline-dark" id="btnMonth" onclick="switchChart('month')">Theo tháng</button>
        </div>
      </div>
      <div style="position:relative; height:260px;">
        <canvas id="revenueChart"></canvas>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card border rounded-4 p-4 shadow-sm h-100">
      <h6 class="fw-bold mb-3">Đơn hàng theo trạng thái</h6>
      <div style="position:relative; height:260px;">
        <canvas id="statusChart"></canvas>
      </div>
    </div>
  </div>
</div>

<div class="card border rounded-4 p-4 shadow-sm">
  <h6 class="fw-bold mb-3">Top 5 sản phẩm bán chạy</h6>
  <?php if (empty($topProducts)): ?>
    <p class="small text-muted mb-0">Chưa có dữ liệu bán hàng.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-sm align-middle mb-0 small">
        <thead class="table-light">
          <tr>
            <th>#</th>
            <th>Sản phẩm</th>
            <th>Số lượng bán</th>
            <th class="text-end">Doanh thu</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($topProducts as $idx => $tp): ?>
            <tr>
              <td class="fw-bold text-danger"><?= $idx + 1 ?></td>
              <td class="fw-semibold"><?= e($tp['TenSP']) ?> (<?= e($tp['Size']) ?>/<?= e($tp['Mau']) ?>)</td>
              <td><?= (int) $tp['slBan'] ?></td>
              <td class="text-end fw-bold"><?= format_vnd($tp['doanhThu']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const dailyData = <?= json_encode($dailyRows) ?>;
const monthlyData = <?= json_encode($monthlyRows) ?>;
const statusLabels = <?= json_encode(array_keys($statusCounts)) ?>;
const statusValues = <?= json_encode(array_values($statusCounts)) ?>;

const revCtx = document.getElementById('revenueChart').getContext('2d');
let revChart = new Chart(revCtx, {
  type: 'bar',
  data: {
    labels: dailyData.map(r => r.label),
    datasets: [{
      label: 'Doanh thu (VNĐ)',
      data: dailyData.map(r => Number(r.rev)),
      backgroundColor: '#e11d48',
      borderRadius: 6,
      maxBarThickness: 56
    }]
  },
  options: { responsive: true, maintainAspectRatio: false, animation: false, scales: { y: { beginAtZero: true } } }
});

function switchChart(mode) {
  const src = mode === 'day' ? dailyData : monthlyData;
  revChart.data.labels = src.map(r => r.label);
  revChart.data.datasets[0].data = src.map(r => Number(r.rev));
  revChart.update();
  document.getElementById('btnDay').className = mode === 'day' ? 'btn btn-dark' : 'btn btn-outline-dark';
  document.getElementById('btnMonth').className = mode === 'month' ? 'btn btn-dark' : 'btn btn-outline-dark';
}

new Chart(document.getElementById('statusChart').getContext('2d'), {
  type: 'doughnut',
  data: {
    labels: statusLabels,
    datasets: [{
      data: statusValues,
      backgroundColor: ['#f59e0b', '#0284c7', '#10b981', '#e11d48']
    }]
  },
  options: { responsive: true, maintainAspectRatio: false, animation: false, plugins: { legend: { position: 'bottom' } } }
});
</script>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
