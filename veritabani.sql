-- İnegöl Mobilya • Veritabanı şeması (B1)
-- Hedef: Yeni ve boş yerel MySQL 8.0+ / MariaDB 10.2+ veritabanı.
-- Bu dosya mevcut tabloları silmez (DROP TABLE içermez) ve veritabanı adı dayatmaz.

CREATE TABLE IF NOT EXISTS urunler (
    id INT UNSIGNED NOT NULL,
    ad VARCHAR(120) NOT NULL,
    kategori VARCHAR(60) NOT NULL,
    fiyat INT UNSIGNED NOT NULL,
    aciklama TEXT NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT chk_urunler_id CHECK (id BETWEEN 1 AND 12),
    CONSTRAINT chk_urunler_fiyat CHECK (fiyat > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS yorumlar (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    urun_id INT UNSIGNED NOT NULL,
    isim VARCHAR(50) NOT NULL,
    yorum VARCHAR(500) NOT NULL,
    puan TINYINT UNSIGNED NOT NULL,
    duygu VARCHAR(16) NOT NULL,
    kategoriler TEXT NOT NULL,
    sikayetler TEXT NOT NULL,
    tarih DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_yorumlar_urun_id (urun_id),
    INDEX idx_yorumlar_duygu (duygu),
    CONSTRAINT fk_yorumlar_urun
        FOREIGN KEY (urun_id) REFERENCES urunler (id)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,
    CONSTRAINT chk_yorumlar_puan CHECK (puan BETWEEN 1 AND 5),
    CONSTRAINT chk_yorumlar_duygu CHECK (duygu IN ('olumlu', 'olumsuz', 'notr', 'karisik'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT = 3001;

-- Son işlem geçerlidir. Yorumun özgün metni korunur.
CREATE TABLE IF NOT EXISTS yorum_islemleri (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 yorum_id INT UNSIGNED NOT NULL,
 gizli TINYINT NOT NULL,
 tarih DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX ix_islem (yorum_id,id),
 FOREIGN KEY (yorum_id) REFERENCES yorumlar(id),
 CHECK (yorum_id > 3000 AND gizli IN (0,1))
) ENGINE=InnoDB;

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
