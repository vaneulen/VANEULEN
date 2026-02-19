'use strict';
/* ============================================================
   VANEULEN – Admin JavaScript
   ============================================================ */

(function () {
  const dropZone     = document.getElementById('dropZone');
  const fileInput    = document.getElementById('fileInput');
  const previewGrid  = document.getElementById('previewGrid');
  const metaFields   = document.getElementById('metaFields');
  const uploadActions= document.getElementById('uploadActions');
  const uploadForm   = document.getElementById('uploadForm');
  const clearBtn     = document.getElementById('clearBtn');
  const submitBtn    = document.getElementById('submitBtn');
  const progressWrap = document.getElementById('uploadProgress');
  const progressFill = document.getElementById('progressFill');
  const progressText = document.getElementById('progressText');

  if (!dropZone) return;   // Nur auf Admin-Seite ausführen

  let selectedFiles = new DataTransfer();

  // ── Drag & Drop ───────────────────────────────────────────
  ['dragenter', 'dragover'].forEach(ev => {
    dropZone.addEventListener(ev, e => {
      e.preventDefault(); e.stopPropagation();
      dropZone.classList.add('drag-over');
    });
  });
  ['dragleave', 'dragend', 'drop'].forEach(ev => {
    dropZone.addEventListener(ev, e => {
      e.preventDefault(); e.stopPropagation();
      dropZone.classList.remove('drag-over');
    });
  });

  dropZone.addEventListener('drop', e => {
    const files = [...e.dataTransfer.files].filter(f => f.type.startsWith('image/'));
    addFiles(files);
  });

  dropZone.addEventListener('click', (e) => {
    if (e.target.tagName !== 'LABEL') fileInput.click();
  });

  fileInput.addEventListener('change', () => {
    addFiles([...fileInput.files]);
    fileInput.value = '';
  });

  // ── Add Files ─────────────────────────────────────────────
  function addFiles(files) {
    files.forEach(file => {
      if (!file.type.startsWith('image/')) return;
      if (file.size > 20 * 1024 * 1024) {
        showToast(`"${file.name}" ist zu groß (max. 20 MB).`, 'error');
        return;
      }
      selectedFiles.items.add(file);
      renderPreview(file, selectedFiles.files.length - 1);
    });
    updateUI();
  }

  function renderPreview(file, index) {
    const reader = new FileReader();
    reader.onload = e => {
      const item = document.createElement('div');
      item.className = 'preview-item';
      item.dataset.index = index;
      item.innerHTML = `
        <img src="${e.target.result}" alt="${file.name}">
        <button type="button" class="preview-remove" data-index="${index}" title="Entfernen">✕</button>
      `;
      item.querySelector('.preview-remove').addEventListener('click', () => removeFile(index));
      previewGrid.appendChild(item);
    };
    reader.readAsDataURL(file);
  }

  function removeFile(index) {
    const newDT = new DataTransfer();
    [...selectedFiles.files].forEach((f, i) => {
      if (i !== index) newDT.items.add(f);
    });
    selectedFiles = newDT;
    previewGrid.innerHTML = '';
    [...selectedFiles.files].forEach((f, i) => renderPreview(f, i));
    updateUI();
  }

  function updateUI() {
    const hasFiles = selectedFiles.files.length > 0;
    metaFields.style.display    = hasFiles ? 'flex' : 'none';
    uploadActions.style.display = hasFiles ? 'flex' : 'none';
  }

  // ── Clear ─────────────────────────────────────────────────
  clearBtn?.addEventListener('click', () => {
    selectedFiles    = new DataTransfer();
    previewGrid.innerHTML = '';
    updateUI();
  });

  // ── Submit with Progress ───────────────────────────────────
  uploadForm?.addEventListener('submit', e => {
    e.preventDefault();

    if (selectedFiles.files.length === 0) {
      showToast('Bitte wähle mindestens ein Foto aus.', 'error');
      return;
    }

    const formData = new FormData(uploadForm);
    // Eigene Datei-Liste verwenden (DataTransfer)
    formData.delete('photos[]');
    [...selectedFiles.files].forEach(f => formData.append('photos[]', f));

    // Fortschrittsanzeige
    submitBtn.disabled = true;
    progressWrap.style.display = 'flex';
    uploadActions.style.display = 'none';

    const xhr = new XMLHttpRequest();
    xhr.open('POST', 'upload.php');

    xhr.upload.addEventListener('progress', e => {
      if (e.lengthComputable) {
        const pct = Math.round((e.loaded / e.total) * 100);
        progressFill.style.width = pct + '%';
        progressText.textContent = `Wird hochgeladen… ${pct}%`;
      }
    });

    xhr.addEventListener('load', () => {
      if (xhr.status === 200 || xhr.responseURL.includes('uploaded=')) {
        window.location.href = xhr.responseURL || 'admin.php?uploaded=' + selectedFiles.files.length;
      } else {
        window.location.href = 'admin.php?error=' + encodeURIComponent('Upload fehlgeschlagen.');
      }
    });

    xhr.addEventListener('error', () => {
      window.location.href = 'admin.php?error=' + encodeURIComponent('Netzwerkfehler beim Upload.');
    });

    xhr.send(formData);
  });

  // ── Toast ─────────────────────────────────────────────────
  function showToast(msg, type = 'info') {
    const t = document.createElement('div');
    t.className = `alert alert-${type === 'error' ? 'error' : 'success'}`;
    t.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:9999;max-width:360px;animation:fadeUp .3s ease forwards';
    t.innerHTML = `<span>${msg}</span>`;
    document.body.appendChild(t);
    setTimeout(() => t.remove(), 4000);
  }

  // ── Auto-dismiss alerts ───────────────────────────────────
  document.querySelectorAll('.alert').forEach(el => {
    setTimeout(() => {
      el.style.transition = 'opacity .5s';
      el.style.opacity = '0';
      setTimeout(() => el.remove(), 500);
    }, 5000);
  });

})();
