-- lynxcore 009: уникальные просмотры (посетитель + страница + день)
CREATE TABLE IF NOT EXISTS visit_uniques (
  date DATE NOT NULL,
  path VARCHAR(255) NOT NULL,
  vid CHAR(32) NOT NULL,
  PRIMARY KEY (date, path, vid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;