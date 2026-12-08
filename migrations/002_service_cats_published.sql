-- lynxcore 002: у категорий услуг появился признак публикации
ALTER TABLE service_cats
  ADD COLUMN published TINYINT(1) NOT NULL DEFAULT 1 AFTER description;