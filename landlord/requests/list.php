<?php
require_once __DIR__.'/../../config/requests.php';
require_role('landlord');
$stmt=$conn->prepare("SELECT q.*,r.room_code,r.address,u.full_name,u.email,u.phone
    FROM rental_requests q JOIN rooms r ON r.id=q.room_id JOIN users u ON u.id=q.student_id
    WHERE r.owner_id=? AND r.deleted_at IS NULL ORDER BY (q.status='pending') DESC,q.id DESC");
$stmt->execute([current_user_id()]);
$rows=$stmt->get_result();
$page_title='Yêu cầu thuê phòng · PhòngTrọ';
include __DIR__.'/../../components/header.php';
?>
<main>
<div class="page-topbar"><div><h1>Yêu cầu thuê phòng</h1><p>Khi xác nhận, phòng chuyển sang Đã thuê và các yêu cầu khác đang chờ cho phòng đó sẽ bị từ chối.</p></div></div>
<?php if (!$rows->num_rows): ?><div class="empty panel">Chưa có yêu cầu thuê phòng.</div><?php endif ?>
<?php foreach ($rows as $r): ?>
<article class="panel entry"><div class="grow">
<small>Phòng <?= e($r['room_code']) ?> · <?= e($r['address']) ?> · <?= date('H:i d/m/Y',strtotime($r['created_at'])) ?></small>
<h2><?= e($r['full_name']) ?></h2><p><?= e($r['email']) ?> <?= $r['phone']?' · '.e($r['phone']):'' ?></p>
<?php if ($r['message']): ?><p><?= e($r['message']) ?></p><?php endif ?></div>
<?php if ($r['status']==='pending'): ?>
<form action="handle.php" method="post" class="line">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="room_id" value="<?= $r['room_id'] ?>">
<input type="hidden" name="request_id" value="<?= $r['id'] ?>">
<button class="btn btn-outline danger" name="action" value="reject">Từ chối</button>
<button class="btn" name="action" value="approve">Xác nhận</button>
</form>
<?php else: ?><span class="tag <?= e($r['status']) ?>"><?= request_label($r['status']) ?></span><?php endif; ?>
</article><?php endforeach ?>
</main>
<?php include __DIR__.'/../../components/footer.php'; ?>
