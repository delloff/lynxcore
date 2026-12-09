(function(){
  // Универсальное подтверждение: форма с data-confirm="Текст" перехватывается
  let overlay = null;

  function build(){
    overlay = document.createElement('div');
    overlay.className = 'modal-overlay';
    overlay.innerHTML = `
      <div class="modal-card" role="dialog" aria-modal="true">
        <div class="modal-header">
          <div class="modal-icon">🗑</div>
          <div class="modal-title">Подтвердите удаление</div>
        </div>
        <div class="modal-text"></div>
        <div class="modal-actions">
          <button type="button" class="modal-btn modal-cancel">Отмена</button>
          <button type="button" class="modal-btn modal-btn-danger modal-ok">Удалить</button>
        </div>
      </div>`;
    document.body.appendChild(overlay);
    overlay.querySelector('.modal-cancel').addEventListener('click', close);
    overlay.querySelector('.modal-ok').addEventListener('click', () => {
      const f = overlay._form;
      close();
      if (f) { f._confirmed = true; f.submit(); }
    });
    overlay.addEventListener('click', e => { if (e.target === overlay) close(); });
    document.addEventListener('keydown', e => {
      if (!overlay || !overlay.classList.contains('show')) return;
      if (e.key === 'Escape') close();
      if (e.key === 'Enter') overlay.querySelector('.modal-ok').click();
    });
  }

  function close(){
    overlay.classList.remove('show');
    overlay._form = null;
  }

  document.addEventListener('submit', function(e){
    const form = e.target;
    if (form._confirmed) return;          // пропускаем повторный submit после подтверждения
    const text = form.getAttribute('data-confirm');
    if (!text) return;
    e.preventDefault();
    if (!overlay) build();
    overlay._form = form;
    // текст может содержать <b>...</b> — вставляем как HTML
    overlay.querySelector('.modal-text').innerHTML = text;
    overlay.classList.add('show');
    overlay.querySelector('.modal-ok').focus();
  });
})();