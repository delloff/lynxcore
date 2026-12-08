// Универсальная админка: сохранение, поиск, порядок, тосты
const table = document.getElementById('adminTable');
const saveBtn = document.getElementById('saveBtn');
const searchInput = document.getElementById('searchInput');
const toast = document.getElementById('toast');

// CSRF: токен из meta-тега
const CSRF = document.querySelector('meta[name="csrf"]')?.content || '';

// Автоматически добавляем токен во все POST-формы админки
document.querySelectorAll('form[method="post"]').forEach(f => {
  if (!f.querySelector('input[name=csrf_token]')) {
    const i = document.createElement('input');
    i.type = 'hidden'; i.name = 'csrf_token'; i.value = CSRF;
    f.appendChild(i);
  }
});

function showToast(msg, ok = true) {
  toast.textContent = msg;
  toast.style.borderColor = ok ? 'var(--toggle)' : '#c96a5a';
  toast.classList.add('show');
  setTimeout(() => toast.classList.remove('show'), 2500);
}

/* Поиск по таблице: значения полей + выбранная опция селекта */
if (searchInput && table) {
  searchInput.addEventListener('input', () => {
    const q = searchInput.value.toLowerCase().trim();
    table.querySelectorAll('tbody tr').forEach(tr => {
      let hay = '';
      tr.querySelectorAll('input, textarea').forEach(el => {
        hay += ' ' + (el.value || '').toLowerCase();
      });
      tr.querySelectorAll('select').forEach(sel => {
        const opt = sel.selectedOptions[0];
        hay += ' ' + sel.value + ' ' + (opt ? opt.textContent : '').toLowerCase();
      });
      tr.style.display = (q === '' || hay.includes(q)) ? '' : 'none';
    });
  });
}

/* Пометка "есть несохранённые изменения" */
let dirty = false;
function markDirty() {
  dirty = true;
  if (saveBtn) saveBtn.textContent = 'Сохранить *';
}
if (table) {
  table.addEventListener('input', markDirty);
  table.addEventListener('change', markDirty);
}
window.addEventListener('beforeunload', e => {
  if (dirty) { e.preventDefault(); e.returnValue = ''; }
});

/* Стрелки порядка */
document.querySelectorAll('.row-order button').forEach(btn => {
  btn.addEventListener('click', () => {
    const tr = btn.closest('tr');
    const input = tr.querySelector('input[name=order]');
    input.value = parseInt(input.value || 0, 10) + (btn.dataset.dir === 'up' ? -1 : 1);
    if (btn.dataset.dir === 'up' && tr.previousElementSibling) {
      tr.parentNode.insertBefore(tr, tr.previousElementSibling);
    } else if (btn.dataset.dir === 'down' && tr.nextElementSibling) {
      tr.parentNode.insertBefore(tr.nextElementSibling, tr);
    }
    markDirty();
  });
});

/* Сохранение всех строк одним запросом */
if (saveBtn && table) {
  saveBtn.addEventListener('click', async () => {
    const rows = [...table.querySelectorAll('tbody tr')].map(tr => {
      const row = { id: tr.dataset.id };
      tr.querySelectorAll('[name]').forEach(el => {
        row[el.name] = el.type === 'checkbox' ? el.checked : el.value;
      });
      return row;
    });
    saveBtn.disabled = true;
    try {
      const res = await fetch('/admin/api/save.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ table: table.dataset.table, rows, csrf_token: CSRF })
      });
      const j = await res.json();
      if (j.ok) {
        dirty = false;
        saveBtn.textContent = 'Сохранить';
        showToast('✅ Сохранено');
      } else {
        showToast('❌ ' + (j.error || 'Ошибка сохранения'), false);
      }
    } catch (e) {
      showToast('❌ Ошибка сети', false);
    }
    saveBtn.disabled = false;
  });
}