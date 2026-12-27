-- Mevcut kurulumda yalnız eski Üçlü Kanepe açıklaması eşleşirse güncellenir.
-- Yeni kurulumlar güncel data/urunler.json dosyasını kullanır.
SET NAMES utf8mb4;
UPDATE urunler
SET aciklama = 'Üç kişilik oturumuyla salon için bir seçenek. Geniş kolçakları ve yüksek ayakları var.'
WHERE id = 2 AND ad = 'Üçlü Kanepe'
  AND aciklama = 'Üç kişilik oturumuyla salon için bir seçenek. İnce kolçakları ve yüksek ayakları var.';
