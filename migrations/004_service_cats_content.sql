-- lynxcore 004: у категорий услуг появился редактируемый контент страницы
ALTER TABLE service_cats ADD COLUMN content MEDIUMTEXT NULL AFTER description;