# İnegöl Mobilya V1.3 kurulum

cPanel **MySQL Databases** ekranında yeni ve boş `CPANEL_USER_inegolv13` veritabanını oluşturun. V1.2’nin özel bağlantı ayarlarında kullanılan MySQL hesabına V1.3 üzerinde gerekli yetkileri verin. Kaynak veritabanı `CPANEL_USER_inegolv12` olarak kalır. ZIP’i, SQL’i ve `SHA256SUMS` dosyasını ev dizinindeki `inegol-11a-yukleme` klasörüne yükleyin.

Komutları aynı cPanel Terminal oturumunda, sırasıyla çalıştırın. Hata alırsanız sonraki adıma geçmeyin. SQL istemcileri parolayı gizli olarak sorar. Yedekten V1.3 açılışına kadar V1.2’ye yeni yazım yapılmayan bir zaman seçin. V1.2 veritabanı yazıma açık kalır ve içerik değişirse bütünlük denetimi durur.

## 1. V1.2 uygulama ve SQL yedeği

```bash
set -euo pipefail
umask 077
UPLOAD="$HOME/inegol-11a-yukleme"
PHP="/opt/cpanel/ea-php84/root/usr/bin/php"
PY="$HOME/inegol-bert/venv/bin/python"
ADAPTER="$HOME/inegol-bert/inegol-bert-cli"
ASSET="$HOME/inegol-bert/inegol-bert-test"
BERT_PRIVATE="$HOME/inegol-bert/ozel"
BERT_CFG="$BERT_PRIVATE/php-bert-direct.json"
V12_APP="$HOME/inegol-v12"
V12_WEB="$HOME/public_html/projeler/inegol-v12"
V13_APP="$HOME/inegol-v13"
V13_WEB="$HOME/public_html/projeler/inegol-v13"
DB_PREFIX="CPANEL_USER"
if [ "$DB_PREFIX" = CPANEL_USER ]; then DB_PREFIX="${HOME##*/}"; fi
V12_DB="${DB_PREFIX}_inegolv12"
V13_DB="${DB_PREFIX}_inegolv13"

test -x "$PHP"
test -x "$PY"
test -f "$V12_APP/baglanti.php"
test -f "$V12_APP/ayarlar.json"
test -f "$V12_WEB/.htaccess"
test "$V12_DB" != "$V13_DB"
for p in "$V13_APP" "$V13_WEB"; do
  test ! -e "$p" && test ! -L "$p" || { printf 'V1.3 hedefi kullanımda.\n' >&2; exit 1; }
done
"$PHP" -d display_errors=0 -r 'try {require $argv[1]; exit(veritabaniBaglantisiAc()->query("SELECT DATABASE()")->fetchColumn() === $argv[2] ? 0 : 1);} catch (Throwable) {exit(1);}' \
  "$V12_APP/baglanti.php" "$V12_DB"

DUMP="$(command -v mariadb-dump || command -v mysqldump)"
SQL="$(command -v mariadb || command -v mysql)"
read -r -p 'V1.2 okuyabilen ve V1.3 üzerinde yetkili MySQL kullanıcı adı: ' SQL_USER
test -n "$SQL_USER"
read -r -p 'MySQL sunucusu [localhost]: ' SQL_HOST
SQL_HOST="${SQL_HOST:-localhost}"
BACKUP="$(mktemp -d "$HOME/inegol-v12-yedek.XXXXXX")"
YONETIM12="$HOME/.inegol-yonetim-v11"
test -f "$YONETIM12"
"$PHP" -d display_errors=0 -r 'exit(password_get_info(trim((string) file_get_contents($argv[1])))["algoName"] === "unknown" ? 1 : 0);' "$YONETIM12"
tar -czf "$BACKUP/v12-uygulama.tar.gz" -C "$HOME" \
  inegol-v12 public_html/projeler/inegol-v12 "${YONETIM12##*/}"
tar -tzf "$BACKUP/v12-uygulama.tar.gz" >/dev/null
"$DUMP" -h "$SQL_HOST" -u "$SQL_USER" -p --default-character-set=utf8mb4 \
  --single-transaction --quick --skip-lock-tables --skip-add-drop-table \
  --skip-triggers --skip-events --skip-routines --no-tablespaces "$V12_DB" > "$BACKUP/v12-veri.sql"
test -s "$BACKUP/v12-veri.sql"
(cd "$BACKUP"; sha256sum v12-veri.sql v12-uygulama.tar.gz > SHA256SUMS; sha256sum -c SHA256SUMS)
printf 'Özel yedek dizini %s\n' "$BACKUP"
```

