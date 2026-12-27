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
