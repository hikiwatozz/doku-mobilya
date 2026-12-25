<?php

declare(strict_types=1);

/**
 * Ortam değişkenlerinden PDO yapılandırmasını okur.
 * Hata mesajlarında şifre, kullanıcı adı veya DSN detayları gösterilmez.
 *
 * @param array<string, mixed>|null $ortam Test için dışarıdan verilebilen ortam dizisi.
 * @return array{host:string,port:int,name:string,user:string,pass:string,charset:string}
 */
function veritabaniAyarlariniOku(?array $ortam = null): array
{
    $degerAl = static function (string $anahtar) use ($ortam): string {
        if ($ortam !== null) {
            return isset($ortam[$anahtar]) ? trim((string) $ortam[$anahtar]) : '';
        }

        $deger = getenv($anahtar);
        if ($deger !== false) {
            return trim((string) $deger);
        }

        if (isset($_ENV[$anahtar])) {
            return trim((string) $_ENV[$anahtar]);
        }

        return '';
    };

    $host = $degerAl('DB_HOST');
    if ($host === '') {
        $host = '127.0.0.1';
    }

    $portHam = $degerAl('DB_PORT');
    if ($portHam === '') {
        $port = 3306;
    } elseif (ctype_digit($portHam) && (int) $portHam >= 1 && (int) $portHam <= 65535) {
        $port = (int) $portHam;
    } else {
        throw new RuntimeException('Veritabanı bağlantı ayarları eksik veya geçersiz (DB_PORT).');
    }

    $name = $degerAl('DB_NAME');
    $user = $degerAl('DB_USER');

    if ($ortam !== null) {
        $pass = isset($ortam['DB_PASS']) ? (string) $ortam['DB_PASS'] : '';
    } else {
        $envPass = getenv('DB_PASS');
        if ($envPass !== false) {
            $pass = (string) $envPass;
        } elseif (isset($_ENV['DB_PASS'])) {
            $pass = (string) $_ENV['DB_PASS'];
        } else {
            $pass = '';
        }
    }

    if ($name === '' || $user === '') {
        throw new RuntimeException('Veritabanı bağlantı ayarları eksik (DB_NAME ve DB_USER gerekli).');
    }

    $charset = $degerAl('DB_CHARSET');
    if ($charset === '') {
        $charset = 'utf8mb4';
    }

    if (!preg_match('/^[a-zA-Z0-9_]+$/', $charset)) {
        throw new RuntimeException('Veritabanı karakter seti ayarı geçersiz (DB_CHARSET).');
    }

    return [
        'host' => $host,
        'port' => $port,
        'name' => $name,
        'user' => $user,
        'pass' => $pass,
        'charset' => $charset,
    ];
}

/**
 * Ortam değişkenlerinden alınan ayarlarla güvenli PDO bağlantısı açar.
 *
 * @param array<string, mixed>|null $ortam Test için dışarıdan verilebilen ortam dizisi.
 */
function veritabaniBaglantisiAc(?array $ortam = null): PDO
{
    $ayarlar = veritabaniAyarlariniOku($ortam);
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $ayarlar['host'],
        $ayarlar['port'],
        $ayarlar['name'],
        $ayarlar['charset']
    );

    try {
        return new PDO(
            $dsn,
            $ayarlar['user'],
            $ayarlar['pass'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    } catch (Throwable) {
        // Gerçek bağlantı hatası, kullanıcı adı, şifre veya DSN dışarıya yansıtılmaz.
        throw new RuntimeException('Veritabanı bağlantısı kurulamadı. Yerel ortam ayarlarını kontrol edin.');
    }
}