`YONETIM12`, standart 9D kurulumunun yönetici parola özeti dosyasıdır. Özel kurulumda farklı ad kullanıldıysa yürürlükteki özel dosya yolunu seçin. Bağlantı ayarı ve parola özetini içeren yedeği ev dizininde özel izinlerle tutun. Özel `.htpasswd` dosyası ve kaynak `.htaccess` yerinde kalır.

## 2. Paket bütünlüğü

```bash
(cd "$UPLOAD"; sha256sum -c SHA256SUMS; unzip -tq inegol-web-v13.zip)
STAGE="$(mktemp -d "$HOME/inegol-11a-hazirlik.XXXXXX")"
unzip -q "$UPLOAD/inegol-web-v13.zip" -d "$STAGE"
NEW_PRIVATE="$STAGE/inegol-v13"
NEW_WEB="$STAGE/public_html/projeler/inegol-v13"
CHECK="$NEW_PRIVATE/araclar/veri-kontrol.php"
test -f "$CHECK"
test -f "$NEW_PRIVATE/motor/yedek7b2/aday_php.json"
test "$(find "$NEW_WEB/assets/images/urunler" -maxdepth 1 -type f -name '*.webp' | wc -l)" -eq 24
```

## 3. Yeni ve boş veritabanı

```bash
install -m 600 "$V12_APP/baglanti.php" "$NEW_PRIVATE/baglanti.php"
"$PY" -B - "$V12_APP/ayarlar.json" "$NEW_PRIVATE/ayarlar.json" "$V12_DB" "$V13_DB" <<'PYTHON'
import json
import sys
from pathlib import Path

source, target = map(Path, sys.argv[1:3])
old, new = sys.argv[3:]
count = 0

def change(value):
    global count
    if isinstance(value, dict):
        return {key: change(item) for key, item in value.items()}
    if isinstance(value, list):
        return [change(item) for item in value]
    if value == old:
        count += 1
        return new
    return value

try:
    data = change(json.loads(source.read_text(encoding="utf-8-sig")))
    if count != 1:
        raise ValueError()
    with target.open("x", encoding="utf-8") as output:
        json.dump(data, output, ensure_ascii=False, indent=2)
        output.write("\n")
except Exception:
    sys.exit("Özel bağlantı ayarı güvenle kopyalanamadı.")
PYTHON
chmod 600 "$NEW_PRIVATE/ayarlar.json"
"$PHP" "$CHECK" "$NEW_PRIVATE" "$V13_DB" bos
"$PHP" "$CHECK" "$V12_APP" "$V12_DB" iz > "$BACKUP/v12-veri-izi.json"
"$PHP" -r '$r=json_decode(file_get_contents($argv[1]), true, 8, JSON_THROW_ON_ERROR); exit(($r["urunler"]["adet"] ?? 0) === 12 && ($r["yorumlar"]["adet"] ?? 0) > 0 ? 0 : 1);' "$BACKUP/v12-veri-izi.json"
```

## 4. Yedekten V1.3’e kopyalama

