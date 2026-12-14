<?php if (empty($is_landlord_layout)): ?>
</main>
<?php endif; ?>
<footer class="site-footer">
  <div class="footer-inner">
    <div class="footer-brand">
      <?= brand() ?>
      <p class="footer-desc">Tìm phòng theo ngân sách, trò chuyện trực tiếp với chủ trọ và chia tiền cùng bạn ở ghép.</p>
    </div>

    <div class="footer-links-group">
      <div>
        <h4>Khám phá</h4>
        <ul>
          <li><a href="<?= BASE_URL ?>pages/home.php">Trang chủ</a></li>
          <li><a href="<?= BASE_URL ?>pages/home.php?status=available#rooms">Phòng còn trống</a></li>
          <li><a href="<?= BASE_URL ?>pages/home.php?max_price=2500000#rooms">Phòng đến 2,5 triệu</a></li>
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
  <a class="support-fab" href="<?= e($fab_href) ?>" title="Nhắn tin hỗ trợ" aria-label="Nhắn tin hỗ trợ"><?= icon('message', 25) ?></a>
<?php endif; ?>

<script src="<?= BASE_URL ?>js/saved.js" defer></script>
<script>
(function () {
  document.querySelectorAll('.table-wrap .table').forEach(table => {
    const labels = [...table.querySelectorAll('thead th')].map(th => th.textContent.trim());
    table.querySelectorAll('tbody tr').forEach(row => {
      [...row.cells].forEach((cell, i) => cell.dataset.label = labels[i] || '');
    });
    table.classList.add('stack-table');
  });

  var navBtn = document.getElementById('navToggle');
  var mainNav = document.getElementById('mainNav');
  if (navBtn && mainNav) {
    navBtn.addEventListener('click', function () {
      var open = mainNav.classList.toggle('is-open');
      navBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    mainNav.addEventListener('click', function (event) {
      if (event.target.closest('a')) {
        mainNav.classList.remove('is-open');
        navBtn.setAttribute('aria-expanded', 'false');
      }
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
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      closeSidebar();
      if (mainNav && navBtn) {
        mainNav.classList.remove('is-open');
        navBtn.setAttribute('aria-expanded', 'false');
      }
    }
  });
})();
</script>
</body>
</html>
