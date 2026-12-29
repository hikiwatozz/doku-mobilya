# Aşama 10A SQL geçişi ve geri dönüş

İzole veritabanında, V1.2 şeması üzerine asama10a-analiz.sql dosyasını uygulayın. Üretim geçişinde önce tutarlı bir veritabanı yedeği alın ve migration'ı PHP dosyalarından önce çalıştırın. Mevcut kurulumda import.php çalıştırmayın. Önceki yorumlara analiz kaydı eklenmez. Yönetim ekranı bu kayıtları motoru bilinmeyen olarak sayar.

Başarılı yeni yorumda analiz kaydı yorumla aynı işlemde yazılır. Analiz süreleri teknik hata olduğunda yedeğe geçişi de kapsar. Tarihler UTC'dir. İsteğe bağlı INEGOL_ANALIZ_LOG_DIR mutlak yolu web kökünden bağımsız, Unix'te 0700 izinli bir dizini seçer. Varsayılan özel dizin, 9D yerleşimindeki inegol-bert/ozel dizinidir. Günlük 64 KiB sınırında yeniden başlar. Günlük yazılamasa da başarılı yorum ve veritabanı metadatası kaydedilir.

Geri dönüşte önce 10A PHP dosyalarını önceki sürümle değiştirin. Yeni tabloları arşiv olarak koruyun. Manuel etiketleri de geri almak gerekiyorsa 10A yönetim ekranından ilgili yorumların orijinal analizini, PHP dosyalarını geri almadan önce yükleyin. Böylece yorum metni, yeni yorumlar ve görünürlük geçmişi yerinde kalır. Toplu araç etkin manuel etiketleri atlar ve eski analiz yedekleriyle yeni manuel düzeltmelerin üzerine yazmayı reddeder.