```bash
(cd "$BACKUP"; sha256sum -c SHA256SUMS)
"$PHP" "$CHECK" "$NEW_PRIVATE" "$V13_DB" bos
"$SQL" -h "$SQL_HOST" -u "$SQL_USER" -p --default-character-set=utf8mb4 \
  --database="$V13_DB" < "$BACKUP/v12-veri.sql"
"$PHP" "$CHECK" "$NEW_PRIVATE" "$V13_DB" iz > "$BACKUP/v13-kopya-izi.json"
cmp -s "$BACKUP/v12-veri-izi.json" "$BACKUP/v13-kopya-izi.json"
```

## 5. Migration ve veri bütünlüğü

```bash
"$SQL" -h "$SQL_HOST" -u "$SQL_USER" -p --default-character-set=utf8mb4 \
  --database="$V13_DB" < "$UPLOAD/migration-v13.sql"
"$PHP" "$CHECK" "$NEW_PRIVATE" "$V13_DB" iz > "$BACKUP/v13-veri-izi.json"
"$PHP" "$CHECK" "$V12_APP" "$V12_DB" iz > "$BACKUP/v12-son-iz.json"
cmp -s "$BACKUP/v12-son-iz.json" "$BACKUP/v12-veri-izi.json"
"$PY" -B - "$BACKUP/v12-veri-izi.json" "$BACKUP/v13-veri-izi.json" <<'PYTHON'
import json
import sys
from pathlib import Path

old, new = (json.loads(Path(arg).read_text(encoding="utf-8")) for arg in sys.argv[1:])
if any(new.get(table) != info for table, info in old.items()):
    sys.exit("Kaynak ile hedefin veri bütünlüğü farklı.")
for table in ("yorum_analiz_kayitlari", "yorum_analiz_duzeltmeleri"):
    if table not in new or (table not in old and new[table]["adet"] != 0):
        sys.exit("Migration tablolarında beklenmeyen veri.")
for table, info in new.items():
    print(f"{table}: {info['adet']}")
PYTHON
```

Karşılaştırma gerçek kayıt sayılarını ve sıralı satır özetlerini kapsar. Yorum metinleri, puanlar, mevcut analizler ve görünürlük geçmişi korunur. Kurulumda `import.php` ve toplu yeniden analiz aracı çalıştırılmaz.

## 6. Özel PHP ve BERT kontrolü

```bash
install -m 600 "$YONETIM12" "$NEW_PRIVATE/.yonetim-parola"
install -d -m 700 "$NEW_PRIVATE/oturumlar" \
  "$NEW_PRIVATE/oturumlar/ziyaretci" "$NEW_PRIVATE/oturumlar/yonetim"
"$PHP" -r 'exit(PHP_VERSION_ID >= 80400 && PHP_VERSION_ID < 80500 && function_exists("proc_open") && extension_loaded("mbstring") && extension_loaded("pdo_mysql") ? 0 : 1);'
test -r "$BERT_CFG"
test "$(stat -c '%a' "$BERT_PRIVATE")" = 700
"$PY" -B "$ADAPTER/bert_cli.py" --asset-dir "$ASSET" --check --production
INEGOL_BERT_DIRECT_CONFIG="$BERT_CFG" "$PHP" -r 'try {require $argv[1]; $r=bertAnalizEt("Koltuk çok rahat ama kargo üç hafta gecikti."); exit($r["duygu"] === "karisik" && $r["sikayetler"] === ["kargo"] ? 0 : 1);} catch (Throwable) {exit(1);}' \
  "$NEW_PRIVATE/lib/bert_analiz.php"
```

Python denetimi sabit 20 referansı ve model, tokenizer, karar eşiği dosyalarını doğrular. PHP kontrolü doğrudan BERT’i çağırır. Web girişleri varsayılan özel yapılandırmayı ev dizinindeki `inegol-bert/ozel/php-bert-direct.json` dosyasından bulur. V1.2 ile V1.3 aynı iki çıkarım yuvasını kullanır. Yönetici parola özeti özel uygulama dizininde ve oturum dosyaları V1.3’e ayrılmıştır.

## 7. Parola korumasını koruyarak açma

