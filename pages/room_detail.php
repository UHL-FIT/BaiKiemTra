<?php
require_once __DIR__.'/../config/auth.php';
$id=positive_id($_GET['id'] ?? null);
$stmt=$conn->prepare('SELECT r.*, u.full_name AS owner FROM rooms r JOIN users u ON u.id=r.owner_id WHERE r.id=? AND r.deleted_at IS NULL');
$stmt->execute([$id]);
$r=$stmt->get_result()->fetch_assoc();
if (!$r) {
    http_response_code(404);
    $page_title='Không tìm thấy phòng';
    include __DIR__.'/../components/header.php';
    echo '<main class="panel empty"><h1>Tin này không còn hiển thị</h1><a href="home.php">Xem danh sách phòng</a></main>';
    include __DIR__.'/../components/footer.php';
    exit;
}
$photos=room_photos($conn,$r);
$labels=photo_captions($conn,$id);
$pending=false;
if ((current_user()['role']??'')==='student') {
    $stmt=$conn->prepare("SELECT id FROM rental_requests WHERE room_id=? AND student_id=? AND status='pending' LIMIT 1");
    $stmt->execute([$id,current_user_id()]);
    $pending=(bool)$stmt->get_result()->num_rows;
}
$page_title='Phòng '.$r['room_code'].' · PhòngTrọ';
include __DIR__.'/../components/header.php';
?>
<main><a href="home.php">← Danh sách phòng</a>
<div class="detail">
<section><img id="cover" src="<?= e(room_image_url($r['image'])) ?>" alt="Phòng <?= e($r['room_code']) ?>">
<div class="thumbs">
<?php foreach ($photos as $image): ?><button type="button"><img src="<?= e(room_image_url($image)) ?>" alt="<?= e($labels[$image] ?? 'Ảnh phòng '.$r['room_code']) ?>" title="<?= e($labels[$image]??'') ?>"></button><?php endforeach ?>
</div>
<p id="caption"><?= e($labels[$r['image']]??'') ?></p>
<h2>Mô tả phòng</h2><p class="description"><?= e(room_description($r)) ?></p></section>
<aside class="panel stack">
<span class="tag <?= e($r['status']) ?>"><?= $r['status']==='available'?'Còn trống':'Đã thuê' ?></span>
<h1>Phòng <?= e($r['room_code']) ?></h1>
<div class="price"><?= format_price($r['price']) ?> <small>/ tháng</small></div>
<div class="facts"><?= icon('pin') ?> <?= e($r['address']) ?></div>
<div class="facts"><?= icon('area') ?> <?= format_area($r['area']) ?> m² <?= icon('users') ?> Tối đa <?= (int)$r['max_people'] ?> người</div>
<div>Chủ trọ · <?= e($r['owner']) ?></div>
<?php if ($roleNow==='landlord' && current_user_id()==$r['owner_id']): ?>
<a class="btn" href="../landlord/rooms/edit.php?id=<?= $id ?>">Cập nhật tin</a>
<?php elseif ($pending): ?><a class="btn" href="my_requests.php">Xem yêu cầu đang chờ</a>
<?php elseif ($r['status']==='available' && !$me): ?><a class="btn" href="login.php?room_id=<?= $id ?>">Đăng nhập để thuê phòng</a>
<?php elseif ($r['status']==='available' && $roleNow==='student'): ?>
<form class="stack" action="request_send.php" method="post">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="room_id" value="<?= $id ?>">
<input type="hidden" name="monthly_price" value="<?= (int)$r['price'] ?>">
<label>Lời nhắn (tùy chọn)<textarea name="message" rows="3" maxlength="500" placeholder="Thời gian dự kiến nhận phòng…"></textarea></label>
<button class="btn">Gửi yêu cầu thuê phòng</button></form>
<?php endif; ?>
</aside></div></main>
<script>
document.querySelectorAll('.thumbs img').forEach(image => {
  image.parentElement.onclick=()=>{
    const cover=document.getElementById('cover');
    cover.src=image.src;
    cover.alt=image.alt;
    document.getElementById('caption').textContent=image.title;
  };
});
</script>
<?php include __DIR__.'/../components/footer.php'; ?>
