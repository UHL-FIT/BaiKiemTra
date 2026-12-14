<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../_helpers.php';
require_role('landlord');

$landlord_id = current_user_id();
$room_id     = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = mysqli_prepare(
    $conn,
    'SELECT r.*, (SELECT COUNT(*) FROM tenants t WHERE t.room_id = r.id) AS tenant_count
     FROM rooms r
     WHERE r.id = ? AND r.owner_id = ?'
);
mysqli_stmt_bind_param($stmt, 'ii', $room_id, $landlord_id);
mysqli_stmt_execute($stmt);
$res  = mysqli_stmt_get_result($stmt);
$room = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$room) {
    set_flash('error', 'Không tìm thấy phòng cần xóa.');
    header('Location: list.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Phiên làm việc đã hết hạn, vui lòng thử lại.');
        header('Location: list.php');
        exit;
    }

    $photos = room_photos($conn, $room);
    $del = mysqli_prepare($conn, 'DELETE FROM rooms WHERE id = ? AND owner_id = ?');
    mysqli_stmt_bind_param($del, 'ii', $room_id, $landlord_id);
    mysqli_stmt_execute($del);
    mysqli_stmt_close($del);

    foreach ($photos as $photo) {
        delete_local_room_image($photo);
    }
    set_flash('success', 'Đã xóa phòng ' . $room['room_code'] . '.');
    header('Location: list.php');
    exit;
}

$page_title = 'Xác nhận xóa phòng — PhòngTrọ';
$page_css   = ['landlord.css'];
$is_landlord_layout = true;

include __DIR__ . '/../../components/header.php';
?>

<div class="landlord-shell">
  <?php include __DIR__ . '/../../components/sidebar.php'; ?>

  <main class="landlord-main">
    <div class="confirm-card">
      <div class="confirm-icon">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
      </div>
      <h2>Xóa phòng <?= e($room['room_code']) ?>?</h2>
      <p style="color:var(--text-secondary);">
        Bạn có chắc chắn muốn xóa phòng <strong><?= e($room['room_code']) ?></strong> tại <strong><?= e($room['address']) ?></strong>? Hành động này không thể hoàn tác.
      </p>

      <?php if ((int)$room['tenant_count'] > 0): ?>
        <div class="alert alert-info">
          Hiện đang có <strong><?= (int)$room['tenant_count'] ?></strong> người thuê gắn với phòng này. Khi xóa phòng, hồ sơ người thuê vẫn được giữ lại ở trạng thái "Chưa gán phòng".
        </div>
      <?php endif; ?>

      <form method="post" action="delete.php?id=<?= (int)$room_id ?>" class="form-actions" style="border-top:0;padding-top:8px;">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <button class="btn btn-danger" type="submit">Xác nhận xóa phòng</button>
        <a class="btn btn-outline" href="list.php">Quay lại</a>
      </form>
    </div>
  </main>
</div>

<?php include __DIR__ . '/../../components/footer.php'; ?>
