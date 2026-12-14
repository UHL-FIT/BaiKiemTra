const viewButtons = document.querySelectorAll('[data-view]');
viewButtons.forEach(button => {
  button.addEventListener('click', () => {
    document.querySelector('#roomGrid').classList.toggle('as-list', button.dataset.view === 'list');
    viewButtons.forEach(b => b.setAttribute('aria-pressed', String(b === button)));
  });
});

document.querySelectorAll('.search-field select').forEach(select => {
  select.addEventListener('change', () => {
    if (select.value !== 'custom') return;
    const price = select.name === 'max_price';
    const input = document.createElement('input');
    input.type = 'number';
    input.min = price ? 1 : 0.1;
    input.step = price ? 1 : 0.1;
    input.placeholder = price ? 'Tối đa (đ)' : 'Tối thiểu (m²)';
    input.setAttribute('aria-label', input.placeholder);
    input.name = select.name;
    select.nextElementSibling.remove();
    select.replaceWith(input);
    input.focus();
  });
});
