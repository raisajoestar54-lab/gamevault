ALTER TABLE games ADD COLUMN developer VARCHAR(100) NULL AFTER genre;
ALTER TABLE games ADD COLUMN publisher VARCHAR(100) NULL AFTER developer;
ALTER TABLE games ADD COLUMN tanggal_rilis DATE NULL AFTER publisher;
ALTER TABLE games ADD COLUMN spek_min TEXT NULL AFTER tanggal_rilis;
ALTER TABLE games ADD COLUMN spek_rekomendasi TEXT NULL AFTER spek_min;
