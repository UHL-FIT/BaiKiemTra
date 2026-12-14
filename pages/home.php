<?php
require_once __DIR__ . '/../config/auth.php';

$saved = !empty($_GET['saved']);
$page_title = ($saved ? 'Phòng đã lưu' : 'Tìm phòng trọ sinh viên') . ' — PhòngTrọ';
$page_css = ['home.css'];
$keyword = is_string($_GET['keyword'] ?? '') ? trim($_GET['keyword'] ?? '') : '';
$max_price = max(0, (int)($_GET['max_price'] ?? 0));
$min_area = max(0, (float)($_GET['min_area'] ?? 0));
$people = max(0, (int)($_GET['people'] ?? 0));
$status = in_array($_GET['status'] ?? '', ['available','rented'], true) ? $_GET['status'] : '';
$orders = [
    'newest' => ['Mới nhất', '(r.status = \'available\') DESC, r.created_at DESC'],
    'price_asc' => ['Giá thấp đến cao', 'r.price ASC'],
    'price_desc' => ['Giá cao đến thấp', 'r.price DESC'],
    'area_desc' => ['Diện tích lớn nhất', 'r.area DESC'],
];
$sort = is_string($_GET['sort'] ?? null) && isset($orders[$_GET['sort']]) ? $_GET['sort'] : 'newest';
$filters = array_filter(compact('keyword', 'max_price', 'min_area', 'people'), fn($v) => $v !== '' && $v !== 0 && $v !== 0.0);
$has_filter = (bool)$filters || $status;
$query = $filters + ['status' => $status, 'sort' => $sort, 'saved' => (int)$saved];
function search_url(array $changes): string {
    global $query;
    return 'home.php?' . http_build_query(array_replace($query, $changes)) . '#rooms';
}

$sql = "SELECT r.*, COALESCE(t.tenant_count, 0) AS tenant_count,
        (SELECT COUNT(*) FROM room_photos ph WHERE ph.room_id = r.id) AS extra_photos
        FROM rooms r LEFT JOIN (SELECT room_id, COUNT(*) AS tenant_count FROM tenants GROUP BY room_id) t
        ON t.room_id = r.id WHERE 1=1";
$params = [];
if ($keyword !== '') {
    $sql .= ' AND (r.address LIKE ? OR r.room_code LIKE ? OR r.description LIKE ?)';
    $params = array_fill(0, 3, '%' . $keyword . '%');
}
if ($max_price) {
    $sql .= ' AND r.price <= ?';
    $params[] = $max_price;
}
if ($min_area) {
    $sql .= ' AND r.area >= ?';
    $params[] = $min_area;
}
if ($people) {
    $sql .= " AND COALESCE(r.max_people,1) - IF(r.status = 'available', COALESCE(t.tenant_count,0), 0) >= ?";
    $params[] = $people;
}
if ($status !== '') {
    $sql .= ' AND r.status = ?';
    $params[] = $status;
}
$stmt = $conn->prepare($sql . ' ORDER BY ' . $orders[$sort][1] . ', r.id DESC');
$stmt->execute($params);
$rooms = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$flash = get_flash();
include __DIR__ . '/../components/header.php';
?>
<?php if ($flash): ?><div class="alert alert-info"><?= e($flash['message']) ?></div><?php endif; ?>

<section class="hero" aria-label="Tìm phòng trọ">
  <div class="hero-copy">
    <h1>Tìm phòng trọ<svg viewBox="0 0 48 48" aria-hidden="true"><path d="M6 24 11 6m8 22L34 11m-9 28 18-5"/></svg><br><em>vừa ý, vừa túi tiền.</em></h1>
    <p>Xem phòng, kết nối với chủ trọ và chia tiền cùng bạn ở ghép.</p>
  </div>
  <form class="search-box" method="get" action="home.php#rooms">
    <label class="search-field">
      <?= icon('pin',23) ?>
      <span>Khu vực</span>
      <input type="search" aria-label="Khu vực, tên đường hoặc mã phòng" name="keyword" placeholder="Địa chỉ, mã phòng" value="<?= e($keyword) ?>">
    </label>
    <?php
      $options = [
          ['max_price', 'wallet', 'Mức giá', $max_price, [0 => 'Tất cả mức giá', 1500000 => 'Đến 1,5 triệu', 2000000 => 'Đến 2 triệu', 2500000 => 'Đến 2,5 triệu', 3000000 => 'Đến 3 triệu', 4000000 => 'Đến 4 triệu', 5000000 => 'Đến 5 triệu']],
          ['min_area', 'area', 'Diện tích', $min_area, [0 => 'Tất cả diện tích', 15 => 'Từ 15 m²', 20 => 'Từ 20 m²', 25 => 'Từ 25 m²', 30 => 'Từ 30 m²', 40 => 'Từ 40 m²']],
          ['people', 'users', 'Số người', $people, ['Tất cả'] + array_combine(range(1, 20), array_map(fn($i) => "$i người",range(1,20)))],
      ];
    ?>
    <?php foreach ($options as [$name, $symbol, $label, $value, $choices]): ?>
      <label class="search-field">
        <?= icon($symbol,23) ?>
        <span><?= e($label) ?></span>
        <select name="<?= $name ?>" aria-label="<?= e($label) ?>">
          <?php if (!isset($choices[(string)$value])): ?>
            <option value="<?= e($value) ?>" selected><?= $name === 'max_price' ? 'Đến ' . e(format_price($value)) : 'Từ ' . e($value) . ($name === 'people' ? ' người' : ' m²') ?></option>
          <?php endif; ?>
          <?php foreach ($choices as $val => $text): ?>
            <option value="<?= $val ?>" <?= $value == $val ? 'selected' : '' ?>><?= e($text) ?></option>
          <?php endforeach; ?>
          <?php if ($name !== 'people'): ?><option value="custom">Nhập số khác…</option><?php endif; ?>
        </select>
        <?= icon('chevron',16) ?>
      </label>
    <?php endforeach; ?>
    <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
    <?php if ($saved): ?><input type="hidden" name="saved" value="1"><?php endif; ?>
    <input type="hidden" name="sort" value="<?= e($sort) ?>">
    <button class="btn" type="submit"><?= icon('search',21) ?> Tìm phòng</button>
  </form>
