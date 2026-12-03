<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('landlord');

$landlord_id = current_user_id();
$tenant_id   = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = mysqli_prepare(
    $conn,
    'SELECT t.*, r.room_code
     FROM tenants t
     LEFT JOIN rooms r ON t.room_id = r.id
     WHERE t.id = ? AND t.landlord_id = ?'
);
mysqli_stmt_bind_param($stmt, 'ii', $tenant_id, $landlord_id);
mysqli_stmt_execute($stmt);
$res    = mysqli_stmt_get_result($stmt);
$tenant = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$tenant) {
    set_flash('error', 'Không tìm thấy người thuê cần xóa.');
    header('Location: list.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Phiên làm việc đã hết hạn, vui lòng thử lại.');
        header('Location: list.php');
        exit;
    }

    $del = mysqli_prepare($conn, 'DELETE FROM tenants WHERE id = ? AND landlord_id = ?');
    mysqli_stmt_bind_param($del, 'ii', $tenant_id, $landlord_id);
    mysqli_stmt_execute($del);
    mysqli_stmt_close($del);

    set_flash('success', 'Đã xóa người thuê ' . $tenant['full_name'] . '.');
    header('Location: list.php');
    exit;
}

$page_title = 'Xác nhận xóa người thuê — PhòngTrọ';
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
      <h2>Xóa người thuê <?= e($tenant['full_name']) ?>?</h2>
      <p style="color:var(--text-secondary);">
        Bạn có chắc chắn muốn xóa hồ sơ của <strong><?= e($tenant['full_name']) ?></strong>
        <?= !empty($tenant['room_code']) ? '(đang ở phòng <strong>' . e($tenant['room_code']) . '</strong>)' : '' ?>?
        Hành động này không thể hoàn tác.
      </p>

      <form method="post" action="delete.php?id=<?= (int)$tenant_id ?>" class="form-actions" style="border-top:0;padding-top:8px;">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <button class="btn btn-danger" type="submit">Xác nhận xóa</button>
        <a class="btn btn-outline" href="list.php">Quay lại</a>
      </form>
    </div>
  </main>
</div>

<?php include __DIR__ . '/../../components/footer.php'; ?>
