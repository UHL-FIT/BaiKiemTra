<?php if (empty($is_landlord_layout)): ?>
</main>
<?php endif; ?>
<footer class="site-footer">
  <div class="footer-inner">
    <div class="footer-brand">
      <a class="logo footer-logo" href="<?= BASE_URL ?>pages/home.php">
        <span class="logo-icon logo-icon-sm" aria-hidden="true">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"/><path d="M9 21v-6a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v6"/></svg>
        </span>
        <span>PhòngTrọ<span class="logo-dot">.</span></span>
      </a>
      <p class="footer-desc">Nền tảng kết nối sinh viên với chủ trọ uy tín. Thông tin minh bạch, tìm phòng nhanh chóng, hoàn toàn miễn phí.</p>
    </div>

    <div class="footer-links-group">
      <div>
        <h4>Khám phá</h4>
        <ul>
          <li><a href="<?= BASE_URL ?>pages/home.php">Trang chủ</a></li>
          <li><a href="<?= BASE_URL ?>pages/home.php?status=available#rooms">Phòng còn trống</a></li>
          <li><a href="<?= BASE_URL ?>pages/home.php?max_price=2500000#rooms">Phòng dưới 2.5 triệu</a></li>
        </ul>
      </div>
      <div>
        <h4>Tài khoản</h4>
        <ul>
          <?php if (is_logged_in()): ?>
            <li><a href="<?= BASE_URL ?>pages/profile.php">Hồ sơ cá nhân</a></li>
            <?php if (current_user()['role'] === 'admin'): ?>
              <li><a href="<?= BASE_URL ?>admin/index.php">Quản trị thanh toán</a></li>
            <?php elseif (current_user()['role'] === 'landlord'): ?>
              <li><a href="<?= BASE_URL ?>landlord/index.php">Kênh quản lý chủ trọ</a></li>
            <?php elseif (current_user()['role'] === 'student'): ?>
              <li><a href="<?= BASE_URL ?>pages/my_requests.php">Yêu cầu thuê của tôi</a></li>
            <?php endif; ?>
            <li><a href="<?= BASE_URL ?>pages/messages.php">Tin nhắn &amp; Hỗ trợ</a></li>
            <li><a href="<?= BASE_URL ?>pages/logout.php">Đăng xuất</a></li>
          <?php else: ?>
            <li><a href="<?= BASE_URL ?>pages/login.php">Đăng nhập</a></li>
            <li><a href="<?= BASE_URL ?>pages/register.php">Đăng ký tài khoản</a></li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </div>
  <div class="footer-bottom">
    <div class="footer-bottom-inner">
      <span>© <?= date('Y') ?> <strong>PhòngTrọ</strong> — Nền tảng tìm phòng trọ sinh viên</span>
      <span class="footer-muted">Liên hệ trực tiếp chủ trọ · Không qua môi giới</span>
    </div>
  </div>
</footer>

<?php if (!is_current_route('pages/messages.php')): ?>
  <?php
    $fab_href = is_logged_in()
      ? (current_user()['role'] === 'admin' ? BASE_URL . 'pages/messages.php' : BASE_URL . 'pages/messages.php?support=1')
      : BASE_URL . 'pages/login.php';
  ?>
  <a class="support-fab" href="<?= e($fab_href) ?>" title="Chat hỗ trợ khách hàng (trả lời tự động & nhân viên)">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
    <span>Hỗ trợ khách hàng</span>
  </a>
<?php endif; ?>

<script>
(function () {
  var navBtn = document.getElementById('navToggle');
  var mainNav = document.getElementById('mainNav');
  if (navBtn && mainNav) {
    navBtn.addEventListener('click', function () {
      var open = mainNav.classList.toggle('is-open');
      navBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  var sidebarBtn = document.getElementById('sidebarToggle');
  var sidebar = document.getElementById('landlordSidebar');
  var backdrop = document.getElementById('sidebarBackdrop');
  function closeSidebar() {
    if (sidebar) sidebar.classList.remove('is-open');
    if (backdrop) backdrop.classList.remove('is-open');
  }
  if (sidebarBtn && sidebar) {
    sidebarBtn.addEventListener('click', function () {
      sidebar.classList.toggle('is-open');
      if (backdrop) backdrop.classList.toggle('is-open');
    });
  }
  if (backdrop) {
    backdrop.addEventListener('click', closeSidebar);
  }
})();
</script>
</body>
</html>