</section>

<section id="rooms">
  <div class="results-bar">
    <h2><?= $saved ? 'Phòng đã lưu' : ($filters ? 'Kết quả tìm kiếm' : 'Khám phá phòng trọ') ?> <span id="resultCount"><?= $saved ? 0 : count($rooms) ?></span></h2>
    <nav class="room-tabs" aria-label="Tình trạng phòng">
      <?php foreach (['' => 'Tất cả', 'available' => 'Còn trống', 'rented' => 'Đã thuê'] as $key => $label): ?>
        <a <?= $status === $key ? 'aria-current="page"' : '' ?> href="<?= e(search_url(['status'=>$key])) ?>"><?= $label ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="view-controls">
      <label class="sort-control">
        <?= icon('sort',17) ?>
        <select aria-label="Sắp xếp phòng" onchange="location.href=this.value">
          <?php foreach ($orders as $key => [$label]): ?>
            <option value="<?= e(search_url(['sort'=>$key])) ?>" <?= $sort === $key ? 'selected' : '' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
        <?= icon('chevron',15) ?>
      </label>
      <div class="view-mode">
        <button type="button" data-view="grid" aria-label="Xem dạng lưới" aria-pressed="true"><?= icon('grid',18) ?></button>
        <button type="button" data-view="list" aria-label="Xem dạng danh sách" aria-pressed="false"><?= icon('list',19) ?></button>
      </div>
    </div>
  </div>
  <?php if ($has_filter || $saved): ?>
    <div class="active-filters">
      <?php foreach ($filters as $key => $val): ?>
        <a href="<?= e(search_url([$key=>''])) ?>"><?= e(match($key) {
          'max_price' => 'Đến ' . format_price($val), 'min_area' => 'Từ '.$val.' m²', 'people' => $val.' người', default => $val
        }) ?> <?= icon('close',14) ?></a>
      <?php endforeach; ?>
      <?php if ($saved): ?><span>Đã lưu trên trình duyệt này</span><?php endif; ?>
      <?php if ($has_filter): ?><a href="home.php<?= $saved ? '?saved=1' : '' ?>#rooms">Xóa bộ lọc</a><?php endif; ?>
    </div>
  <?php endif; ?>
  <div class="room-grid" id="roomGrid" <?= $saved ? 'data-saved-list hidden' : '' ?>>
    <?php foreach ($rooms as $item) { include __DIR__ . '/../components/room_card.php'; } ?>
  </div>
  <div class="empty-state" id="noSaved" <?= $rooms || $saved ? 'hidden' : '' ?>>
    <div class="empty-state-icon"><?= icon($saved ? 'heart' : 'search',27) ?></div>
    <h3><?= $saved && !$has_filter ? 'Chưa có phòng đã lưu' : 'Không tìm thấy phòng phù hợp' ?></h3>
    <p><?= $saved ? 'Nhấn biểu tượng trái tim trên ảnh để lưu phòng bạn quan tâm.' : 'Thử thay đổi khu vực, giá thuê hoặc số người ở.' ?></p>
    <a class="btn" href="home.php#rooms">Xem tất cả phòng</a>
  </div>
  <p class="form-hint demo-rooms-note">Các phòng có mã HL3xx và HN3xx là tin mẫu với hình ảnh minh họa do AI tạo.</p>
</section>

<section id="guide">
  <div>
    <h2>Hướng dẫn thuê phòng</h2>
    <p>Từ lúc chọn phòng đến khi nhận phòng</p>
  </div>
  <div class="questions">
    <details><summary>Chọn phòng ở ghép như thế nào?</summary><p>Lọc theo số người ở và chọn “Còn trống”, sau đó mở ảnh và đọc mô tả phòng. Nhắn tin cho chủ trọ để hẹn xem, hỏi phí điện nước và kiểm tra hợp đồng.</p></details>
    <details><summary>Tiền phòng được chia ra sao?</summary><p>Chọn tổng số người ở, bao gồm cả bạn. Tiền cọc và tháng đầu được chia đều cho nhóm. Người đứng tên có thể gửi mã chuyển khoản riêng cho từng người và báo khi từng phần đã chuyển.</p></details>
    <details><summary>Khi nào chủ trọ nhận được tiền?</summary><p>Trong chế độ mô phỏng, nhân viên kiểm tra đủ tiền trước khi chủ trọ duyệt. Nếu bị từ chối hoặc bạn hủy trước khi được duyệt, các phần đã báo chuyển sẽ được hoàn lại.</p></details>
  </div>
</section>
<script src="<?= BASE_URL ?>js/search.js" defer></script>
<?php include __DIR__ . '/../components/footer.php'; ?>
