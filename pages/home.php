<?php
require_once __DIR__ . '/../config/auth.php';

$page_title = 'PhòngTrọ — Tìm phòng trọ sinh viên';
$page_css   = ['home.css'];

// Lấy tham số tìm kiếm & lọc
$keyword   = trim($_GET['keyword'] ?? '');
$max_price = trim($_GET['max_price'] ?? '');
$min_area  = trim($_GET['min_area'] ?? '');
$status    = trim($_GET['status'] ?? '');
$sort      = trim($_GET['sort'] ?? 'newest');

if (!in_array($status, ['available', 'rented'], true)) {
    $status = '';
}
if (!in_array($sort, ['newest', 'price_asc', 'price_desc', 'area_desc'], true)) {
    $sort = 'newest';
}

// Thống kê nhanh cho Hero
$stats = ['total' => 0, 'available' => 0, 'landlords' => 0];
$statRes = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total,
            SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) AS available,
            COUNT(DISTINCT owner_id) AS landlords
     FROM rooms"
);
if ($statRes) {
    $row = mysqli_fetch_assoc($statRes);
    if ($row) {
        $stats['total']     = (int)($row['total'] ?? 0);
        $stats['available'] = (int)($row['available'] ?? 0);
        $stats['landlords'] = (int)($row['landlords'] ?? 0);
    }
    mysqli_free_result($statRes);
}

// Xây dựng truy vấn danh sách phòng
$sql = "SELECT r.*, u.full_name AS owner_name
        FROM rooms r
        JOIN users u ON r.owner_id = u.id
        WHERE 1=1";
$types  = '';
$params = [];

if ($keyword !== '') {
    $sql    .= " AND (r.address LIKE ? OR r.room_code LIKE ? OR r.description LIKE ?)";
    $like    = '%' . $keyword . '%';
    $types  .= 'sss';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($max_price !== '' && is_numeric($max_price) && (int)$max_price > 0) {
    $sql     .= " AND r.price <= ?";
    $types   .= 'i';
    $params[] = (int)$max_price;
}

if ($min_area !== '' && is_numeric($min_area) && (float)$min_area > 0) {
    $sql     .= " AND r.area >= ?";
    $types   .= 'd';                 // d = số thập phân (double)
    $params[] = (float)$min_area;
}

if ($status !== '') {
    $sql     .= " AND r.status = ?";
    $types   .= 's';
    $params[] = $status;
}

switch ($sort) {
    case 'price_asc':
        $sql .= " ORDER BY r.price ASC, r.id DESC";
        break;
    case 'price_desc':
        $sql .= " ORDER BY r.price DESC, r.id DESC";
        break;
    case 'area_desc':
        $sql .= " ORDER BY r.area DESC, r.id DESC";
        break;
    default:
        $sql .= " ORDER BY (r.status = 'available') DESC, r.created_at DESC, r.id DESC";
        break;
}

$rooms = [];
$stmt  = mysqli_prepare($conn, $sql);
if ($stmt) {
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $rooms[] = $row;
    }
    mysqli_stmt_close($stmt);
}

$has_filter = ($keyword !== '' || $max_price !== '' || $min_area !== '' || $status !== '' || $sort !== 'newest');

include __DIR__ . '/../components/header.php';
?>

<section class="hero">
  <div class="hero-badge">
    <span class="hero-badge-dot"></span>
    Dành cho sinh viên · Không qua môi giới
  </div>
  <h1>Tìm phòng trọ ưng ý, nhanh và minh bạch</h1>
  <p>Kết nối trực tiếp với chủ trọ uy tín gần trường học. Xem giá thuê rõ ràng, tình trạng phòng cập nhật theo thời gian thực.</p>

  <form class="search-box" method="get" action="home.php#rooms">
    <div class="search-field">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
      <input type="text" name="keyword" placeholder="Khu vực, tên đường hoặc mã phòng..." value="<?= e($keyword) ?>">
    </div>
    <div class="search-field search-field-price">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M14.5 9.5c-.5-.6-1.4-1-2.5-1-1.7 0-3 .9-3 2s1.3 1.8 3 2 3 .9 3 2-1.3 2-3 2c-1.1 0-2-.4-2.6-1"/><path d="M12 6.5v11"/></svg>
      <input type="number" name="max_price" min="0" step="100000" placeholder="Giá tối đa (VNĐ)" value="<?= e($max_price) ?>">
    </div>
    <div class="search-field search-field-area">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3h6"/><path d="M3 3v6"/><path d="M21 3h-6"/><path d="M21 3v6"/><path d="M3 21h6"/><path d="M3 21v-6"/><path d="M21 21h-6"/><path d="M21 21v-6"/></svg>
      <input type="number" name="min_area" min="0" step="5" placeholder="Diện tích tối thiểu (m²)" value="<?= e($min_area) ?>">
    </div>
    <div class="search-field search-field-status">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
      <select name="status" aria-label="Trạng thái phòng">
        <option value="">Tất cả trạng thái</option>
        <option value="available" <?= $status === 'available' ? 'selected' : '' ?>>Chỉ phòng còn trống</option>
        <option value="rented" <?= $status === 'rented' ? 'selected' : '' ?>>Đã thuê</option>
      </select>
    </div>
    <input type="hidden" name="sort" value="<?= e($sort) ?>">
    <button class="btn btn-orange" type="submit">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
      Tìm kiếm
    </button>
  </form>

  <div class="hero-stats">
    <span class="hero-stat-item"><strong><?= $stats['available'] ?></strong> phòng đang trống</span>
    <span class="hero-stat-item"><strong><?= $stats['total'] ?></strong> tin đăng minh bạch</span>
    <span class="hero-stat-item"><strong><?= $stats['landlords'] ?></strong> chủ trọ xác thực</span>
  </div>
