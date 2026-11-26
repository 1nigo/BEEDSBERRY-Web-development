const STORAGE_KEY = 'beedsberryMessages';

function getMessages() {
  try {
    return JSON.parse(localStorage.getItem(STORAGE_KEY)) || [];
  } catch (e) {
    return [];
  }
}

function saveMessages(messages) {
  localStorage.setItem(STORAGE_KEY, JSON.stringify(messages));
}

function concernClass(concern) {
  const map = {
    'Custom Order': 'custom-order',
    'Bulk Order': 'bulk-order',
    'Product Inquiry': 'product-inquiry',
    'Complaint': 'complaint',
  };
  return map[concern] || 'other';
}

function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str || '';
  return div.innerHTML;
}

function render() {
  const grid = document.getElementById('messageGrid');
  const emptyState = document.getElementById('emptyState');
  const searchInput = document.getElementById('searchInput');
  const filterConcern = document.getElementById('filterConcern');
  if (!grid) return;

  const search = (searchInput && searchInput.value || '').toLowerCase().trim();
  const concernFilter = (filterConcern && filterConcern.value) || '';
  const messages = getMessages();

  document.getElementById('statTotal').textContent = messages.length;

  const todayStr = new Date().toDateString();
  const todayCount = messages.filter(m => new Date(m.date).toDateString() === todayStr).length;
  document.getElementById('statToday').textContent = todayCount;

  const counts = {};
  messages.forEach(m => { counts[m.concern] = (counts[m.concern] || 0) + 1; });
  const top = Object.keys(counts).sort((a, b) => counts[b] - counts[a])[0];
  document.getElementById('statTop').textContent = top || '—';

  const filtered = messages.filter(m => {
    const blob = `${m.firstName} ${m.lastName} ${m.email} ${m.message}`.toLowerCase();
    const matchesSearch = !search || blob.includes(search);
    const matchesConcern = !concernFilter || m.concern === concernFilter;
    return matchesSearch && matchesConcern;
  });

  grid.innerHTML = '';
  emptyState.style.display = messages.length === 0 ? 'block' : 'none';
  grid.style.display = messages.length === 0 ? 'none' : 'grid';

  filtered
    .slice()
    .sort((a, b) => new Date(b.date) - new Date(a.date))
    .forEach(m => {
      const isNew = new Date(m.date).toDateString() === todayStr;
      const card = document.createElement('div');
      card.className = `message-card ${isNew ? 'is-new' : ''}`;
      card.innerHTML = `
        <p class="msg-name">${escapeHtml(m.firstName)} ${escapeHtml(m.lastName)}</p>
        <p class="msg-email">${escapeHtml(m.email)}</p>
        <span class="msg-badge ${concernClass(m.concern)}">${escapeHtml(m.concern)}</span>
        <p class="msg-text">${escapeHtml(m.message)}</p>
        <div class="msg-footer">
          <span>${new Date(m.date).toLocaleString()}</span>
          <button class="msg-delete" data-id="${m.id}">Delete</button>
        </div>
      `;
      grid.appendChild(card);
    });

  grid.querySelectorAll('.msg-delete').forEach(btn => {
    btn.addEventListener('click', function () {
      if (!confirm('Delete this message?')) return;
      const remaining = getMessages().filter(m => String(m.id) !== this.dataset.id);
      saveMessages(remaining);
      render();
    });
  });
}

document.addEventListener('DOMContentLoaded', function () {
  render();

  const searchInput = document.getElementById('searchInput');
  const filterConcern = document.getElementById('filterConcern');
  const clearAllBtn = document.getElementById('clearAllBtn');

  if (searchInput) searchInput.addEventListener('input', render);
  if (filterConcern) filterConcern.addEventListener('change', render);
  if (clearAllBtn) {
    clearAllBtn.addEventListener('click', function () {
      if (!confirm('Clear ALL messages? This cannot be undone.ᐟ')) return;
      saveMessages([]);
      render();
    });
  }
});
