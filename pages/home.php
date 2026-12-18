<?php
require_once __DIR__ . '/../config/auth.php';
$keyword = input_text($_GET,'keyword');
$filters = ['min_price'=>'Giá từ', 'max_price'=>'Giá đến', 'min_area'=>'Diện tích từ', 'max_area'=>'Diện tích đến'];
$values = [];
$where = ['deleted_at IS NULL'];
$params = [];
$error = '';
if (mb_strlen($keyword)>255) $error='Địa điểm quá dài.';
if ($keyword !== '') {
    $where[] = 'LOCATE(?,address)>0';
    $params[] = $keyword;
}
foreach ($filters as $key=>$label) {
    $raw = input_text($_GET,$key);
    $values[$key] = $raw;
    if ($raw==='') continue;
    $price = str_ends_with($key,'price');
    if (!preg_match($price ? '/^[0-9]{1,10}$/D' : '/^[0-9]{1,7}(\.[0-9])?$/D', $raw)) {
        $error='Nhập giá hoặc diện tích hợp lệ, không dùng dấu phân cách hàng nghìn.';
        continue;
    }
    $where[] = ($price?'price':'area') . (str_starts_with($key,'min')?'>=':'<=') . '?';
    $params[] = $raw;
}
foreach (['price','area'] as $field) {
    $low=$values['min_'.$field];
    $high=$values['max_'.$field];
    if ($low!=='' && $high!=='' && (float)$low>(float)$high) $error='Giới hạn dưới không được lớn hơn giới hạn trên.';
}
$rooms=[];
if (!$error) {
    $stmt=$conn->prepare('SELECT id,room_code,address,area,max_people,price,image,status FROM rooms WHERE '.implode(' AND ',$where)." ORDER BY (status='available') DESC, id DESC");
    $stmt->execute($params);
    $rooms=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
$page_title='Tìm phòng trọ · PhòngTrọ';
include __DIR__.'/../components/header.php';
?>
<main>
<section class="hero">
<h1>Tìm phòng trọ</h1>
<form action="home.php" class="filters" method="get">
<label>Địa điểm<input name="keyword" maxlength="255" value="<?= e($keyword) ?>" placeholder="Đường, quận, thành phố"></label>
<?php foreach ($filters as $k=>$label): $money=str_ends_with($k,'price'); ?>
<label><?= $label ?> (<?= $money?'đ':'m²' ?>)<input name="<?= $k ?>" type="number" step="<?= $money?'1':'0.1' ?>" min="0" value="<?= e($values[$k]) ?>" placeholder="<?= str_starts_with($k,'min')?'Tối thiểu':'Tối đa' ?>"></label>
<?php endforeach ?>
<button class="btn"><?= icon('search') ?>Tìm kiếm</button>
</form>
</section>
<div class="row heading"><h2><?= $params?'Kết quả tìm kiếm':'Danh sách phòng trọ' ?> <small><?= count($rooms) ?></small></h2>
<?php if ($params || $error): ?><a href="home.php">Xóa bộ lọc</a><?php endif ?></div>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div>
<?php elseif (!$rooms): ?><div class="panel empty"><?= $params?'Không có phòng phù hợp. Hãy thử thay đổi khoảng giá hoặc địa điểm.':'Chưa có tin cho thuê nào.' ?></div>
<?php else: ?><div class="grid">
<?php foreach ($rooms as $r): ?>
<a class="room" href="room_detail.php?id=<?= $r['id'] ?>">
<div class="pic"><img loading="lazy" src="<?= e(room_image_url($r['image'])) ?>" alt="Phòng <?= e($r['room_code']) ?>">
<span class="tag <?= e($r['status']) ?>"><?= $r['status']==='available'?'Còn trống':'Đã thuê' ?></span></div>
<div class="info"><div class="row"><h3>Phòng <?= e($r['room_code']) ?></h3><strong><?= format_price($r['price']) ?><small> / tháng</small></strong></div>
<p><?= icon('pin',17) ?><?= e($r['address']) ?></p><div class="facts"><?= icon('area',18) ?> <?= format_area($r['area']) ?> m² <?= icon('users',18) ?> Tối đa <?= (int)$r['max_people'] ?> người</div></div>
</a>
<?php endforeach; ?></div><?php endif; ?>
</main>
<?php include __DIR__.'/../components/footer.php'; ?>
