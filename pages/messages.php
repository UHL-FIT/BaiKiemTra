<?php
require_once __DIR__ . '/../config/auth.php';
require_login();

$auth_user = current_user();
$uid       = (int)$auth_user['id'];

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
                <span><?= e($roleTag) ?><?= !empty($c['room_code']) ? ' · P.' . e($c['room_code']) : '' ?></span>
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
            ? 'Trợ lý tự động trả lời ngay · Nhân viên hỗ trợ trực tuyến'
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

      <?php if ($isSupportView): ?>
        <div class="chat-quick-bar" id="quickChips">
          <button type="button" class="chat-quick-btn" data-q="Cách thanh toán đặt thuê phòng?">Thanh toán</button>
          <button type="button" class="chat-quick-btn" data-q="Web giữ tiền trung gian như thế nào?">Web giữ tiền</button>
          <button type="button" class="chat-quick-btn" data-q="Nếu chủ trọ từ chối có được hoàn tiền không?">Hoàn tiền</button>
          <button type="button" class="chat-quick-btn" data-q="Phí 5% tính như thế nào?">Phí 5%</button>
          <button type="button" class="chat-quick-btn" data-q="Tôi muốn gửi video phòng">Gửi video</button>
          <button type="button" class="chat-quick-btn" data-q="Tôi muốn gặp nhân viên hỗ trợ">Gặp nhân viên</button>
        </div>
      <?php endif; ?>

      <div class="chat-messages" id="chatMessages"></div>

      <form class="chat-composer" id="chatForm" enctype="multipart/form-data">
        <input type="hidden" id="csrfToken" value="<?= e(csrf_token()) ?>">
        <input type="hidden" id="convId" value="<?= (int)$active_conv['id'] ?>">
        <div class="chat-error-bar" id="chatError"></div>
        <div class="chat-progress" id="chatProgress"><div class="chat-progress-bar" id="chatProgressBar"></div></div>
        <div class="chat-attach-preview" id="attachPreview">
          <span id="attachName"></span>
          <button type="button" class="btn btn-outline btn-sm" id="clearAttach">Bỏ chọn</button>
        </div>
        <div class="chat-input-row">
          <label class="chat-attach-btn" title="Gửi hình ảnh hoặc video (tối đa 200MB)">
            <input type="file" id="attachInput" accept="image/*,video/*" hidden>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
          </label>
          <textarea class="chat-textarea" id="msgBody" rows="1" maxlength="2000" placeholder="Nhập tin nhắn... (Enter để gửi, Shift+Enter xuống dòng)"></textarea>
          <button class="btn" id="sendBtn" type="submit">Gửi</button>
        </div>
      </form>
    <?php endif; ?>
  </section>
</div>

