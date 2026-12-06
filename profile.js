(() => {
  'use strict';
  const tabs = [...document.querySelectorAll('[data-profile-view]')];
  const panels = [...document.querySelectorAll('[data-profile-panel]')];
  function showView(name, updateUrl = true) {
    panels.forEach(panel => { const active = panel.dataset.profilePanel === name; panel.hidden = !active; panel.classList.toggle('is-active', active); });
    tabs.forEach(tab => tab.classList.toggle('active', tab.dataset.profileView === name));
    if (updateUrl && window.history && typeof window.history.pushState === 'function') { const url = new URL(window.location.href); url.searchParams.set('view', name); window.history.pushState({view:name}, '', url); }
  }
  tabs.forEach(tab => tab.addEventListener('click', (event) => {
    if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    showView(tab.dataset.profileView);
  }));
  const message = document.getElementById('photoUploadMessage');
  document.querySelectorAll('input[type="file"][data-photo-kind]').forEach(input => input.addEventListener('change', async () => {
    const file = input.files && input.files[0]; if (!file) return;
    if (!['image/jpeg','image/png','image/webp'].includes(file.type) || file.size > 4 * 1024 * 1024) {
      if (message) { message.textContent = 'Choose a JPG, PNG, or WebP image smaller than 4 MB.'; message.className = 'photo-upload-message is-error'; } input.value = ''; return;
    }
    const form = new FormData(); form.append('photo', file); form.append('kind', input.dataset.photoKind); form.append('csrf_token', input.dataset.csrf);
    if (message) { message.textContent = 'Uploading photo…'; message.className = 'photo-upload-message is-loading'; }
    try {
      const response = await fetch('upload-profile-photo.php', {method:'POST',body:form,headers:{'Accept':'application/json'}});
      const result = await response.json(); if (!response.ok || !result.success) throw new Error(result.message || 'Upload failed.');
      if (input.dataset.photoKind === 'cover') { const cover = document.querySelector('.profile-cover'); let img = cover.querySelector('.profile-cover-photo'); if (!img) { img = document.createElement('img'); img.className = 'profile-cover-photo'; img.alt = 'Cover photo'; cover.prepend(img); } img.src = result.url; }
      else {
        const current = document.getElementById('profileAvatarPreview');
        if (current.tagName === 'IMG') current.src = result.url;
        else { const img = document.createElement('img'); img.id='profileAvatarPreview'; img.className='profile-avatar-image'; img.alt='Profile photo'; img.src=result.url; current.replaceWith(img); }
      }
      if (message) { message.textContent = 'Photo updated successfully.'; message.className = 'photo-upload-message is-success'; }
    } catch (error) { if (message) { message.textContent = error.message || 'Unable to upload photo.'; message.className = 'photo-upload-message is-error'; } }
    finally { input.value = ''; }
  }));
  window.addEventListener('popstate', () => { const view = new URLSearchParams(window.location.search).get('view') || 'overview'; showView(panels.some(panel => panel.dataset.profilePanel === view) ? view : 'overview', false); });
  const initial = new URLSearchParams(window.location.search).get('view') || 'overview';
  showView(panels.some(panel => panel.dataset.profilePanel === initial) ? initial : 'overview', false);
})();