```bash
grep -Eiq '^[[:space:]]*AuthType[[:space:]]+Basic[[:space:]]*$' "$V12_WEB/.htaccess"
grep -Eiq '^[[:space:]]*Require[[:space:]]+valid-user[[:space:]]*$' "$V12_WEB/.htaccess"
"$PY" -B - "$V12_WEB/.htaccess" "$HOME/public_html" <<'PYTHON'
import os
import shlex
import sys
from pathlib import Path

config, web = map(Path, sys.argv[1:])
paths = []
for line in config.read_text(encoding="utf-8-sig").splitlines():
    if line.strip().lower().startswith("authuserfile "):
        fields = shlex.split(line, comments=True)
        if len(fields) != 2:
            sys.exit("Basic Auth parola dosyası doğrulanamadı.")
        paths.append(Path(fields[1]))
if len(paths) != 1 or not paths[0].is_absolute():
    sys.exit("Basic Auth parola dosyası doğrulanamadı.")
path = paths[0].resolve()
if path.is_relative_to(web.resolve()) or not path.is_file() or not os.access(path, os.R_OK):
    sys.exit("Basic Auth dosyasının özel konumunu ve izinlerini kontrol edin.")
PYTHON
if grep -Eiq '^[[:space:]]*(RewriteBase|RewriteRule|Redirect|RedirectMatch|ErrorDocument)[[:space:]].*inegol-v1[12]' "$V12_WEB/.htaccess"; then
  printf 'V1.3 öncesi sürüme bağlı URL kurallarını özel hazırlık kopyasında gözden geçirin.\n' >&2
  exit 1
fi
install -m 644 "$V12_WEB/.htaccess" "$NEW_WEB/.htaccess"
find "$NEW_WEB" -type d -exec chmod 755 {} +
find "$NEW_WEB" -type f -exec chmod 644 {} +
test -d "$HOME/public_html/projeler"
for p in "$V13_APP" "$V13_WEB"; do
  test ! -e "$p" && test ! -L "$p" || { printf 'V1.3 hedefi kullanımda.\n' >&2; exit 1; }
done
mv -T -n "$NEW_PRIVATE" "$V13_APP"
test ! -e "$NEW_PRIVATE"
mv -T -n "$NEW_WEB" "$V13_WEB"
test ! -e "$NEW_WEB"
```

Kurallar cPanel Directory Privacy tarafından üst dizinde yönetiliyorsa aynı Basic Auth korumasını V1.3 için cPanel’de tanımlayın ve yukarıdaki üç denetimi sağlayın. `AuthUserFile` hedefi mevcut, okunabilir ve web kökünün dışında olmalıdır. V1.2 koruma dosyası üzerinde düzenleme yapmayın.

## 8. HTTPS ve işlev kontrolleri

```bash
read -r -p 'V1.3 HTTPS adresi (sonunda / olmadan): ' URL
[[ "$URL" =~ ^https://[^/]+/projeler/inegol-v13$ ]]
for page in index.php yonetim.php 'analiz.php?rapor=csv' 'analiz.php?rapor=yazdir'; do
  test "$(curl -q -sS --max-time 15 -o /dev/null -w '%{http_code}' "$URL/$page")" = 401
done
read -r -p 'Web dizini Basic Auth kullanıcı adı: ' WEB_USER
test -n "$WEB_USER"
curl -q --fail --silent --show-error --max-time 15 --user "$WEB_USER" \
  "$URL/analiz.php?rapor=yazdir" -o "$BACKUP/v13-analiz-kontrol.html"
grep -q 'Müşteri Yorumları Analiz Raporu' "$BACKUP/v13-analiz-kontrol.html"
```

Parola istemi görünürse parolayı isteme girin. **401 denetimi başarısızsa geri dönüş adımını uygulayın.** Yetkili tarayıcı oturumunda ana sayfa fotoğrafları, ürün detayı, filtreler, CSV ve PDF, yönetici girişi ve tek bir test yorumu kontrol edilir. Yönetici panelinde bu yorumun motoru ve süresi görünmelidir. Test yorumları otomatik silinmez.
