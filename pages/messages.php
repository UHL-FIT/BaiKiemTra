<?php
require_once __DIR__ . '/../config/auth.php';
require_login();

$auth_user = current_user();
$uid       = (int)$auth_user['id'];

$sendError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cid = (int)($_POST['conversation_id'] ?? 0);
    $body = trim(mb_substr((string)($_POST['body'] ?? ''), 0, 2000));
    if (!verify_csrf() || !chat_get_conversation_for_user($conn,$cid,$auth_user)) {
        http_response_code(403);
        exit('Phiên không hợp lệ hoặc bạn không có quyền gửi tin. Vui lòng tải lại trang.');
    }
    [$file, $sendError] = chat_handle_upload($_FILES['attachment'] ?? null);
    if (!$sendError && !$file && $body === '') $sendError = 'Hãy nhập lời nhắn hoặc chọn tệp.';
    if (!$sendError) {
        chat_send($conn,$auth_user,$cid,$body,$file ?? [],(int)($_POST['seen'] ?? 0));
        header('Location: messages.php?c='.$cid, true, 303);
        exit;
    }
}

// Tạo hoặc mở nhanh cuộc trò chuyện trực tiếp với 1 người dùng (?with=ID&room=ROOM_ID)
$with_id     = isset($_GET['with']) ? (int)$_GET['with'] : 0;
$room_ctx_id = isset($_GET['room']) ? (int)$_GET['room'] : null;
$open_cid    = isset($_GET['c']) ? (int)$_GET['c'] : 0;
$want_support = !empty($_GET['support']);

if ($with_id > 0 && $with_id !== $uid && $auth_user['role'] !== 'admin') {
    $peer = chat_fetch_one($conn, 'SELECT id, role FROM users WHERE id = ? LIMIT 1', 'i', [$with_id]);
    if ($peer && $peer['role'] !== 'admin') {
        $valid_room = null;
        if ($room_ctx_id) {
            $r = chat_fetch_one($conn, 'SELECT id FROM rooms WHERE id = ? LIMIT 1', 'i', [$room_ctx_id]);
            $valid_room = $r ? (int)$r['id'] : null;
        }
        $open_cid = chat_get_or_create_direct($conn, $uid, $with_id, $valid_room);
    }
} elseif ($want_support && $auth_user['role'] !== 'admin') {
    $open_cid = chat_get_or_create_support($conn, $uid);
}

$conversations = chat_list_conversations($conn, $auth_user);

// Xác định hội thoại đang mở
$active_conv = null;
foreach ($conversations as $c) {
    if ($open_cid > 0 && (int)$c['id'] === $open_cid) {
        $active_conv = $c;
        break;
    }
}
if (!$active_conv && !empty($conversations)) {
    $active_conv = $conversations[0];
}

$initial_messages = [];
if ($active_conv) {
    $initial_messages = chat_fetch_messages($conn, (int)$active_conv['id'], 0, $auth_user);
    // Đã đọc xong trong active_conv -> cập nhật unread về 0 ngay
    foreach ($conversations as &$c) {
        if ((int)$c['id'] === (int)$active_conv['id']) {
            $c['unread'] = 0;
        }
    }
    unset($c);
}

$page_title = 'Tin nhắn & Hỗ trợ — PhòngTrọ';
$page_css   = ['chat.css'];
include __DIR__ . '/../components/header.php';
?>

