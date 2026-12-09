-- lynxcore 005: служебные страницы стали редактируемыми записями pages

-- 1. Убираем SEO-сироты: записи page, у которых нет живой страницы
DELETE sm FROM seo_meta sm
LEFT JOIN pages p ON p.id = sm.entity_id
WHERE sm.entity_type = 'page' AND p.id IS NULL;

-- 2. Убираем NULL-дубли служебных типов: оставляем только самую свежую запись каждого типа
DELETE sm FROM seo_meta sm
JOIN seo_meta keep
  ON  keep.entity_type = sm.entity_type
  AND keep.entity_id IS NULL
  AND sm.entity_id IS NULL
  AND keep.id > sm.id
WHERE sm.entity_type IN ('home','uslugi','prices','gallery');

-- 3. Создаём служебные страницы
INSERT INTO pages (title, slug, content, show_in_menu, menu_order, published)
SELECT 'Главная', 'home', '', 0, 0, 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM pages WHERE slug = 'home');
INSERT INTO pages (title, slug, content, show_in_menu, menu_order, published)
SELECT 'Все услуги', 'uslugi', '', 0, 0, 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM pages WHERE slug = 'uslugi');
INSERT INTO pages (title, slug, content, show_in_menu, menu_order, published)
SELECT 'Цены', 'prices', '', 0, 0, 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM pages WHERE slug = 'prices');
INSERT INTO pages (title, slug, content, show_in_menu, menu_order, published)
SELECT 'Галерея', 'gallery', '', 0, 0, 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM pages WHERE slug = 'gallery');

-- 4. Переносим оставшиеся SEO-поля со старых типов на новые записи pages
UPDATE seo_meta SET entity_type='page', entity_id=(SELECT id FROM pages WHERE slug='home')    WHERE entity_type='home';
UPDATE seo_meta SET entity_type='page', entity_id=(SELECT id FROM pages WHERE slug='uslugi')  WHERE entity_type='uslugi';
UPDATE seo_meta SET entity_type='page', entity_id=(SELECT id FROM pages WHERE slug='prices')  WHERE entity_type='prices';
UPDATE seo_meta SET entity_type='page', entity_id=(SELECT id FROM pages WHERE slug='gallery') WHERE entity_type='gallery';