# İnegöl Mobilya V1.3 geri dönüş

V1.2 uygulaması, web dizini ve veritabanı bağımsız kalır. V1.3’ü kapatmak için web girişini özel ev dizinine taşıyın. Ürün ve yorum verisini içeren V1.3 veritabanı ve özel uygulama inceleme için saklanır.

```bash
set -euo pipefail
umask 077
V13_WEB="$HOME/public_html/projeler/inegol-v13"
test -d "$V13_WEB" && test ! -L "$V13_WEB"
HOLD="$(mktemp -d "$HOME/inegol-v13-kapali.XXXXXX")"
mv -T -n "$V13_WEB" "$HOLD/web"
test ! -e "$V13_WEB"
printf 'V1.3 web dosyaları özel dizinde: %s\n' "$HOLD"
```

V1.2’nin mevcut adresinden parola korumasını, ana sayfayı ve yönetici erişimini doğrulayın. V1.3’te kurulum sonrasında eklenen yorumları ve manuel düzeltmeleri gerekirse ayrıca yedekleyin. V1.2 üzerine SQL içe aktarmayın. V1.3 yeniden açılacaksa özel uygulama, V1.3 veritabanı ve Basic Auth korumasını doğruladıktan sonra web girişini yeniden konumlandırın. Migration tabloları yalnız V1.3 kopyasındadır ve geri dönüş sırasında silinmeleri gerekmez.
