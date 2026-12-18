<?php
require_once __DIR__.'/../config/auth.php';
require_role('admin');
$roles=['student'=>'Sinh viên','landlord'=>'Chủ trọ','admin'=>'Quản trị viên'];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    require_post();
    $id=positive_id($_POST['id']??null);
    $action=input_text($_POST,'action');
    try {
        $conn->begin_transaction();
        $get=$conn->prepare("SELECT role,is_locked,auth_version FROM users WHERE id=? FOR UPDATE");
        $get->execute([$id]);
        $target=$get->get_result()->fetch_assoc();
        if (!$target || $id==current_user_id() || $target['role']==='admin')
            throw new DomainException('Không thể thay đổi tài khoản quản trị.');
        if ((string)$target['auth_version']!==input_text($_POST,'version'))
            throw new DomainException('Tài khoản đã thay đổi. Hãy kiểm tra lại.');
        $role=$target['role'];
        $locked=(int)$target['is_locked'];
        if ($action==='role') {
            $role=input_text($_POST,'role');
            if (!isset($roles[$role]) || $role===$target['role'])
                throw new DomainException('Hãy chọn vai trò mới.');
            $sql=$target['role']==='landlord'
                ? "SELECT id FROM rooms WHERE owner_id=? AND deleted_at IS NULL LIMIT 1 FOR UPDATE"
                : "SELECT id FROM rental_requests WHERE student_id=? AND status='pending' LIMIT 1 FOR UPDATE";
            $busy=$conn->prepare($sql);
            $busy->execute([$id]);
            if ($busy->get_result()->num_rows)
                throw new DomainException('Cần xử lý hết yêu cầu đang chờ hoặc tin đang quản lý trước khi đổi quyền.');
        } elseif ($action==='lock' || $action==='unlock') {
            $locked=(int)($action==='lock');
        } else throw new DomainException('Thao tác không hợp lệ.');
        $conn->prepare('UPDATE users SET role=?,is_locked=?,auth_version=auth_version+1 WHERE id=?')
            ->execute([$role,$locked,$id]);
        $conn->commit();
        set_flash('success','Đã cập nhật tài khoản. Phiên cũ sẽ hết hiệu lực.');
    } catch(Throwable $e) {
        $conn->rollback();
        flash_error($e);
    }
    redirect('pages/admin.php');
}
$users=$conn->query('SELECT id,full_name,email,role,is_locked,auth_version FROM users ORDER BY id DESC');
$page_title='Quản lý tài khoản · PhòngTrọ';
include __DIR__.'/../components/header.php';
?>
<main class="stack">
<h1>Quản lý tài khoản</h1>
<p><?= $users->num_rows ?> tài khoản · Tài khoản quản trị chỉ được xem tại đây.</p>
<?php foreach($users as $u): ?>
<section class="panel stack">
<h2><?= e($u['full_name']) ?></h2>
<p style="overflow-wrap:anywhere"><?= e($u['email']) ?> · <?= e($roles[$u['role']]) ?> · <strong><?= $u['is_locked']?'Đã khóa':'Đang hoạt động' ?></strong></p>
<?php if ($u['role']!=='admin'): ?>
<form method="post" style="display:flex;align-items:center;gap:12px;flex-wrap:wrap" onsubmit="return confirm('Xác nhận thay đổi tài khoản này?')">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
<input type="hidden" name="version" value="<?= (int)$u['auth_version'] ?>">
<select name="role" aria-label="Vai trò của <?= e($u['full_name']) ?>" style="width:auto">
<?php foreach($roles as $key=>$name): ?>
<option value="<?= $key ?>" <?= $key===$u['role']?'selected':'' ?>><?= $name ?></option>
<?php endforeach ?>
</select>
<button class="btn" name="action" value="role">Đổi quyền</button>
<button class="btn" style="background:<?= $u['is_locked']?'#18664b':'#96332b' ?>" name="action" value="<?= $u['is_locked']?'unlock':'lock' ?>"><?= $u['is_locked']?'Mở khóa':'Khóa tài khoản' ?></button>
</form>
<?php endif ?>
</section>
<?php endforeach ?>
</main>
<?php include __DIR__.'/../components/footer.php'; ?>