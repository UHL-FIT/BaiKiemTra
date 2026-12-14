(() => {
  const $ = selector => document.querySelector(selector);
  const form = $('#chatForm'), box = $('#chatMessages'), search = $('#convSearch');
  function filter() {
    const term = search.value.toLowerCase().trim();
    document.querySelectorAll('.chat-conv-item').forEach(item => {
      item.style.display = item.textContent.toLowerCase().includes(term) ? '' : 'none';
    });
  }
  search.addEventListener('input', filter);
  let sending = false;
  if (form) {
    box.scrollTop = box.scrollHeight;
    const input = $('#msgBody'), file = $('#attachInput');
    input.addEventListener('keydown', event => {
      if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
        event.preventDefault();
        form.requestSubmit();
      }
    });
    file.onchange = () => {
      const selected = file.files[0];
      if (selected && selected.size > 200 * 1024 * 1024) {
        file.value = '';
        $('#chatError').textContent = 'Tệp vượt quá 200 MB.';
        $('#chatError').classList.add('show');
      } else $('#chatError').classList.remove('show');
      $('#attachPreview').classList.toggle('show', !!file.files.length);
      $('#attachName').textContent = file.files[0]?.name || '';
    };
    $('#clearAttach').onclick = () => { file.value = ''; file.onchange(); };
    document.querySelectorAll('[data-q]').forEach(btn => {
      btn.onclick = () => {
        const draft = input.value.trim();
        input.value = btn.dataset.q + (draft ? ' — ' + draft : '');
        if (draft || file.files.length) input.focus();
        else form.requestSubmit();
      };
    });
    form.onsubmit = event => {
      if (sending || (!input.value.trim() && !file.files.length)) return event.preventDefault();
      sending = true;
      $('#sendBtn').disabled = true;
      $('#sendBtn').textContent = 'Đang gửi…';
    };
  }
  // Đọc lại trang HTML để cập nhật tin mới, giữ nguyên bản nháp và video đang phát.
  const url = form ? 'messages.php?c=' + $('#convId').value : 'messages.php';
  let busy = false;
  setInterval(async () => {
    if (busy || sending || document.hidden) return;
    busy = true;
    try {
      const response = await fetch(url, {cache:'no-store'});
      if (!response.ok || response.redirected) return;
      const page = new DOMParser().parseFromString(await response.text(), 'text/html');
      if (!form && page.querySelector('#chatForm')) return location.reload();
      if (!form || sending || page.querySelector('#convId')?.value !== $('#convId').value) return;
      for (const selector of ['#convList','#queueStatus']) {
        const updated = page.querySelector(selector), old = $(selector);
        if (updated && old && old.innerHTML !== updated.innerHTML) old.replaceChildren(...updated.childNodes);
      }
      filter();
      const atEnd = box.scrollHeight - box.scrollTop - box.clientHeight < 90;
      page.querySelectorAll('.msg-row').forEach(row => {
        if (!document.getElementById(row.id)) box.appendChild(row);
      });
      $('#seen').value = page.querySelector('#seen').value;
      if (atEnd) box.scrollTop = box.scrollHeight;
    } catch {
      // Giữ bản nháp khi mất kết nối và thử lại ở lần kế tiếp.
    } finally { busy = false; }
  }, 4000);
})();
