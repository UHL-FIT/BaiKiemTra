const zoom = document.querySelector('#zoomPhoto');
if (zoom) {
  const dialog = document.querySelector('#lightbox');
  const mainPhoto = zoom.querySelector('img');
  const thumbs = [...document.querySelectorAll('.thumbnails button')];
  let current = 0;
  function syncPreview() {
    const large = dialog.querySelector('img');
    large.src = mainPhoto.src;
    large.alt = mainPhoto.alt;
    dialog.querySelector('#photoCaption').textContent = mainPhoto.alt + ' · ' + (current + 1) + '/' + (thumbs.length || 1);
  }
  if (thumbs.length) mainPhoto.alt = thumbs[0].querySelector('img').alt;
  function show(index) {
    if (!thumbs.length) return;
    current = (index + thumbs.length) % thumbs.length;
    thumbs.forEach((button, i) => button.setAttribute('aria-pressed', String(current === i)));
    mainPhoto.src = thumbs[current].querySelector('img').src;
    mainPhoto.alt = thumbs[current].querySelector('img').alt;
    syncPreview();
    document.querySelector('#photoIndex').textContent = current + 1;
  }
  thumbs.forEach((button, index) => button.addEventListener('click', () => show(index)));
  zoom.addEventListener('click', () => {
    syncPreview();
    dialog.showModal();
  });
  dialog.addEventListener('click', event => {
    if (event.target === dialog || event.target.closest('#closePhoto')) dialog.close();
    if (event.target.closest('#prevPhoto')) show(current - 1);
    if (event.target.closest('#nextPhoto')) show(current + 1);
  });
  dialog.addEventListener('keydown', event => {
    if (event.key === 'ArrowLeft') show(current - 1);
    if (event.key === 'ArrowRight') show(current + 1);
  });
}
const copyPhone = document.querySelector('#copyPhone');
copyPhone?.addEventListener('click', async () => {
  try {
    await navigator.clipboard.writeText(copyPhone.dataset.phone);
    copyPhone.textContent = 'Đã chép';
  } catch { copyPhone.textContent = 'Hãy sao chép số bên cạnh'; }
});
