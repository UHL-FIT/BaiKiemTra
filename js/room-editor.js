const picker = document.querySelector('#room_image');
const oldPhotos = document.querySelector('#oldPhotos');
const preview = document.querySelector('#newPhotos');
const photoHint = document.querySelector('#photoHint');
const labels = new WeakMap();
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
    const caption = document.createElement('input');
    caption.name = 'new_caption[]';
    caption.type = 'text';
    caption.maxLength = 80;
    caption.placeholder = 'Chú thích ảnh';
    caption.setAttribute('aria-label', 'Chú thích ảnh ' + (index + 1));
    caption.value = labels.get(file) || '';
    caption.addEventListener('input', () => labels.set(file, caption.value));
    tile.append(img, caption, remove);
    preview.appendChild(tile);
  });
  picker.files = data.files;
  const count = oldPhotos.querySelectorAll('input[type=checkbox]:not(:checked)').length + selected.length;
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
