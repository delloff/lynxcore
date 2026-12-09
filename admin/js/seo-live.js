(function () {
  const t = document.getElementById('seoTitle');
  const d = document.getElementById('seoDesc');
  if (!t || !d) return;

  const tc = document.getElementById('seoTitleCount');
  const dc = document.getElementById('seoDescCount');
  const pT = document.getElementById('seoPTitle');
  const pU = document.getElementById('seoPUrl');
  const pD = document.getElementById('seoPDesc');
  const autogen = document.getElementById('seoAutogen');
  const nameInput = document.querySelector('[name="title"]');
  const slugInput = document.querySelector('[name="slug"]');
  const DOMAIN = document.querySelector('.seo-preview')?.dataset.domain || '';
  const LIMIT_T = 70;
  const LIMIT_D = 160;

  function render() {
    const tv = t.value;
    const dv = d.value;

    // обратный отсчёт
    tc.textContent = 'осталось ' + (LIMIT_T - tv.length);
    tc.style.color = tv.length > LIMIT_T ? '#ff6b6b' : (tv.length > 0 ? 'var(--toggle)' : 'var(--muted)');
    dc.textContent = 'осталось ' + (LIMIT_D - dv.length);
    dc.style.color = dv.length > LIMIT_D ? '#ff6b6b' : (dv.length > 0 ? 'var(--toggle)' : 'var(--muted)');

    // живое превью сниппета
    pT.textContent = tv || (nameInput && nameInput.value ? nameInput.value : 'Заголовок страницы');
    pU.textContent = 'https://' + DOMAIN + '/' + (slugInput && slugInput.value ? slugInput.value + '/' : '');
    pD.textContent = dv || 'Здесь появится описание — заполни meta description';
  }

  t.addEventListener('input', render);
  d.addEventListener('input', render);
  if (nameInput) nameInput.addEventListener('input', render);
  if (slugInput) slugInput.addEventListener('input', render);
  if (autogen) autogen.addEventListener('click', function () {
    if (nameInput) { t.value = nameInput.value; render(); }
  });
  render();
})();