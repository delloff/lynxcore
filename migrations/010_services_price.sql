-- lynxcore 010: цена услуги «от» + единица измерения (шт / час / м²)
-- price_from = 0 означает «цена не указана»
ALTER TABLE services ADD COLUMN price_from DECIMAL(10,2) NOT NULL DEFAULT 0;
ALTER TABLE services ADD COLUMN unit VARCHAR(32) NOT NULL DEFAULT '';