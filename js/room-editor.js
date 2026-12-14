const priceField = document.querySelector('#price');
const hint = document.querySelector('#feeHint');
const capacity = document.querySelector('#max_people');
function updateRent() {
  const price = priceField.valueAsNumber;
  const total = price * Number(hint.dataset.months);
  const fee = Math.round(total * Number(hint.dataset.rate));
  const money = amount => amount.toLocaleString('vi-VN') + 'đ';
  hint.textContent = price > 0
    ? 'Khách trả trước ' + money(total) + '. Sau phí ' + money(fee) + ', bạn nhận ' + money(total - fee) + '.'
    : 'Phí nền tảng ' + (Number(hint.dataset.rate) * 100) + '% khi thuê thành công.';
  if (price > 0 && capacity.validity.valid && capacity.valueAsNumber > 1) {
    hint.textContent += ' Nếu ở đủ ' + capacity.value + ' người, mỗi người thuê khoảng ' + money(Math.round(price / capacity.valueAsNumber)) + '/tháng.';
  }
}
priceField.addEventListener('input', updateRent);
capacity.addEventListener('input', updateRent);
updateRent();

const picker = document.querySelector('#room_image');
const oldPhotos = document.querySelector('#oldPhotos');
const preview = document.querySelector('#newPhotos');
const photoHint = document.querySelector('#photoHint');
let selected = [];
function renderPhotos() {
  const data = new DataTransfer();
  preview.replaceChildren();
  selected.forEach((file, index) => {
    data.items.add(file);
    const tile = document.createElement('div');
    const img = new Image();
    const url = URL.createObjectURL(file);
    img.onload = img.onerror = () => URL.revokeObjectURL(url);
    img.src = url;
    img.alt = 'Xem trước ảnh mới ' + (index + 1);
    const remove = document.createElement('button');
    remove.type = 'button';
    remove.textContent = 'Bỏ ảnh';
    remove.addEventListener('click', () => {
      selected.splice(index, 1);
      renderPhotos();
    });
    tile.append(img, remove);
    preview.appendChild(tile);
  });
  picker.files = data.files;
  const count = oldPhotos.querySelectorAll('input:not(:checked)').length + selected.length;
  let error = '';
  if (count > 6 || count < 1) error = 'Hãy chọn từ 1 đến 6 ảnh.';
  if (selected.some(file => file.size > 5 * 1024 * 1024)) error = 'Mỗi ảnh không được vượt quá 5 MB.';
  picker.setCustomValidity(error);
  photoHint.textContent = count + '/6 ảnh. ' + error;
}
picker.addEventListener('change', () => {
  selected.push(...picker.files);
  renderPhotos();
});
oldPhotos.addEventListener('change', renderPhotos);
renderPhotos();
