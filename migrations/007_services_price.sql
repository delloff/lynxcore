-- lynxcore 007: поле price для таблицы services
ALTER TABLE services ADD COLUMN price INT DEFAULT NULL AFTER image;