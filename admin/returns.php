<?php
require_once __DIR__ . '/../config/app.php';
$adminUser = require_admin();
$pdo = getDB();

$tab = $_GET['tab'] ?? 'returns';
if (!in_array($tab, ['returns', 'shipping', 'warehouse'], true)) {
    $tab = 'returns';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $maDT = (int) ($_POST['MaDT'] ?? 0);

    try {
        if ($action === 'decision') {
            $decision = $_POST['TrangThai'] === 'Từ chối' ? 'Từ chối' : 'Đã duyệt';
            $stmt = $pdo->prepare(
                'SELECT dt.*, s.TenSP, t.HoTen, t.Email
                 FROM DOI_TRA dt
                 JOIN DON_HANG d ON dt.MaDH = d.MaDH
                 JOIN TAI_KHOAN t ON d.MaTK = t.MaTK
                 JOIN SAN_PHAM s ON dt.MaSP = s.MaSP
                 WHERE dt.MaDT = ?'
            );
            $stmt->execute([$maDT]);
            $dt = $stmt->fetch();
            if (!$dt || $dt['TrangThai'] !== 'Chờ duyệt') {
                throw new RuntimeException('Yêu cầu không hợp lệ hoặc đã được duyệt trước đó.');
            }
            $pdo->prepare('UPDATE DOI_TRA SET TrangThai = ? WHERE MaDT = ?')->execute([$decision, $maDT]);
            if ($decision === 'Từ chối') {
                send_simulated_mail(
                    $dt['Email'],
                    "[LUMIÈRE] Kết quả yêu cầu đổi trả #$maDT - Từ chối",
                    "Xin chào {$dt['HoTen']},\n\nYêu cầu đổi trả #$maDT cho sản phẩm \"{$dt['TenSP']}\" đã bị từ chối."
                );
            }
            set_flash('success', "Đã cập nhật yêu cầu đổi trả #$maDT sang \"$decision\".");
            redirect('admin/returns.php?tab=returns');
        } elseif ($action === 'pickup_ship') {
            $donViVC = trim($_POST['DonViVC'] ?? 'Giao Hàng Nhanh');
            $maVanDon = trim($_POST['MaVanDon'] ?? '') ?: ('VD' . substr((string) time(), -6));
            $chk = $pdo->prepare('SELECT TrangThai FROM DOI_TRA WHERE MaDT = ?');
            $chk->execute([$maDT]);
            if ($chk->fetchColumn() !== 'Đã duyệt') {
                throw new RuntimeException('Chỉ lập phiếu lấy hàng cho yêu cầu đã duyệt.');
            }
            $pdo->prepare(
                "INSERT INTO PHIEU_SHIP (MaDT, LoaiShip, DonViVC, MaVanDon, TrangThai)
                 VALUES (?, 'Lấy hàng hoàn', ?, ?, 'Chờ lấy')"
            )->execute([$maDT, $donViVC, $maVanDon]);
            set_flash('success', "Đã lập phiếu ship Lấy hàng hoàn ($maVanDon) cho yêu cầu #$maDT.");
            redirect('admin/returns.php?tab=returns');
        } elseif ($action === 'warehouse_inspect') {
            $tinhTrang = $_POST['tinhTrang'] === 'HuHong' ? 'HuHong' : 'NguyenVen';
            $ghiChu = trim($_POST['GhiChu'] ?? '');
            $donViVC = trim($_POST['DonViVC'] ?? 'Giao Hàng Nhanh');

            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                'SELECT dt.*, s.TenSP, s.Gia, s.SoLuong AS TonKho, t.HoTen, t.Email,
                        (SELECT ct.DonGia FROM CT_DON_HANG ct WHERE ct.MaDH = dt.MaDH AND ct.MaSP = dt.MaSP LIMIT 1) AS DonGiaMua
                 FROM DOI_TRA dt
                 JOIN DON_HANG d ON dt.MaDH = d.MaDH
                 JOIN TAI_KHOAN t ON d.MaTK = t.MaTK
                 JOIN SAN_PHAM s ON dt.MaSP = s.MaSP
                 WHERE dt.MaDT = ? FOR UPDATE'
            );
            $stmt->execute([$maDT]);
            $dt = $stmt->fetch();
            if (!$dt || $dt['TrangThai'] !== 'Đã duyệt') {
                throw new RuntimeException('Chỉ lập phiếu kho cho yêu cầu ở trạng thái "Đã duyệt".');
            }

            $qty = (int) $dt['SoLuong'];

            if ($tinhTrang === 'NguyenVen') {
                $pdo->prepare(
                    "INSERT INTO PHIEU_KHO (MaDT, MaTK, LoaiPhieu, SoLuong, GhiChu)
                     VALUES (?, ?, 'Nhập lại kho', ?, ?)"
                )->execute([$maDT, $adminUser['MaTK'], $qty, $ghiChu ?: 'Hàng nguyên vẹn, nhập lại kho.']);

                $pdo->prepare('UPDATE SAN_PHAM SET SoLuong = SoLuong + ? WHERE MaSP = ?')
                    ->execute([$qty, $dt['MaSP']]);
            } else {
                $pdo->prepare(
                    "INSERT INTO PHIEU_KHO (MaDT, MaTK, LoaiPhieu, SoLuong, GhiChu)
                     VALUES (?, ?, 'Hàng hư hỏng', ?, ?)"
                )->execute([$maDT, $adminUser['MaTK'], $qty, $ghiChu ?: 'Ghi nhận hàng hoàn hư hỏng.']);

                $pdo->prepare(
                    "INSERT INTO PHIEU_KHO (MaDT, MaTK, LoaiPhieu, SoLuong, GhiChu)
                     VALUES (?, ?, 'Hủy', ?, ?)"
                )->execute([$maDT, $adminUser['MaTK'], $qty, 'Hủy hàng hư hỏng, ghi nhận hao hụt (không cộng tồn kho).']);
            }

            $donGia = (int) ($dt['DonGiaMua'] ?: $dt['Gia']);
            $refundAmount = $donGia * $qty;
            $finalSoTienHoan = 0;
            $finalHinhThuc = $dt['HinhThuc'];
            $note = '';

            if ($dt['HinhThuc'] === 'Đổi hàng') {
                $upd = $pdo->prepare('UPDATE SAN_PHAM SET SoLuong = SoLuong - ? WHERE MaSP = ? AND SoLuong >= ?');
                $upd->execute([$qty, $dt['MaSP'], $qty]);
                if ($upd->rowCount() > 0) {
                    $code = 'EX' . substr((string) time(), -6);
                    $pdo->prepare(
                        "INSERT INTO PHIEU_SHIP (MaDT, LoaiShip, DonViVC, MaVanDon, TrangThai)
                         VALUES (?, 'Giao hàng đổi', ?, ?, 'Chờ lấy')"
                    )->execute([$maDT, $donViVC, $code]);
                    $note = "Đã trừ kho và lập phiếu ship Giao hàng đổi ($code) (BR11).";
                } else {
                    $finalHinhThuc = 'Hoàn tiền';
                    $finalSoTienHoan = $refundAmount;
                    $note = 'Kho hết hàng đổi, tự động chuyển sang Hoàn tiền ' . format_vnd($refundAmount) . ' (BR11).';
                }
            } else {
                $finalSoTienHoan = $refundAmount;
                $note = 'Hoàn tiền ' . format_vnd($refundAmount) . ' cho khách hàng.';
            }

            $pdo->prepare("UPDATE DOI_TRA SET HinhThuc = ?, SoTienHoan = ?, TrangThai = 'Hoàn tất' WHERE MaDT = ?")
                ->execute([$finalHinhThuc, $finalSoTienHoan, $maDT]);

            $pdo->commit();

            send_simulated_mail(
                $dt['Email'],
                "[LUMIÈRE] Kết quả đổi trả #$maDT - Hoàn tất",
                "Xin chào {$dt['HoTen']},\n\nYêu cầu đổi trả #$maDT cho \"{$dt['TenSP']}\" đã Hoàn tất.\nHình thức: $finalHinhThuc\n$note"
            );

            set_flash('success', "Xử lý kho & hoàn tất đổi trả #$maDT thành công! $note");
            redirect('admin/returns.php?tab=returns');
        } elseif ($action === 'update_ship') {
            $maPS = (int) ($_POST['MaPS'] ?? 0);
            $st = $_POST['TrangThai'] ?? 'Chờ lấy';
            if (in_array($st, ['Chờ lấy', 'Đang vận chuyển', 'Hoàn tất'], true)) {
                $pdo->prepare('UPDATE PHIEU_SHIP SET TrangThai = ? WHERE MaPS = ?')->execute([$st, $maPS]);
                set_flash('success', "Đã cập nhật phiếu ship #$maPS sang \"$st\".");
            }
            redirect('admin/returns.php?tab=shipping');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('danger', $e->getMessage());
        redirect('admin/returns.php?tab=' . $tab);
    }
}

