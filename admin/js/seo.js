// Фильтр по типу
const typeFilter = document.getElementById('seoTypeFilter');
const searchInput = document.getElementById('searchInput');
const rows = document.querySelectorAll('#seoTable tbody tr');

function applyFilters() {
  const tVal = typeFilter.value ? typeFilter.value.split(',') : [];
  const q = (searchInput.value || '').toLowerCase();
  rows.forEach(tr => {
    const type = tr.dataset.type;
    const title = tr.dataset.title;
    const okType = tVal.length === 0 || tVal.includes(type);
    const okQ = q === '' || title.includes(q);
    tr.style.display = (okType && okQ) ? '' : 'none';
  });
}
typeFilter.addEventListener('change', applyFilters);
searchInput.addEventListener('input', applyFilters);

// Обновление статуса «заполнено/пусто» при вводе
document.querySelectorAll('#seoTable input, #seoTable textarea').forEach(inp => {
  inp.addEventListener('input', () => {
    const tr = inp.closest('tr');
    const t = tr.querySelector('[name=meta_title]').value.trim();
    const d = tr.querySelector('[name=meta_desc]').value.trim();
    tr.querySelector('.seo-status').innerHTML = (t || d)
      ? '<span style="color:var(--toggle)">✓ заполнено</span>'
      : '<span class="muted">— пусто</span>';
  });
});

// Сохранение
document.getElementById('seoSaveBtn').addEventListener('click', async () => {
  const csrf = document.querySelector('meta[name="csrf"]')?.content || '';
  const data = [];
  rows.forEach(tr => {
    data.push({
      type: tr.dataset.type,
      id: tr.dataset.id === '' ? null : parseInt(tr.dataset.id),
      title: tr.querySelector('[name=meta_title]').value,
      desc: tr.querySelector('[name=meta_desc]').value,
    });
  });
  const btn = document.getElementById('seoSaveBtn');
  btn.disabled = true; btn.textContent = 'Сохраняю…';
  try {
    const r = await fetch('/admin/api/seo-save.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({rows: data, csrf_token: csrf})
    });
    const j = await r.json();
    btn.textContent = j.ok ? '✓ Сохранено' : 'Ошибка';
    setTimeout(() => { btn.textContent = 'Сохранить все SEO-поля'; btn.disabled = false; }, 1800);
  } catch (e) {
    btn.textContent = 'Ошибка сети'; btn.disabled = false;
  }
});