<div class="chat-shell">
  <aside class="chat-sidebar">
    <div class="chat-sidebar-head">
      <h1><?= $auth_user['role'] === 'admin' ? 'Hỗ trợ khách hàng' : 'Tin nhắn & Hỗ trợ' ?></h1>
      <p>Gửi ảnh hoặc video tối đa 200MB</p>
      <input class="chat-search" id="convSearch" type="text" placeholder="Tìm cuộc trò chuyện...">
    </div>
    <div class="chat-conv-list" id="convList">
      <?php if (empty($conversations)): ?>
        <div style="padding:20px;text-align:center;color:var(--muted);font-size:13.5px;">
          Chưa có khách hàng nào nhắn hỗ trợ.
        </div>
      <?php else: ?>
        <?php foreach ($conversations as $c): ?>
          <?php
            $isActive = $active_conv && (int)$active_conv['id'] === (int)$c['id'];
            $isSupport = ($c['type'] === 'support' && $auth_user['role'] !== 'admin');
            $roleTag = $isSupport
                ? 'Trả lời tự động & Nhân viên'
                : ($c['peer_role'] === 'landlord' ? 'Chủ trọ' : 'Sinh viên');
          ?>
          <a class="chat-conv-item <?= $isActive ? 'active' : '' ?>"
             href="messages.php?c=<?= (int)$c['id'] ?>"
             data-conv-id="<?= (int)$c['id'] ?>"
             data-search="<?= e(mb_strtolower(($c['peer_name'] ?? '') . ' ' . ($c['room_code'] ?? ''), 'UTF-8')) ?>">
            <span class="chat-avatar <?= $isSupport ? 'support' : '' ?>">
              <?= $isSupport ? '🎧' : e(first_initial($c['peer_name'])) ?>
            </span>
            <div class="chat-conv-meta">
              <div class="chat-conv-top">
                <span class="chat-conv-name"><?= e($c['peer_name']) ?></span>
                <?php if ($c['unread'] > 0): ?>
                  <span class="chat-unread-pill"><?= (int)$c['unread'] ?></span>
                <?php endif; ?>
              </div>
              <div class="chat-conv-sub">
                <span><?php if (!empty($c['topic'])): ?><strong class="priority"><?= e(SUPPORT_LABELS[$c['topic']]) ?> · Chờ trả lời</strong><br><?php endif; ?>
                <?= e($roleTag) ?><?= !empty($c['room_code']) ? ' · P.' . e($c['room_code']) : '' ?></span>
              </div>
              <?php if ($c['preview'] !== ''): ?>
                <div class="chat-conv-sub"><?= e($c['preview']) ?></div>
              <?php endif; ?>
            </div>
          </a>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </aside>

  <section class="chat-main">
    <?php if (!$active_conv): ?>
      <div class="chat-empty">
        <h3>Chưa có cuộc trò chuyện nào</h3>
        <p>Khi sinh viên hoặc chủ trọ gửi yêu cầu hỗ trợ, cuộc trò chuyện sẽ xuất hiện ở cột bên trái.</p>
      </div>
    <?php else: ?>
      <?php
        $isSupportView = ($active_conv['type'] === 'support' && $auth_user['role'] !== 'admin');
        $headSub = $isSupportView
            ? 'Trả lời theo từ khóa · Báo sự cố cho quản trị viên'
            : (($active_conv['peer_role'] === 'landlord' ? 'Chủ trọ' : 'Sinh viên')
                . (!empty($active_conv['room_code']) ? ' · Đang trao đổi về phòng ' . $active_conv['room_code'] : ''));
      ?>
      <header class="chat-head">
        <div class="chat-head-left">
          <span class="chat-avatar <?= $isSupportView ? 'support' : '' ?>">
            <?= $isSupportView ? '🎧' : e(first_initial($active_conv['peer_name'])) ?>
          </span>
          <div>
            <h2><?= e($active_conv['peer_name']) ?></h2>
            <div class="chat-head-sub"><?= e($headSub) ?></div>
          </div>
        </div>
        <?php if (!empty($active_conv['room_id'])): ?>
          <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>pages/room_detail.php?id=<?= (int)$active_conv['room_id'] ?>">
            Xem phòng <?= e($active_conv['room_code']) ?>
          </a>
        <?php endif; ?>
      </header>

      <?php if ($active_conv['type'] === 'support'): ?>
        <?php $waiting = chat_fetch_one($conn, 'SELECT topic FROM support_queue WHERE conversation_id=?','i',[$active_conv['id']]); ?>
        <div id="queueStatus" aria-live="polite"><?php if ($waiting): ?>
          <div class="queue-note"><?= e(SUPPORT_LABELS[$waiting['topic']]) ?> · <?= $isSupportView ? 'Đã báo quản trị viên. Bạn có thể bổ sung thông tin tại đây.' : 'Chờ phản hồi. Gửi tin nhắn để tiếp nhận.' ?></div>
        <?php endif; ?></div>
      <?php endif; ?>
      <?php if ($isSupportView): ?>
        <div class="chat-quick-bar" id="quickChips">
          <button type="button" class="chat-quick-btn priority" data-q="Tôi cần báo lỗi thanh toán">Báo lỗi thanh toán</button>
          <button type="button" class="chat-quick-btn priority" data-q="Tôi yêu cầu kiểm tra hoàn tiền">Yêu cầu hoàn tiền</button>
          <button type="button" class="chat-quick-btn" data-q="Cách chia tiền khi ở ghép?">Ở ghép</button>
          <button type="button" class="chat-quick-btn" data-q="Cách thanh toán đặt thuê phòng?">Thanh toán</button>
          <button type="button" class="chat-quick-btn" data-q="Web giữ tiền trung gian như thế nào?">Web giữ tiền</button>
          <button type="button" class="chat-quick-btn" data-q="Nếu chủ trọ từ chối có được hoàn tiền không?">Chính sách hoàn tiền</button>
          <button type="button" class="chat-quick-btn" data-q="Phí 5% tính như thế nào?">Phí 5%</button>
          <button type="button" class="chat-quick-btn" data-q="Tôi muốn gửi video phòng">Gửi video</button>
          <button type="button" class="chat-quick-btn" data-q="Tôi muốn gặp nhân viên hỗ trợ">Gặp nhân viên</button>
        </div>
      <?php endif; ?>

      <div class="chat-messages" id="chatMessages" role="log" aria-live="polite">
        <?php foreach ($initial_messages as $m): ?>
          <div id="msg-<?= $m['id'] ?>" class="msg-row <?= $m['is_mine'] ? 'mine' : 'theirs' ?><?= $m['is_bot'] ? ' bot' : '' ?>">
            <?php if (!$m['is_mine']): ?><div class="msg-sender"><?= e($m['sender_name']) ?><?= $m['sender_role']==='admin' ? ' · Nhân viên' : '' ?></div><?php endif; ?>
            <div class="msg-bubble"><?php if ($m['body'] !== ''): ?><div><?= e($m['body']) ?></div><?php endif; ?><?php if ($m['attachment_url']): ?><div class="msg-media">
              <?php if ($m['attachment_type']==='video'): ?>
                <video controls preload="none" src="<?= e($m['attachment_url']) ?>"></video>
              <?php else: ?>
                <a target="_blank" rel="noopener" href="<?= e($m['attachment_url']) ?>"><img src="<?= e($m['attachment_url']) ?>" alt="<?= e($m['attachment_name']) ?>"></a>
              <?php endif; ?>
              <div class="msg-media-meta"><?= e($m['attachment_name'].' · '.$m['attachment_size_text']) ?></div>
            </div><?php endif; ?></div>
            <div class="msg-time"><?= e($m['time_label']) ?></div>
          </div>
        <?php endforeach; ?>
      </div>

      <form class="chat-composer" method="post" action="messages.php?c=<?= (int)$active_conv['id'] ?>" id="chatForm" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="conversation_id" id="convId" value="<?= (int)$active_conv['id'] ?>">
        <input type="hidden" name="seen" id="seen" value="<?= (int)(end($initial_messages)['id'] ?? 0) ?>">
        <div class="chat-error-bar <?= $sendError ? 'show' : '' ?>" id="chatError"><?= e($sendError) ?></div>
        <div class="chat-attach-preview" id="attachPreview">
          <span id="attachName"></span>
          <button type="button" class="btn btn-outline btn-sm" id="clearAttach">Bỏ chọn</button>
        </div>
        <div class="chat-input-row">
          <label class="chat-attach-btn" title="Gửi hình ảnh hoặc video (tối đa 200MB)">
            <input type="file" name="attachment" id="attachInput" accept="image/*,video/*" hidden>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
          </label>
          <textarea class="chat-textarea" name="body" id="msgBody" rows="1" maxlength="2000" placeholder="Nhập tin nhắn... (Enter để gửi, Shift+Enter xuống dòng)"><?= e($sendError ? $body : '') ?></textarea>
          <button class="btn" id="sendBtn" type="submit">Gửi</button>
        </div>
      </form>
    <?php endif; ?>
  </section>
</div>

<script src="<?= BASE_URL ?>js/messages.js" defer></script>
<?php include __DIR__ . '/../components/footer.php'; ?>