</section>

<section class="quick-filters" id="rooms">
  <div class="chip-list">
    <span class="chip-label">Gợi ý nhanh:</span>
    <a class="filter-chip <?= !$has_filter ? 'active' : '' ?>" href="home.php#rooms">Tất cả</a>
    <a class="filter-chip <?= $status === 'available' && $keyword === '' && $max_price === '' && $min_area === '' ? 'active' : '' ?>" href="home.php?status=available#rooms">Còn trống</a>
    <a class="filter-chip <?= $max_price === '2500000' ? 'active' : '' ?>" href="home.php?max_price=2500000&status=available#rooms">Dưới 2.5 triệu</a>
    <a class="filter-chip <?= $max_price === '3000000' ? 'active' : '' ?>" href="home.php?max_price=3000000#rooms">Dưới 3 triệu</a>
    <a class="filter-chip <?= strcasecmp($keyword, 'Thanh Xuân') === 0 ? 'active' : '' ?>" href="home.php?keyword=Thanh+Xu%C3%A2n#rooms">Thanh Xuân</a>
    <a class="filter-chip <?= strcasecmp($keyword, 'Cầu Giấy') === 0 ? 'active' : '' ?>" href="home.php?keyword=C%E1%BA%A7u+Gi%E1%BA%A5y#rooms">Cầu Giấy</a>
    <?php if ($has_filter): ?>
      <a class="filter-chip" href="home.php#rooms">✕ Xóa bộ lọc</a>
    <?php endif; ?>
  </div>

  <form class="sort-control" method="get" action="home.php#rooms">
    <input type="hidden" name="keyword" value="<?= e($keyword) ?>">
    <input type="hidden" name="max_price" value="<?= e($max_price) ?>">
    <input type="hidden" name="min_area" value="<?= e($min_area) ?>">
    <input type="hidden" name="status" value="<?= e($status) ?>">
    <label for="sortSelect">Sắp xếp:</label>
    <select id="sortSelect" name="sort" onchange="this.form.submit()">
      <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mới &amp; ưu tiên còn trống</option>
      <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá thấp đến cao</option>
      <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá cao đến thấp</option>
      <option value="area_desc" <?= $sort === 'area_desc' ? 'selected' : '' ?>>Diện tích rộng nhất</option>
    </select>
  </form>
</section>

<div class="section-header">
  <div>
    <h2>Danh sách phòng trọ</h2>
    <p class="section-sub">Lựa chọn phòng sạch sẽ, tiện nghi, giá hợp lý gần khu vực trường học</p>
  </div>
  <span class="result-count"><?= count($rooms) ?> phòng phù hợp</span>
</div>

<?php if (empty($rooms)): ?>
  <div class="empty-state">
    <div class="empty-state-icon">
      <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
    </div>
    <h3>Không tìm thấy phòng phù hợp</h3>
    <p>Hãy thử mở rộng mức giá, đổi từ khóa khu vực hoặc xóa bộ lọc hiện tại để xem toàn bộ phòng đang có.</p>
    <a class="btn" href="home.php#rooms">Xem tất cả phòng</a>
  </div>
