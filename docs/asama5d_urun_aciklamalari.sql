-- Yalnız bilinen eski açıklamalar eşleşirse güncellenir.
-- Üçlü Kanepe için ayrıca asama5bc_urun_aciklamasi.sql dosyasına bakın.
SET NAMES utf8mb4;

UPDATE urunler
SET aciklama = 'Altı çekmeceli şifonyerin üst yüzeyi günlük eşyalar için de kullanılabilir. Duvara sabitleme aparatı dahildir.'
WHERE id = 6 AND ad = 'Şifonyer'
  AND aciklama = 'Dört çekmeceli şifonyerin üst yüzeyi günlük eşyalar için de kullanılabilir. Duvara sabitleme aparatı dahildir.';

UPDATE urunler
SET aciklama = 'Kapaklı bölümleri ve üstte iki çekmecesi var. Servis tabaklarını ve masa örtülerini bir arada tutar.'
WHERE id = 9 AND ad = 'Konsol'
  AND aciklama = 'Kapaklı bölümleri ve ortada bir çekmecesi var. Servis tabaklarını ve masa örtülerini bir arada tutar.';