// Dữ liệu cho cả 3 tab
$stFilter = trim($_GET['trangThai'] ?? '');
$whereSql = $stFilter !== '' ? 'WHERE dt.TrangThai = ?' : '';
$stmt = $pdo->prepare(
    "SELECT dt.*, s.TenSP, s.Size, s.Mau, s.SoLuong AS TonKho, t.HoTen, t.Email
     FROM DOI_TRA dt
     JOIN DON_HANG d ON dt.MaDH = d.MaDH
     JOIN TAI_KHOAN t ON d.MaTK = t.MaTK
     JOIN SAN_PHAM s ON dt.MaSP = s.MaSP
     $whereSql
     ORDER BY dt.NgayYeuCau DESC"
);
$stmt->execute($stFilter !== '' ? [$stFilter] : []);
$returns = $stmt->fetchAll();

$ships = $pdo->query(
    'SELECT ps.*, dt.MaDH, s.TenSP
     FROM PHIEU_SHIP ps
     JOIN DOI_TRA dt ON ps.MaDT = dt.MaDT
     JOIN SAN_PHAM s ON dt.MaSP = s.MaSP
     ORDER BY ps.NgayShip DESC'
)->fetchAll();

$slips = $pdo->query(
    'SELECT pk.*, t.HoTen AS TenNV, s.TenSP, s.Size, s.Mau
     FROM PHIEU_KHO pk
     JOIN TAI_KHOAN t ON pk.MaTK = t.MaTK
     JOIN DOI_TRA dt ON pk.MaDT = dt.MaDT
     JOIN SAN_PHAM s ON dt.MaSP = s.MaSP
     ORDER BY pk.NgayLap DESC'
)->fetchAll();

