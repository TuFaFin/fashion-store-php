<?php
require_once __DIR__ . '/app.php';

/**
 * Tạo đơn hàng từ giỏ hàng trong một MySQL Transaction:
 * - Kiểm tra giỏ không rỗng (BR02)
 * - Kiểm tra & trừ tồn kho nguyên tử (BR03)
 * - Tạo DON_HANG + CT_DON_HANG, xóa CT_GIO_HANG
 * - Gửi email xác nhận giả lập (BR12)
 */
function place_order_from_cart(array $user, string $tenNguoiNhan, string $diaChi, string $sdt, string $hinhThucTT): int
{
    $pdo = getDB();
    $maGH = ensure_user_cart((int) $user['MaTK']);

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'SELECT ct.*, s.TenSP, s.Gia, s.SoLuong AS TonKho
             FROM CT_GIO_HANG ct
             JOIN SAN_PHAM s ON ct.MaSP = s.MaSP
             WHERE ct.MaGH = ?
             FOR UPDATE'
        );
        $stmt->execute([$maGH]);
        $items = $stmt->fetchAll();

        // BR02
        if (empty($items)) {
            throw new RuntimeException('Giỏ hàng phải có ít nhất 1 sản phẩm mới được thanh toán (BR02).');
        }

        $tongTien = 0;
        foreach ($items as $it) {
            $qty = (int) $it['SoLuong'];
            if ($qty <= 0) {
                throw new RuntimeException('Số lượng sản phẩm không hợp lệ.');
            }
            // BR03: Trừ kho an toàn với điều kiện SoLuong >= qty
            $upd = $pdo->prepare('UPDATE SAN_PHAM SET SoLuong = SoLuong - ? WHERE MaSP = ? AND SoLuong >= ?');
            $upd->execute([$qty, $it['MaSP'], $qty]);
            if ($upd->rowCount() === 0) {
                throw new RuntimeException(
                    'Sản phẩm "' . $it['TenSP'] . '" (' . $it['Size'] . '/' . $it['Mau'] . ') chỉ còn ' . (int) $it['TonKho'] . ' trong kho (BR03).'
                );
            }
            $tongTien += (int) $it['Gia'] * $qty;
        }

        $insOrder = $pdo->prepare(
            "INSERT INTO DON_HANG (MaTK, TenNguoiNhan, DiaChi, SDT, HinhThucTT, TrangThai, TongTien)
             VALUES (?, ?, ?, ?, ?, 'Chờ xác nhận', ?)"
        );
        $insOrder->execute([$user['MaTK'], $tenNguoiNhan, $diaChi, $sdt, $hinhThucTT, $tongTien]);
        $maDH = (int) $pdo->lastInsertId();

        $insDetail = $pdo->prepare('INSERT INTO CT_DON_HANG (MaDH, MaSP, SoLuong, DonGia) VALUES (?, ?, ?, ?)');
        foreach ($items as $it) {
            $insDetail->execute([$maDH, $it['MaSP'], $it['SoLuong'], $it['Gia']]);
        }

        $pdo->prepare('DELETE FROM CT_GIO_HANG WHERE MaGH = ?')->execute([$maGH]);
        $pdo->commit();

        // BR12: Gửi mail xác nhận đơn hàng
        $lines = array_map(
            fn($i) => '- ' . $i['TenSP'] . ' (' . $i['Size'] . '/' . $i['Mau'] . ') x' . $i['SoLuong'] . ': ' . format_vnd($i['Gia'] * $i['SoLuong']),
            $items
        );
        $body = "Xin chào {$user['HoTen']},\n\n"
            . "Đơn hàng #$maDH của bạn đã được tạo thành công.\n"
            . "Hình thức thanh toán: $hinhThucTT\n"
            . "Người nhận: $tenNguoiNhan - $sdt\n"
            . "Địa chỉ: $diaChi\n\n"
            . "Chi tiết:\n" . implode("\n", $lines) . "\n\n"
            . "Tổng tiền: " . format_vnd($tongTien);
        send_simulated_mail($user['Email'], "[LUMIÈRE] Xác nhận đơn hàng #$maDH", $body);

        return $maDH;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
