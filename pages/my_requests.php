<?php
require_once __DIR__.'/../config/requests.php';
require_role('student');
$stmt=$conn->prepare('SELECT q.*,r.room_code,r.address,r.deleted_at,r.image FROM rental_requests q JOIN rooms r ON r.id=q.room_id WHERE q.student_id=? ORDER BY q.id DESC');
$stmt->execute([current_user_id()]);
$rows=$stmt->get_result();
$page_title='Yêu cầu của tôi · PhòngTrọ';
include __DIR__.'/../components/header.php';
?>
<main><div class="row page-topbar"><h1>Yêu cầu của tôi</h1><a href="home.php">Tìm phòng</a></div>
<?php if (!$rows->num_rows): ?><div class="empty panel">Bạn chưa gửi yêu cầu thuê phòng nào.</div><?php endif ?>
<?php foreach ($rows as $r): ?>
<article class="panel entry">
<?php if (!$r['deleted_at']): ?><img alt="" src="<?= e(room_image_url($r['image'])) ?>"><?php endif ?>
<div class="grow"><small>Gửi lúc <?= date('H:i · d/m/Y',strtotime($r['created_at'])) ?></small>
<h2><?php if (!$r['deleted_at']): ?><a href="room_detail.php?id=<?= $r['room_id'] ?>">Phòng <?= e($r['room_code']) ?></a>
<?php else: ?>Phòng <?= e($r['room_code']) ?> (tin đã xóa)<?php endif ?></h2>
<p><?= e($r['address']) ?></p>
<?php if ($r['message']): ?><p><?= e($r['message']) ?></p><?php endif ?></div>
<span class="tag <?= e($r['status']) ?>"><?= request_label($r['status']) ?></span>
</article><?php endforeach ?>
</main><?php include __DIR__.'/../components/footer.php'; ?>
