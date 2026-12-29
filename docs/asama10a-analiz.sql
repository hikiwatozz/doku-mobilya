-- Aşama 10A. Önce mevcut V1.2 veritabanının yedeğini alın.
-- Geçmiş yorumlar için motor, tarih veya süre tahmini yapılmaz.
CREATE TABLE IF NOT EXISTS yorum_analiz_kayitlari (
    yorum_id INT UNSIGNED NOT NULL PRIMARY KEY,
    motor ENUM('berturk_8b_int8','php_7b2','unknown') NOT NULL,
    model_surumu VARCHAR(32) NULL,
    sure_ms INT UNSIGNED NOT NULL,
    analiz_tarihi DATETIME(6) NOT NULL,
    fallback TINYINT UNSIGNED NOT NULL,
    hata_kodu VARCHAR(32) NULL,
    otomatik_sonuc JSON NOT NULL,
    KEY ix_yorum_analiz_tarih (analiz_tarihi, yorum_id),
    CONSTRAINT fk_yorum_analiz_kaydi FOREIGN KEY (yorum_id) REFERENCES yorumlar(id) ON DELETE CASCADE,
    CONSTRAINT chk_yorum_analiz_fallback CHECK (fallback IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS yorum_analiz_duzeltmeleri (
    yorum_id INT UNSIGNED NOT NULL PRIMARY KEY,
    orijinal_sonuc JSON NOT NULL,
    aktif TINYINT UNSIGNED NOT NULL,
    revizyon INT UNSIGNED NOT NULL,
    duzeltme_tarihi DATETIME(6) NOT NULL,
    gerekce VARCHAR(240) NULL,
    KEY ix_yorum_duzeltme_aktif_tarih (aktif, duzeltme_tarihi, yorum_id),
    CONSTRAINT fk_yorum_analiz_duzeltme FOREIGN KEY (yorum_id) REFERENCES yorumlar(id) ON DELETE CASCADE,
    CONSTRAINT chk_yorum_duzeltme_aktif CHECK (aktif IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
