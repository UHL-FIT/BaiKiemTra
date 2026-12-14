const form = document.querySelector('#bookingForm');
if (form) {
  const input = document.querySelector('#occupants');
  const more = document.querySelector('#more');
  const less = document.querySelector('#less');
  const names = document.querySelector('#names');
  const monthly = Number(form.dataset.monthly);
  const total = Number(form.dataset.total);
  const money = amount => amount.toLocaleString('vi-VN') + 'đ';
  function share(amount, n) {
    const base = Math.floor(amount / n);
    return amount % n ? money(base) + ' – ' + money(base + 1) : money(base);
  }
  function update() {
    const count = input.valueAsNumber;
    more.disabled = count >= Number(input.max);
    less.disabled = count <= 1;
    if (!input.validity.valid) return;
    document.querySelector('#rentPerPerson').textContent = share(monthly, count);
    document.querySelector('#payPerPerson').textContent = share(total, count);
    document.querySelector('#rounding').hidden = !(total % count || monthly % count);
    if (!names) return;
    document.querySelector('#roommates').hidden = count === 1;
    while (names.children.length < count - 1) {
      const number = names.children.length + 2;
      const field = document.createElement('input');
      field.name = 'roommates[' + number + ']';
      field.placeholder = 'Họ tên người thứ ' + number;
      field.setAttribute('aria-label', field.placeholder);
      field.maxLength = 100;
      names.appendChild(field);
    }
    [...names.children].forEach((field, i) => {
      field.hidden = field.disabled = i + 2 > count;
    });
  }
  more.addEventListener('click', () => { input.stepUp(); update(); });
  less.addEventListener('click', () => { input.stepDown(); update(); });
  input.addEventListener('input', update);
  window.addEventListener('pageshow', update);
  update();
}
