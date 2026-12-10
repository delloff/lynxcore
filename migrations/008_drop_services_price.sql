-- lynxcore 008: убираем дублирующее поле price из services (цены живут в tables price_*)
ALTER TABLE services DROP COLUMN price;