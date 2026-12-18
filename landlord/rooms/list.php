<?php
require_once __DIR__.'/../../config/auth.php';
require_role('landlord');
$stmt=$conn->prepare('SELECT r.*, (SELECT COUNT(*) FROM rental_requests q WHERE q.room_id=r.id AND q.status="pending") AS waiting FROM rooms r WHERE owner_id=? AND deleted_at IS NULL ORDER BY id DESC');
$stmt->execute([current_user_id()]);
$rows=$stmt->get_result();
$page_title='Phòng của tôi · PhòngTrọ';
include __DIR__.'/../../components/header.php';
?>
<main>
<div class="row page-topbar"><h1>Phòng của tôi <small><?= $rows->num_rows ?></small></h1><a class="btn" href="add.php"><?= icon('plus') ?> Đăng tin cho thuê</a></div>
<?php if (!$rows->num_rows): ?><div class="panel empty">Bạn chưa đăng phòng nào.</div><?php endif; ?>
<?php foreach ($rows as $r): ?>
<article class="panel entry">
<img src="<?= e(room_image_url($r['image'])) ?>" alt="">
<div class="grow">
<div class="line"><a href="../../pages/room_detail.php?id=<?= $r['id'] ?>"><h2>Phòng <?= e($r['room_code']) ?></h2></a>
<span class="tag <?= e($r['status']) ?>"><?= $r['status']==='available'?'Còn trống':'Đã thuê' ?></span></div>
<p><?= e($r['address']) ?></p><strong><?= format_price($r['price']) ?>/tháng</strong> · <?= format_area($r['area']) ?> m²
<?php if ($r['waiting']): ?> · <a href="../requests/list.php"><?= $r['waiting'] ?> yêu cầu chờ duyệt</a><?php endif ?>
</div><div class="line"><a class="btn btn-outline" href="edit.php?id=<?= $r['id'] ?>">Cập nhật</a><a class="danger" href="delete.php?id=<?= $r['id'] ?>">Xóa tin</a></div>
</article><?php endforeach; ?>
</main><?php include __DIR__.'/../../components/footer.php'; ?>