$pageTitle = 'Quản lý Đổi trả, Ship & Kho';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<!-- Thanh Tab gọn -->
<ul class="nav nav-pills gap-2 mb-4">
  <li class="nav-item">
    <a class="nav-link rounded-pill <?= $tab === 'returns' ? 'bg-dark text-white' : 'bg-white border text-dark' ?>" href="<?= e(base_url('admin/returns.php?tab=returns')) ?>">
      <i class="bi bi-arrow-repeat me-1"></i>Yêu cầu Đổi trả (<?= count($returns) ?>)
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link rounded-pill <?= $tab === 'shipping' ? 'bg-dark text-white' : 'bg-white border text-dark' ?>" href="<?= e(base_url('admin/returns.php?tab=shipping')) ?>">
      <i class="bi bi-truck me-1"></i>Phiếu ship (<?= count($ships) ?>)
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link rounded-pill <?= $tab === 'warehouse' ? 'bg-dark text-white' : 'bg-white border text-dark' ?>" href="<?= e(base_url('admin/returns.php?tab=warehouse')) ?>">
      <i class="bi bi-box-seam me-1"></i>Phiếu kho (<?= count($slips) ?>)
    </a>
  </li>
</ul>

<?php if ($tab === 'returns'): ?>
  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <p class="small text-muted mb-0">Quy trình: Duyệt yêu cầu → Lập phiếu lấy hàng hoàn → Kiểm tra kho &amp; Hoàn tất (BR10, BR11).</p>
    <form method="get">
      <input type="hidden" name="tab" value="returns">
      <select name="trangThai" class="form-select form-select-sm rounded-pill" onchange="this.form.submit()">
        <option value="">Tất cả trạng thái</option>
        <?php foreach (['Chờ duyệt', 'Đã duyệt', 'Từ chối', 'Hoàn tất'] as $st): ?>
          <option value="<?= e($st) ?>" <?= $stFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>

  <div class="vstack gap-3">
    <?php if (empty($returns)): ?>
      <div class="card border rounded-4 p-5 text-center text-muted small">Chưa có yêu cầu đổi trả nào.</div>
    <?php endif; ?>
    <?php foreach ($returns as $r): ?>
      <div class="card border rounded-4 p-4 shadow-sm">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
          <div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <strong>Yêu cầu #<?= (int) $r['MaDT'] ?></strong>
              <span class="badge rounded-pill <?= status_badge_class($r['TrangThai']) ?>"><?= e($r['TrangThai']) ?></span>
              <span class="badge bg-light text-dark border"><?= e($r['HinhThuc']) ?></span>
              <span class="small text-muted">Đơn #<?= (int) $r['MaDH'] ?> · <?= format_dt($r['NgayYeuCau']) ?></span>
            </div>
            <div class="fw-semibold mt-2"><?= e($r['TenSP']) ?> (<?= e($r['Size']) ?>/<?= e($r['Mau']) ?>) · SL: <?= (int) $r['SoLuong'] ?></div>
            <div class="small text-muted">Khách: <?= e($r['HoTen']) ?> (<?= e($r['Email']) ?>) · Lý do: <em><?= e($r['LyDo']) ?></em></div>
            <?php if ((int) $r['SoTienHoan'] > 0): ?>
              <div class="small text-success fw-bold mt-1">Số tiền hoàn: <?= format_vnd($r['SoTienHoan']) ?></div>
            <?php endif; ?>
          </div>

          <div class="d-flex flex-wrap gap-2">
            <?php if ($r['TrangThai'] === 'Chờ duyệt'): ?>
              <form method="post" class="d-inline">
                <input type="hidden" name="action" value="decision">
                <input type="hidden" name="MaDT" value="<?= (int) $r['MaDT'] ?>">
                <input type="hidden" name="TrangThai" value="Đã duyệt">
                <button type="submit" class="btn btn-success btn-sm rounded-pill px-3">Duyệt</button>
              </form>
              <form method="post" class="d-inline" onsubmit="return confirm('Từ chối yêu cầu này?');">
                <input type="hidden" name="action" value="decision">
                <input type="hidden" name="MaDT" value="<?= (int) $r['MaDT'] ?>">
                <input type="hidden" name="TrangThai" value="Từ chối">
                <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">Từ chối</button>
              </form>
            <?php elseif ($r['TrangThai'] === 'Đã duyệt'): ?>
              <button type="button" class="btn btn-outline-dark btn-sm rounded-pill px-3"
                onclick="openShipModal(<?= (int) $r['MaDT'] ?>)">Lập phiếu lấy hàng</button>
              <button type="button" class="btn btn-brand btn-sm px-3"
                onclick="openInspectModal(<?= (int) $r['MaDT'] ?>, <?= htmlspecialchars(json_encode($r['HinhThuc']), ENT_QUOTES) ?>, <?= (int) $r['TonKho'] ?>)">
                Kiểm tra kho &amp; Hoàn tất
              </button>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

