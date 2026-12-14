<?php
// Dùng chung cho danh sách tìm kiếm và gợi ý trên trang chi tiết.
$available = $item['status'] === 'available' && room_slots($item) > 0;
$url = BASE_URL . 'pages/room_detail.php?id=' . (int)$item['id'];
if ($available && !empty($people) && $people <= room_slots($item)) {
    $url .= '&people=' . (int)$people;
}
$photo = room_image_url($item['image']);
?>
<article class="room-card" data-room="<?= (int)$item['id'] ?>">
  <a class="room-picture" href="<?= e($url) ?>" aria-label="Xem phòng <?= e($item['room_code']) ?>">
    <span class="photo-empty"><?= icon('camera',32) ?>Chưa có ảnh phòng</span>
    <?php if ($photo): ?>
      <img src="<?= e($photo) ?>" alt="Phòng <?= e($item['room_code']) ?> tại <?= e($item['address']) ?>" loading="lazy" onerror="this.hidden=true">
    <?php endif; ?>
    <span class="availability <?= $available ? 'open' : '' ?>"><?= $available ? 'Còn trống' : 'Đã thuê' ?></span>
    <?php if (!empty($item['extra_photos'])): ?>
      <span class="photo-count"><?= icon('camera',15) ?> <?= 1 + (int)$item['extra_photos'] ?></span>
    <?php endif; ?>
  </a>
  <button class="save-room" type="button" aria-pressed="false" aria-label="Lưu phòng <?= e($item['room_code']) ?>" data-save="<?= (int)$item['id'] ?>"><?= icon('heart',19) ?></button>
  <div class="room-copy">
    <div class="room-title">
      <h3><a href="<?= e($url) ?>">Phòng <?= e($item['room_code']) ?></a></h3>
      <div class="room-price"><?= e(format_price($item['price'])) ?><small> / tháng</small></div>
    </div>
    <p class="location"><?= icon('pin',16) ?> <?= e($item['address']) ?></p>
    <p class="room-intro"><?= e(room_description($item)) ?></p>
    <div class="room-facts">
      <?php if ($item['area']): ?><span><?= icon('area',17) ?> <?= e(format_area($item['area'])) ?> m²</span><?php endif; ?>
      <?php if ($item['max_people']): ?><span><?= icon('users',17) ?> <?= $available && $item['tenant_count'] ? 'Còn '.room_slots($item).' chỗ' : 'Tối đa '.(int)$item['max_people'].' người' ?></span><?php endif; ?>
      <a href="<?= e($url) ?>">Chi tiết <?= icon('arrow',16) ?></a>
    </div>
  </div>
</article>
