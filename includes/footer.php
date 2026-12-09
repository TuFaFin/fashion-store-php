</main>

<footer class="bg-dark text-white-50 py-5 mt-5">
  <div class="container">
    <div class="row g-4 small">
      <div class="col-lg-4">
        <div class="d-flex align-items-center gap-1 fw-bold fs-5 text-white mb-2">
          <span>LUMIÈRE</span>
          <span class="rounded-circle bg-danger d-inline-block" style="width:7px;height:7px;"></span>
        </div>
        <p class="mb-3">Thương hiệu thời trang bán lẻ trực tuyến hướng đến sự tối giản, chỉn chu trong từng đường cắt và chất liệu bền vững cho phong cách hằng ngày.</p>
        <div class="d-flex gap-3 fs-5 text-white">
          <i class="bi bi-facebook"></i>
          <i class="bi bi-instagram"></i>
          <i class="bi bi-tiktok"></i>
        </div>
      </div>
      <div class="col-6 col-lg-2">
        <h6 class="fw-bold text-white mb-3">Mua sắm</h6>
        <ul class="list-unstyled vstack gap-2 mb-0">
          <li><a href="<?= e(base_url('products.php')) ?>" class="text-white-50 text-decoration-none">Tất cả sản phẩm</a></li>
          <li><a href="<?= e(base_url('products.php?sort=newest')) ?>" class="text-white-50 text-decoration-none">Hàng mới về</a></li>
          <li><a href="<?= e(base_url('cart.php')) ?>" class="text-white-50 text-decoration-none">Giỏ hàng</a></li>
          <li><a href="<?= e(base_url('orders.php')) ?>" class="text-white-50 text-decoration-none">Tra cứu đơn hàng</a></li>
        </ul>
      </div>
      <div class="col-6 col-lg-3">
        <h6 class="fw-bold text-white mb-3">Chính sách</h6>
        <ul class="list-unstyled vstack gap-2 mb-0">
          <li>Miễn phí giao hàng đơn từ 499.000đ</li>
          <li>Đổi size / Hoàn tiền trong 7 ngày</li>
          <li>Kiểm tra hàng trước khi thanh toán</li>
          <li>Bảo mật thông tin khách hàng</li>
        </ul>
      </div>
      <div class="col-lg-3">
        <h6 class="fw-bold text-white mb-3">Liên hệ</h6>
        <p class="mb-1"><i class="bi bi-geo-alt me-2 text-danger"></i>123 Nguyễn Huệ, Q.1, TP. Hồ Chí Minh</p>
        <p class="mb-1"><i class="bi bi-telephone me-2 text-danger"></i>Hotline: 1900 1234 (08:30 – 21:30)</p>
        <p class="mb-0"><i class="bi bi-envelope me-2 text-danger"></i>support@lumiere.vn</p>
      </div>
    </div>
    <hr class="border-secondary border-opacity-50 my-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center small">
      <span>© 2026 LUMIÈRE Fashion Store. All rights reserved.</span>
      <span>Thanh toán an toàn: COD · Chuyển khoản Online</span>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