<?php elseif ($tab === 'shipping'): ?>
  <div class="card border rounded-4 overflow-hidden shadow-sm">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0 small">
        <thead class="table-light">
          <tr>
            <th>Mã PS</th>
            <th>Đổi trả / Sản phẩm</th>
            <th>Loại ship</th>
            <th>Đơn vị VC / Mã vận đơn</th>
            <th>Ngày lập</th>
            <th>Trạng thái</th>
            <th class="text-end">Cập nhật</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($ships)): ?>
            <tr><td colspan="7" class="text-center text-muted py-4">Chưa có phiếu ship nào.</td></tr>
          <?php endif; ?>
          <?php foreach ($ships as $s): ?>
            <tr>
              <td class="fw-bold">#<?= (int) $s['MaPS'] ?></td>
              <td><strong>Đổi trả #<?= (int) $s['MaDT'] ?> (Đơn #<?= (int) $s['MaDH'] ?>)</strong><div class="text-muted"><?= e($s['TenSP']) ?></div></td>
              <td><?= e($s['LoaiShip']) ?></td>
              <td><strong><?= e($s['DonViVC']) ?></strong><div><code><?= e($s['MaVanDon']) ?></code></div></td>
              <td class="text-muted"><?= format_dt($s['NgayShip']) ?></td>
              <td><span class="badge rounded-pill <?= status_badge_class($s['TrangThai']) ?>"><?= e($s['TrangThai']) ?></span></td>
              <td class="text-end">
                <form method="post" class="d-inline">
                  <input type="hidden" name="action" value="update_ship">
                  <input type="hidden" name="MaPS" value="<?= (int) $s['MaPS'] ?>">
                  <select name="TrangThai" class="form-select form-select-sm d-inline-block" style="width:auto;" onchange="this.form.submit()">
                    <?php foreach (['Chờ lấy', 'Đang vận chuyển', 'Hoàn tất'] as $opt): ?>
                      <option value="<?= e($opt) ?>" <?= $s['TrangThai'] === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                    <?php endforeach; ?>
                  </select>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php else: ?>
  <div class="card border rounded-4 overflow-hidden shadow-sm">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0 small">
        <thead class="table-light">
          <tr>
            <th>Mã PK</th>
            <th>Đổi trả / Sản phẩm</th>
            <th>Loại phiếu</th>
            <th>Số lượng</th>
            <th>Nhân viên lập</th>
            <th>Ngày lập</th>
            <th>Ghi chú</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($slips)): ?>
            <tr><td colspan="7" class="text-center text-muted py-4">Chưa có phiếu kho nào. Hãy kiểm tra hàng hoàn tại tab Yêu cầu Đổi trả.</td></tr>
          <?php endif; ?>
          <?php foreach ($slips as $pk): ?>
            <tr>
              <td class="fw-bold">#<?= (int) $pk['MaPK'] ?></td>
              <td><strong>Đổi trả #<?= (int) $pk['MaDT'] ?></strong><div class="text-muted"><?= e($pk['TenSP']) ?> (<?= e($pk['Size']) ?>/<?= e($pk['Mau']) ?>)</div></td>
              <td><span class="badge rounded-pill <?= status_badge_class($pk['LoaiPhieu']) ?>"><?= e($pk['LoaiPhieu']) ?></span></td>
              <td class="fw-bold"><?= (int) $pk['SoLuong'] ?></td>
              <td><?= e($pk['TenNV']) ?></td>
              <td class="text-muted"><?= format_dt($pk['NgayLap']) ?></td>
              <td class="text-muted"><?= e($pk['GhiChu'] ?: '—') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<!-- Modals -->
