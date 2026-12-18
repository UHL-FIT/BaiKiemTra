<?php
require_once __DIR__.'/../../config/requests.php';
require_role('landlord');
$id=positive_id($_GET['id']??null);
$stmt=$conn->prepare('SELECT id,room_code,address FROM rooms WHERE id=? AND owner_id=? AND deleted_at IS NULL');
$stmt->execute([$id,current_user_id()]);
$r=$stmt->get_result()->fetch_assoc();
if (!$r) {
    set_flash('error','Không tìm thấy tin thuộc tài khoản của bạn.');
    redirect('landlord/rooms/list.php');
}
if ($_SERVER['REQUEST_METHOD']==='POST') {
    require_post();
    $conn->begin_transaction();
    try {
        $room=lock_room($conn,$id);
        if (!$room || (int)$room['owner_id'] !== (int)current_user_id()) throw new DomainException('Tin không còn khả dụng.');
        $conn->prepare('UPDATE rooms SET deleted_at=NOW() WHERE id=? AND owner_id=?')->execute([$id,current_user_id()]);
        close_waiting($conn,$id);
        $conn->commit();
        set_flash('success','Đã xóa tin cho thuê phòng '.$r['room_code'].'.');
    } catch (Throwable $e) {
        $conn->rollback();
        flash_error($e);
    }
    redirect('landlord/rooms/list.php');
}
$page_title='Xóa tin cho thuê · PhòngTrọ';
include __DIR__.'/../../components/header.php';
?>
<main class="panel account narrow">
<h1>Xóa tin phòng <?= e($r['room_code']) ?>?</h1>
<p><?= e($r['address']) ?></p>
<p>Tin sẽ biến mất khỏi danh sách và các yêu cầu đang chờ sẽ bị từ chối. Kết quả đã xử lý được giữ trong lịch sử.</p>
<form method="post" class="line"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<button class="btn remove">Xác nhận xóa</button><a class="btn btn-outline" href="list.php">Quay lại</a></form>
</main><?php include __DIR__.'/../../components/footer.php'; ?>
