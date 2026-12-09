-- lynxcore 006: поле updated_at для таблицы pages
ALTER TABLE pages ADD COLUMN updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;