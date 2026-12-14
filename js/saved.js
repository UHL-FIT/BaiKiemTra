(() => {
  const storeKey = 'phongtro.saved.v1';
  const grid = document.querySelector('[data-saved-list]');
  const counter = document.querySelector('#savedCount');
  const notice = document.querySelector('#noSaved');
  let saved = new Set();
  function read() {
    try {
      saved = new Set(JSON.parse(localStorage.getItem(storeKey) || '[]'));
    } catch { /* Duyệt riêng tư vẫn có thể lưu trong trang hiện tại. */ }
    render();
  }
  function render() {
    document.querySelectorAll('[data-save]').forEach(button => {
      const active = saved.has(button.dataset.save);
      button.setAttribute('aria-pressed', String(active));
      button.title = active ? 'Bỏ lưu phòng' : 'Lưu phòng';
      button.setAttribute('aria-label', button.title);
    });
    counter.textContent = saved.size;
    counter.hidden = !saved.size;
    if (!grid) return;
    let shown = 0;
    grid.querySelectorAll('[data-room]').forEach(card => {
      card.hidden = !saved.has(card.dataset.room);
      if (!card.hidden) shown++;
    });
    grid.hidden = !shown;
    notice.hidden = !!shown;
    document.querySelector('#resultCount').textContent = shown;
  }
  document.querySelectorAll('[data-save]').forEach(button => {
    button.addEventListener('click', () => {
      const id = button.dataset.save;
      if (saved.has(id)) saved.delete(id);
      else saved.add(id);
      try { localStorage.setItem(storeKey, JSON.stringify([...saved])); }
      catch { alert('Trình duyệt không cho phép lưu phòng trên thiết bị này.'); }
      render();
    });
  });
  read();
  window.addEventListener('storage', read);
  window.addEventListener('pageshow', read);
})();
