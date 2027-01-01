-- lynxcore 011: источник заявки — страница, с которой отправлена форма
ALTER TABLE requests ADD COLUMN source VARCHAR(255) NOT NULL DEFAULT '';