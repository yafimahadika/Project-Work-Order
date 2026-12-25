(() => {
  const form = document.getElementById('customerRequestForm');
  if (!form) return;

  const description = document.getElementById('requestDescription');
  const count = document.getElementById('descriptionCount');
  const photo = document.getElementById('requestPhoto');
  const uploadLabel = document.getElementById('uploadLabel');
  const uploadHint = document.getElementById('uploadHint');
  const submit = document.getElementById('submitRequest');

  const updateCount = () => {
    if (description && count) count.textContent = `${description.value.length} / 5000`;
  };

  description?.addEventListener('input', updateCount);
  updateCount();

  photo?.addEventListener('change', () => {
    const file = photo.files?.[0];
    if (!file) {
      photo.setCustomValidity('');
      uploadLabel.textContent = 'Pilih foto JPG, PNG, atau WebP';
      uploadHint.textContent = 'Maksimal 5 MB. Foto disimpan bersama laporan.';
      return;
    }

    const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    if (!allowedTypes.includes(file.type)) {
      photo.setCustomValidity('Foto harus berformat JPG, PNG, atau WebP.');
      uploadLabel.textContent = 'Format foto belum sesuai';
      uploadHint.textContent = 'Pilih foto JPG, PNG, atau WebP.';
      photo.reportValidity();
      return;
    }
    if (file.size > 5 * 1024 * 1024) {
      photo.setCustomValidity('Ukuran foto maksimal 5 MB.');
      uploadLabel.textContent = 'Ukuran foto terlalu besar';
      uploadHint.textContent = 'Pilih foto dengan ukuran maksimal 5 MB.';
      photo.reportValidity();
      return;
    }

    photo.setCustomValidity('');
    uploadLabel.textContent = file.name;
    uploadHint.textContent = `${(file.size / 1024 / 1024).toFixed(2)} MB · Foto akan disertakan pada laporan.`;
  });

  form.addEventListener('submit', (event) => {
    if (!form.reportValidity()) {
      event.preventDefault();
      return;
    }

    if (submit) {
      submit.disabled = true;
      submit.innerHTML = 'Mengirim laporan <span class="submit-spinner" aria-hidden="true"></span>';
    }
  });
})();