<div class="modal fade" id="shipModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content rounded-4">
      <input type="hidden" name="action" value="pickup_ship">
      <input type="hidden" name="MaDT" id="shipMaDT">
      <div class="modal-header"><h6 class="modal-title fw-bold">Lập phiếu ship Lấy hàng hoàn</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body vstack gap-3">
        <div><label class="form-label small fw-semibold">Đơn vị vận chuyển</label><input type="text" name="DonViVC" value="Giao Hàng Nhanh" class="form-control" required></div>
        <div><label class="form-label small fw-semibold">Mã vận đơn (để trống tự sinh)</label><input type="text" name="MaVanDon" class="form-control"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill" data-bs-dismiss="modal">Hủy</button>
        <button type="submit" class="btn btn-brand btn-sm px-4">Tạo phiếu ship</button>
      </div>
    </form>
  </div>
</div>

<div class="modal fade" id="inspectModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content rounded-4">
      <input type="hidden" name="action" value="warehouse_inspect">
      <input type="hidden" name="MaDT" id="inspectMaDT">
      <div class="modal-header"><h6 class="modal-title fw-bold">Kiểm tra kho &amp; Hoàn tất (BR10, BR11)</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body vstack gap-3">
        <div class="alert alert-light border small mb-0" id="inspectInfo"></div>
        <div>
          <label class="form-label small fw-semibold">Tình trạng hàng hoàn (BR10)</label>
          <select name="tinhTrang" class="form-select">
            <option value="NguyenVen">Nguyên vẹn → Nhập lại kho (+ tồn kho)</option>
            <option value="HuHong">Hư hỏng → Phiếu Hàng hư hỏng + Phiếu Hủy (Không + kho)</option>
          </select>
        </div>
        <div><label class="form-label small fw-semibold">Đơn vị VC (nếu giao hàng đổi - BR11)</label><input type="text" name="DonViVC" value="Giao Hàng Nhanh" class="form-control"></div>
        <div><label class="form-label small fw-semibold">Ghi chú kiểm kho</label><textarea name="GhiChu" rows="2" class="form-control"></textarea></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill" data-bs-dismiss="modal">Hủy</button>
        <button type="submit" class="btn btn-brand btn-sm px-4">Lập phiếu &amp; Hoàn tất</button>
      </div>
    </form>
  </div>
</div>

<script>
function openShipModal(maDT) {
  document.getElementById('shipMaDT').value = maDT;
  new bootstrap.Modal(document.getElementById('shipModal')).show();
}
function openInspectModal(maDT, hinhThuc, tonKho) {
  document.getElementById('inspectMaDT').value = maDT;
  document.getElementById('inspectInfo').innerHTML = 'Hình thức: <strong>' + hinhThuc + '</strong> · Tồn kho hiện tại: <strong>' + tonKho + '</strong>';
  new bootstrap.Modal(document.getElementById('inspectModal')).show();
}
</script>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