<?php if ($active_conv): ?>
<script>
(function () {
  var MAX_BYTES = <?= (int)CHAT_MAX_UPLOAD_BYTES ?>;
  var convId    = <?= (int)$active_conv['id'] ?>;
  var initial   = <?= json_encode($initial_messages, JSON_UNESCAPED_UNICODE) ?>;
  var lastId    = 0;

  var box        = document.getElementById('chatMessages');
  var form       = document.getElementById('chatForm');
  var msgBody    = document.getElementById('msgBody');
  var attachIn   = document.getElementById('attachInput');
  var previewEl  = document.getElementById('attachPreview');
  var previewTxt = document.getElementById('attachName');
  var clearBtn   = document.getElementById('clearAttach');
  var errorEl    = document.getElementById('chatError');
  var progEl     = document.getElementById('chatProgress');
  var progBar    = document.getElementById('chatProgressBar');
  var sendBtn    = document.getElementById('sendBtn');
  var searchIn   = document.getElementById('convSearch');
  var sending    = false;

  function showError(msg) {
    if (!msg) { errorEl.classList.remove('show'); errorEl.textContent = ''; return; }
    errorEl.textContent = msg;
    errorEl.classList.add('show');
  }

  function formatSize(bytes) {
    if (bytes >= 1024 * 1024) return (bytes / 1024 / 1024).toFixed(1) + ' MB';
    if (bytes >= 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return bytes + ' B';
  }

  function nearBottom() {
    return box.scrollHeight - box.scrollTop - box.clientHeight < 120;
  }

  function renderMessage(m) {
    if (document.getElementById('msg-' + m.id)) return;
    lastId = Math.max(lastId, m.id);

    var row = document.createElement('div');
    row.id = 'msg-' + m.id;
    row.className = 'msg-row ' + (m.is_mine ? 'mine' : 'theirs') + (m.is_bot ? ' bot' : '');

    if (!m.is_mine) {
      var sender = document.createElement('div');
      sender.className = 'msg-sender';
      var roleText = m.is_bot ? '🤖 Trợ lý tự động'
        : (m.sender_role === 'admin' ? '🎧 ' + m.sender_name + ' (Nhân viên)' : m.sender_name);
      sender.textContent = roleText;
      row.appendChild(sender);
    }

    var bubble = document.createElement('div');
    bubble.className = 'msg-bubble';
    if (m.body) {
      var txt = document.createElement('div');
      txt.textContent = m.body;
      bubble.appendChild(txt);
    }
    if (m.attachment_url) {
      var media = document.createElement('div');
      media.className = 'msg-media';
      if (m.attachment_type === 'video') {
        var vid = document.createElement('video');
        vid.controls = true;
        vid.preload = 'metadata';
        vid.src = m.attachment_url;
        media.appendChild(vid);
      } else {
        var img = document.createElement('img');
        img.src = m.attachment_url;
        img.alt = m.attachment_name || 'Hình ảnh';
        img.addEventListener('click', function () { window.open(m.attachment_url, '_blank'); });
        media.appendChild(img);
      }
      if (m.attachment_name || m.attachment_size_text) {
        var meta = document.createElement('div');
        meta.className = 'msg-media-meta';
        meta.textContent = (m.attachment_name || '') + (m.attachment_size_text ? ' (' + m.attachment_size_text + ')' : '');
        media.appendChild(meta);
      }
      bubble.appendChild(media);
    }
    row.appendChild(bubble);

    var time = document.createElement('div');
    time.className = 'msg-time';
    time.textContent = m.time_label;
    row.appendChild(time);

    box.appendChild(row);
  }

  function appendList(list, forceScroll) {
    var shouldScroll = forceScroll || nearBottom();
    (list || []).forEach(renderMessage);
    if (shouldScroll) {
      box.scrollTop = box.scrollHeight;
    }
  }

  appendList(initial, true);

  attachIn.addEventListener('change', function () {
    showError('');
    var file = attachIn.files && attachIn.files[0];
    if (!file) { previewEl.classList.remove('show'); return; }
    if (file.size > MAX_BYTES) {
      attachIn.value = '';
      previewEl.classList.remove('show');
      showError('File "' + file.name + '" (' + formatSize(file.size) + ') vượt quá giới hạn 200MB.');
      return;
    }
    previewTxt.textContent = '📎 ' + file.name + ' (' + formatSize(file.size) + ')';
    previewEl.classList.add('show');
  });

  clearBtn.addEventListener('click', function () {
    attachIn.value = '';
    previewEl.classList.remove('show');
  });

  function sendMessage(customText) {
    if (sending) return;
    showError('');
    var text = typeof customText === 'string' ? customText : msgBody.value.trim();
    var file = attachIn.files && attachIn.files[0];
    if (!text && !file) return;

    var fd = new FormData();
    fd.append('csrf_token', document.getElementById('csrfToken').value);
    fd.append('conversation_id', convId);
    fd.append('after_id', lastId);
    fd.append('body', text);
    if (file) fd.append('attachment', file);

    sending = true;
    sendBtn.disabled = true;
    if (file) {
      progBar.style.width = '0%';
      progEl.classList.add('show');
    }

    var xhr = new XMLHttpRequest();
    xhr.open('POST', '<?= BASE_URL ?>pages/chat_api.php?action=send', true);
    xhr.upload.onprogress = function (e) {
      if (e.lengthComputable && file) {
        progBar.style.width = Math.round((e.loaded / e.total) * 100) + '%';
      }
    };
    xhr.onload = function () {
      sending = false;
      sendBtn.disabled = false;
      progEl.classList.remove('show');
      try {
        var res = JSON.parse(xhr.responseText);
        if (!res.ok) {
          showError(res.error || 'Không thể gửi tin nhắn.');
          return;
        }
        if (typeof customText !== 'string') msgBody.value = '';
        attachIn.value = '';
        previewEl.classList.remove('show');
        appendList(res.messages, true);
      } catch (err) {
        showError('Lỗi phản hồi từ máy chủ (có thể file vượt quá giới hạn upload).');
      }
    };
    xhr.onerror = function () {
      sending = false;
      sendBtn.disabled = false;
      progEl.classList.remove('show');
      showError('Mất kết nối khi gửi tin nhắn.');
    };
    xhr.send(fd);
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    sendMessage();
  });

  msgBody.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      sendMessage();
    }
  });

  var chips = document.getElementById('quickChips');
  if (chips) {
    chips.querySelectorAll('.chat-quick-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        sendMessage(btn.getAttribute('data-q'));
      });
    });
  }

  if (searchIn) {
    searchIn.addEventListener('input', function () {
      var q = searchIn.value.trim().toLowerCase();
      document.querySelectorAll('.chat-conv-item').forEach(function (el) {
        var hay = el.getAttribute('data-search') || '';
        el.style.display = (!q || hay.indexOf(q) !== -1) ? '' : 'none';
      });
    });
  }

  // Polling tin nhắn mới mỗi 2.5 giây
  setInterval(function () {
    if (document.hidden || sending) return;
    fetch('<?= BASE_URL ?>pages/chat_api.php?action=fetch&conversation_id=' + convId + '&after_id=' + lastId)
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res && res.ok && res.messages && res.messages.length) {
          appendList(res.messages, false);
        }
      })
      .catch(function () {});
  }, 2500);
})();
</script>
<?php endif; ?>

<?php include __DIR__ . '/../components/footer.php'; ?>