<?php else: ?>
  <div class="room-grid">
    <?php foreach ($rooms as $room): ?>
      <?php
        $imgUrl = room_image_url($room['image'] ?? '');
        $isAvailable = ($room['status'] === 'available');
      ?>
      <article class="card">
        <a class="card-img" href="room_detail.php?id=<?= (int)$room['id'] ?>" aria-label="Xem chi tiết phòng <?= e($room['room_code']) ?>">
          <?php if ($imgUrl !== ''): ?>
            <img src="<?= e($imgUrl) ?>" alt="Ảnh phòng <?= e($room['room_code']) ?>">
          <?php else: ?>
            <div class="card-img-placeholder">
              <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/></svg>
              <span>Phòng <?= e($room['room_code']) ?></span>
            </div>
          <?php endif; ?>
          <span class="card-code-pill">#<?= e($room['room_code']) ?></span>
          <span class="badge <?= $isAvailable ? 'badge-available' : 'badge-rented' ?> card-badge">
            <?= $isAvailable ? 'Còn trống' : 'Đã thuê' ?>
          </span>
        </a>

        <div class="card-body">
          <div class="card-title-row">
            <h3><a href="room_detail.php?id=<?= (int)$room['id'] ?>">Phòng <?= e($room['room_code']) ?></a></h3>
            <p class="price"><?= e(format_price($room['price'])) ?> <span>/ tháng</span></p>
          </div>
          <p class="address">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
            <span><?= e($room['address']) ?></span>
          </p>
          <?php if (!empty($room['description'])): ?>
            <p class="card-desc"><?= e($room['description']) ?></p>
          <?php endif; ?>
          <div class="card-meta">
            <?php if (!empty($room['area'])): ?>
              <span class="meta-chip"><?= e(format_area($room['area'])) ?> m²</span>
            <?php endif; ?>
            <?php if (!empty($room['max_people'])): ?>
              <span class="meta-chip">Tối đa <?= (int)$room['max_people'] ?> người</span>
            <?php endif; ?>
          </div>
        </div>

        <div class="card-footer">
          <span class="landlord-info">
            <span class="avatar-dot"><?= e(first_initial($room['owner_name'])) ?></span>
            <span><?= e($room['owner_name']) ?></span>
          </span>
          <a class="btn btn-sm <?= $isAvailable ? '' : 'btn-outline' ?>" href="room_detail.php?id=<?= (int)$room['id'] ?>">
            Xem chi tiết
          </a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<section class="features-section">
  <div class="section-header">
    <div>
      <h2>Tìm phòng dễ dàng hơn với PhòngTrọ</h2>
      <p class="section-sub">Thiết kế tối ưu cho sinh viên và chủ trọ bận rộn</p>
    </div>
  </div>
  <div class="features-grid">
    <div class="feature-card">
      <div class="feature-icon">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/></svg>
      </div>
      <h3>Liên hệ trực tiếp chủ trọ</h3>
      <p>Xem đầy đủ số điện thoại và email của chủ nhà, gọi điện hẹn xem phòng ngay mà không mất phí trung gian.</p>
    </div>
    <div class="feature-card">
      <div class="feature-icon orange">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
      </div>
      <h3>Lọc nhanh theo ngân sách</h3>
      <p>Tìm theo khu vực gần trường, mức giá tối đa hoặc tình trạng phòng trống chỉ với một cú nhấp chuột.</p>
    </div>
    <div class="feature-card">
      <div class="feature-icon green">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
      </div>
      <h3>Quản lý phòng &amp; khách thuê gọn nhẹ</h3>
      <p>Chủ trọ có ngay bảng điều khiển riêng để đăng phòng mới, cập nhật trạng thái và theo dõi danh sách người thuê.</p>
    </div>
  </div>
</section>

<?php if (!is_logged_in()): ?>
  <section class="cta-banner">
    <div>
      <h3>Bạn là chủ trọ đang có phòng trống?</h3>
      <p>Đăng ký tài khoản chủ trọ miễn phí để đăng tin và quản lý người thuê tập trung chỉ trong 1 phút.</p>
    </div>
    <a class="btn btn-orange btn-lg" href="<?= BASE_URL ?>pages/register.php">Đăng tin cho thuê ngay</a>
  </section>
<?php elseif (current_user()['role'] === 'landlord'): ?>
  <section class="cta-banner">
    <div>
      <h3>Quản lý nhà trọ của bạn nhanh hơn</h3>
      <p>Truy cập bảng điều khiển để thêm phòng mới, cập nhật ảnh phòng hoặc theo dõi người đang thuê.</p>
    </div>
    <a class="btn btn-orange btn-lg" href="<?= BASE_URL ?>landlord/index.php">Vào kênh quản lý</a>
  </section>
<?php endif; ?>

<?php include __DIR__ . '/../components/footer.php'; ?>
