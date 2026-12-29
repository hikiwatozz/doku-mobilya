<?php
declare(strict_types=1);

/**
 * Türkçe yargı çözümleme. ASCII kopya yalnız eşleştirme içindir.
 * Sözcükler tam biçimleriyle aranır. Puan veya ürün kimliği kullanılmaz.
 */
function dokuDilKatla(string $s): string
{
    $s = dokuAnalizTrKucukHarf($s);
    $s = strtr($s, ['ı'=>'i','ş'=>'s','ç'=>'c','ğ'=>'g','ö'=>'o','ü'=>'u','â'=>'a','î'=>'i','û'=>'u']);
    // Sosyal medya uzatmaları. İkili harfler korunur.
    $s = preg_replace('/([a-z])\1{2,}/', '$1', $s) ?? $s;
    $s = preg_replace_callback('/\b[a-z0-9]+\b/', static function(array $m): string {
        $w=$m[0];
        if (preg_match('/[a-z]/', $w) && preg_match('/[01]/', $w)) return strtr($w, ['0'=>'o','1'=>'i']);
        return $w;
    }, $s) ?? $s;
    return preg_replace('/([a-z])\1{2,}/', '$1', $s) ?? $s;
}

/** Çekim aileleri açık biçim listeleridir. Alt dize eşleşmesi yapılmaz. */
function dokuDilSozluk(): array
{
    static $sozluk = null;
    if ($sozluk !== null) return $sozluk;
    $sozluk = [];
    $ekle = static function(string $bicimler, string $tur, ?string $konu = null) use (&$sozluk): void {
        foreach (explode(' ', $bicimler) as $w) if ($w !== '') $sozluk[$w]=[$tur,$konu];
    };
    $ekle('iyi guzel harika mukemmel super sahane enfes efsane muhtesem bayildim bayildik bayildiklar bayiliyorum bayiliyoruz bayildilar seviyorum seviyoruz sevdim sevdik severim severiz begendim begendik begeniyorum begeniyoruz begenirim memnunum memnunuz memnundum memnunduk memnunim', 'poz');
    $ekle('kotu berbat rezalet igrenc berbatmis kotuydu kotuymus kalitesiz rahatsiz rahatsizim rahatsizdik pahali pahalidir pahaliydi pahaliymis pismanim pismaniz pismandim pismandik', 'neg');
    $ekle('sevmedim sevmedik sevmiyorum sevmiyoruz sevmem begenmedim begenmedik begenmiyorum begenmiyoruz begenmem begenmemisiz memnunetsiz', 'neg');
    $ekle('sevdi sevdiler seviyor seviyorlar begenildi begeniliyor begeniyor begeniyorlar begendi begendiler memnunlar', 'poz');
    $ekle('sevmemis begenmemis begenmemisiz begenmediler sevmediler begenmedin sevmedin', 'neg');
    $ekle('rahatim rahatiz rahatimdir rahatuz huzurlu konforlu ferah rahat rahatca', 'poz');
    $ekle('zor zordu zormus zorlandi zorlandim zorlandik zorlaniyorum zorlaniyoruz zorlandilar zorlasiyor zorlasti zorlastiysa', 'zor');
    $ekle('sigmadi sigmadik sigmiyor sigmiyorlar sigmaz sigmazdi sigamadi sigamiyor sigmamis sigmamislar', 'sig_neg');
    $ekle('sigdi sigdik sigiyor sigiyorlar sigar sigardi sigmis sigmisiz sigabiliyor', 'sig_poz');
    $ekle('uymadi uymadiysa uymuyor uymuyorlar uymaz uymamis uyusmuyor uyusmadi yakismadi yakismiyor yakismaz yakismamis', 'fit_neg');
    $ekle('uydu uyduk uyuyor uyuyorlar uyumus uyar uyuyordu yakisti yakistik yakisiyor yakisiyorlar yakismis yakisir yakistirdim yakistirdik', 'fit_poz');
    $ekle('karsilamadi karsilamadiysa karsilamiyor karsilamiyorlar karsilamadiysam karsilamamis karsilamiyorlar karsilamadiiz', 'kars_neg');
    $ekle('karsiladi karsiladik karsiliyor karsiliyorlar karsilar karsilamis', 'kars_poz');
    $ekle('kolaylasti kolaylastirdi kolaylastirdik kolaylastiriyor kolaylastiriyorlar kolaylasiyor kolaylasmis', 'kolay');
    $ekle('zorlasti zorlastirdi zorlastiriyor zorlasiyor', 'zor');
    $ekle('kaydi kayiyor kayiyorlar kaymis kayar kayiyordu kaymisti kaymaya', 'kayma');
    $ekle('gevsedi gevsiyor gevsiyorlar gevsemis gevsediysen gevseyecek', 'gevseme');
    $ekle('sallandi sallaniyor sallaniyorlar sallanir sallanmis sallaniyordu sallanmaya', 'sallanma');
    $ekle('coktu cokuyor cokuyorlar cokmus cokuyordu cukurlasti cukurlasiyor', 'cokme');
    $ekle('kirildi kiriliyor kirilmis kirilmisti kirilmistiysa kirilmislar kiriliyorlar kirik kirilacak catladi catliyor catlamis catlak sokuldu sokuluyor sokulmus sokulmeye yirtildi yirtiliyor yirtilmis ayrildi ayriliyor ayrilmis hasarli defolu cizildi ciziliyor cizilmis', 'hasar');
    $ekle('surttu surtiyor surtiyorlar surtuyor surtuyorlar surtuyordu surtunuyor gicirdadi gicirdiyor gicirdiyorlar gicirdamis', 'surterses');
    $ekle('takildi takiliyor takiliyorlar takiliyordu takilmis sikisiyor sikisiyorlar sikisti sikisiyor sikismis', 'takilma');
    $ekle('batiyor batiyorlar batti batmis batiyordu sikiyor sikiyorlar sikti sikmis', 'baski');
    $ekle('gecikti gecikiyor geciktiler gecikmis sarkti sarktiysa sarkiyor sarkmis sarkinca bekletti beklettiler bekletiyor surdu', 'gecikme');
    $ekle('zorundayim zorundayiz', 'zor');
    $ekle('yanitlamadi yanitlamadilar ilgilenmedi ilgilenmediler donmediler donmuyor', 'hizmet_neg');
    $ekle('ilgilendi ilgilendiler ilgileniyor yanitladi yanitladilar acikladi acikladilar', 'hizmet_poz');
    $ekle('sorunsuz saglam saglamdi saglammis saglamduruyor dayanikli kaliteli duzgun duzgunmus duzgun duzgunce', 'kalite_poz');
    $ekle('rahat rahatmis rahatti rahatca konforlu', 'konfor_poz');
    $ekle('pahali pahaliydi pahaliymis tuzlu', 'fiyat_neg');
    $ekle('uygun uygundu uygunmus ekonomik hesapli makul', 'fiyat_poz');
    $ekle('hizli hizliydi hizliymis vaktinde zamaninda', 'hiz_poz');
    // Aynı fiilin kişi ve zaman çekimleri. Tam sözcükler üretilir.
    foreach ([
        ['begen', 'poz', 'neg'], ['sev', 'poz', 'neg'],
    ] as [$kok, $arti, $eksi]) {
        foreach (['iyorum','iyorsun','iyor','iyoruz','iyorsunuz','iyorlar','iyordum','iyorduk',
                  'dim','din','di','dik','diniz','diler','irim','iriz','misim','misiz','mis'] as $ek) {
            $sozluk[$kok.$ek] ??= [$arti, null];
        }
        foreach (['miyorum','miyorsun','miyor','miyoruz','miyorsunuz','miyorlar','miyordum','miyorduk',
                  'medim','medin','medi','medik','mediniz','mediler','mem','meyiz','memis','memisim'] as $ek) {
            $sozluk[$kok.$ek] ??= [$eksi, null];
        }
    }
    $ekle('uymazdi uymadilar uymuyorum uymuyoruz uymayacak yakismadi yakismiyorlar yakismadiysa', 'fit_neg');
    $ekle('uydular uyuyordu uyusuyordu yakistik yakisiyorum', 'fit_poz');
    $ekle('sigmadilar sigmiyorum sigmiyoruz sigmadiysa sigmayacak', 'sig_neg');
    $ekle('sigdilar sigiyorum sigiyoruz', 'sig_poz');
    return $sozluk;
}

/**
 * İsimlerin sık çekimlerini tam biçimlere açar. Yeni bir ek dizisi açıkça
 * eklenmedikçe benzer başlangıçlı başka bir kelime eşleşmez.
 */
function dokuDilIsimler(): array
{
    static $map = null;
    if ($map !== null) return $map;
    $groups = [
      'kalite'=>'kumas dikis kaplama ray mentese vida kulp tutamac baglanti iskelet malzeme yuzey kenar bant ayak/ayag arkalik/arkalig panel cita piston amortisor teker/tekerlek minder renk gorunus',
      'konfor'=>'oturak/oturag oturum sirt bel kolcak kol bacak',
      'kargo'=>'kargo kargocu nakliye teslimat teslim gonderi kurye',
      'montaj'=>'montaj kurulum usta montajci kurulumcu',
      'fiyat'=>'fiyat ucret para bedel tutar butce',
      'musteri_hizmetleri'=>'destek temsilci musteri hizmet hizmetler satici iade degisim',
    ];
    // İsim çekimleri ve iyelik eklerinden sonra gelen yaygın hâl ekleri.
    $suffix = ['', 'i','u','a','e','ya','ye','yi','yu','im','um','in','un','imda','imde',
      'imdan','imden','imza','imize','imiz','umuz','ini','unu','ina','ine','una','une','inda','inde',
      'unda','unde','indan','inden','undan','unden','inin','unun','ini','unu','imle','umle','la','le',
      'lar','ler','lari','leri','larim','lerim','larin','lerin','larini','lerini','larina','lerine',
      'larinda','lerinde','larindan','lerinden','lara','lere','lariyla','leriyle','si','su','sim','sini',
      'sina','sine','sinda','sinde','sindan','sinden','sinin','siyla','siyle','yi','nin','nda','nde','ndan','nden'];
    $map=[];
    foreach ($groups as $cat=>$words) foreach (explode(' ', $words) as $pair) {
        foreach (explode('/', $pair) as $stem) {
            $stem=dokuDilKatla($stem);
            if (str_contains($stem, '(')) continue;
            foreach ($suffix as $suf) $map[$stem.$suf][$cat]=true;
        }
    }
    // Ürün parçası adlarının ses yumuşamalı gövdeleri.
    foreach (['kapak/kapag','cekmece','surgu','raf','yastik/yastig','minder','yatak/yatag',
      'baslik/baslig','ayak/ayag','kul(p)/kulb','tutama(c)/tutamac'] as $pair) {
        foreach (explode('/', $pair) as $stem) {
            $stem=dokuDilKatla($stem);
            if (str_contains($stem, '(')) continue;
            foreach ($suffix as $suf) $map[$stem.$suf]['kalite']=true;
        }
    }
    return $map;
}

/** Konuşma dilindeki ek ve yazımları bağlam için ayrı kopyada düzeltir. */
function dokuDilHazirla(string $s): string
{
    $s=dokuDilKatla($s);
    $s=strtr($s, ["’"=>"'", "“"=>'"', "”"=>'"']);
    $s=preg_replace('/([a-z])\'([a-z])/', '$1$2', $s) ?? $s;
    $s=preg_replace('/\b([a-z]+)yo\b/', '$1yor', $s) ?? $s;
    $s=preg_replace('/\b([a-z]+)yom\b/', '$1yorum', $s) ?? $s;
    $s=preg_replace('/\b([a-z]+)yoz\b/', '$1yoruz', $s) ?? $s;
    // Sık yazım hataları sınırlı bir sözlükle düzeltilir.
    $fix=['cokkk'=>'cok','mukemel'=>'mukemmel','mukemmel'=>'mukemmel','harikaaa'=>'harika',
      'begenmedm'=>'begenmedim','begenmdim'=>'begenmedim','begenidm'=>'begendim',
      'gelmiyo'=>'gelmiyor','gelmio'=>'gelmiyor','gelmiyr'=>'gelmiyor','gelmediyaa'=>'gelmedi',
      'surtuyo'=>'surtiyor','gicirdiyo'=>'gicirdiyor','oturulmuyo'=>'oturulmuyor',
      'rezlt'=>'rezalet','rezalettt'=>'rezalet','mukkk'=>'mukemmel','baya'=>'baya','bi'=>'bir'];
    return preg_replace_callback('/\b[a-z0-9]+\b/',static fn(array $m): string=>$fix[$m[0]]??$m[0],$s) ?? $s;
}

function dokuDilKonular(array $words): array
{
    $names=dokuDilIsimler(); $out=[];
    foreach ($words as $i=>$w) {
        foreach (array_keys($names[$w]??[]) as $c) $out[$c][]=$i;
    }
    return $out;
}

/** Yargının gerçek olumlu/olumsuz kanıtlarını, kapsamı ve konuyu birlikte çıkarır. */
function dokuDilYargi(string $text, array $oncekiKonular = [], array $ortakKonular = []): ?array
{
    $words=preg_split('/\s+/', trim(preg_replace('/[^a-z0-9 ]+/', ' ', $text)??$text), -1, PREG_SPLIT_NO_EMPTY)?:[];
    if (!$words) return null;
    $topics=dokuDilKonular($words); $lex=dokuDilSozluk(); $events=[]; $used=[];
    $joined=implode(' ', $words);
    $add=static function(string $pol, ?string $cat, bool $claim, int $index) use (&$events): void {
        $events[]=['pol'=>$pol,'konu'=>$cat,'sikayet'=>$claim,'konum'=>$index];
    };
    $has=static fn(string $p): bool=>preg_match('~(?:^| )(?:'.$p.')(?: |$)~', $joined)===1;
    $subject=static function(int $i, ?string $forced=null) use ($topics,$oncekiKonular,$ortakKonular): array {
        if ($forced!==null) return [$forced];
        $best=[];$distance=PHP_INT_MAX;
        foreach ($topics as $c=>$positions) foreach ($positions as $p) {
            $d=abs($p-$i)+($p>$i?1:0);
            if ($d<$distance) {$best=[$c];$distance=$d;}
            elseif ($d===$distance && !in_array($c,$best,true)) $best[]=$c;
        }
        if (!$best && count($oncekiKonular)===1) $best=$oncekiKonular;
        return array_values(array_unique(array_merge($ortakKonular,$best)));
    };
    // Eşleşen deyimin sözcüklerini tüketir. Böylece içindeki sıfat ikinci kez sayılmaz.
    $phrase=static function(string $pattern, string $pol, ?string $cat=null, bool $claim=false)
        use ($words,&$used,$add,$subject): void {
        $n=count($words);
        for ($i=0;$i<$n;$i++) {
            if (isset($used[$i])) continue;
            $tail=implode(' ',array_slice($words,$i,8));
            if (!preg_match('~^(?:'.$pattern.')(?: |$)~', $tail, $m)) continue;
            $count=count(explode(' ',trim($m[0])));
            if (array_intersect_key($used,array_flip(range($i,$i+$count-1)))) continue;
            for($j=$i;$j<$i+$count;$j++) $used[$j]=true;
            $cats=$subject($i,$cat);
            if (!$cats) $add($pol,null,false,$i);
            else foreach ($cats as $c) $add($pol,$c,$claim,$i);
        }
    };
    $phrase('(?:hic )?(?:rahat|iyi|guzel|saglam|kaliteli|uygun) (?:degil|degildi|degilim|degildim|degiliz|sayilmaz)', 'N', null, true);
    $phrase('(?:hic |pek |cok )?(?:rahat|huzurlu) (?:etmedim|etmedik|etmiyorum|etmiyoruz|sayilmaz|sayilamadi|edemedim|edemedik|edemiyorum|edemiyoruz)', 'N', 'konfor', true);
    $phrase('(?:begeniyorum|begenirim|begendim|begendik|sevdim|sevdik) dersem yalan olur', 'N', null, true);
    $phrase('(?:fena|kotu) (?:degil|degildi|sayilmaz)', 'O');
    $phrase('(?:hic )?(?:kotu|pahali|rahatsiz|sorunlu|hasarli|zor) (?:degil|degildi|degilim|degildim|degiliz|sayilmaz)', 'O');
    $phrase('(?:sorunsuz|kusursuz|iyi|saglam) (?:diyemem|diyemeyiz|diyememiz|diyemiyorum)', 'N', null, true);
    $phrase('(?:tavsiye|tercih) (?:ederim|ederiz|ediyorum|ettim|ettik)', 'O');
    $phrase('(?:tavsiye|tercih) (?:etmem|etmeyiz|etmiyorum|etmiyoruz|etmedim|etmedik)', 'N');
    $phrase('memnun (?:kaldim|kaldik|kaliyorum|kaliyoruz|oldum|olduk|oluyorum|oluyoruz)', 'O');
    $phrase('memnun (?:kalmadim|kalmadik|kalmiyorum|kalmiyoruz|olmadim|olmadik|olmuyorum|olmuyoruz)', 'N', null, true);
    $phrase('(?:ise|isime|isimize|isimi|isimizi) (?:yaradi|yaradik|yariyor|yariyorlar|gordu|gorduk|goruyor|yarar)', 'O');
    $phrase('(?:ise|isime|isimize|isimi|isimizi) (?:yaramadi|yaramiyor|yaramaz|gormedi|gormuyor|gormedi|yaramamis)', 'N', null, true);
    $phrase('(?:paraya|parama|paramiza|parasina|fiyatina|ucretine) (?:degdi|deger|degiyor|degermis)', 'O', 'fiyat');
    $phrase('(?:paraya|parama|paramiza|parasina|fiyatina|ucretine) (?:degmedi|degmez|degmiyor)', 'N', 'fiyat', true);
    $phrase('(?:param|paramiz|para) (?:bosa gitti|bosa gittiysa)', 'N', 'fiyat', true);
    $phrase('(?:butcemi|butcemizi) asti', 'N', 'fiyat', true);
    $phrase('(?:beklentimi|beklentimizi) (?:karsiladi|karsiliyor|asti)', 'O');
    $phrase('(?:beklentimi|beklentimizi) (?:karsilamadi|karsilamiyor)', 'N', null, true);
    $phrase('(?:hic )?(?:sorun|sikinti|problem|hasar|catlak|sallanma|gevseme|gicirti) (?:yok|yoktu|olmadi|yasamadim|yasamadik|gormedim|gormedik)', 'O');
    $phrase('(?:cizik|kirik|kusur|defolu|ariza) (?:yok|yoktu|olmadi|gormedim|gormedik)', 'O');
    $phrase('(?:hic )?(?:gicirtmiyor|sallanmiyor|gevs emiyor|sokulmuyor|kiril miyor)', 'O', 'kalite');
    $phrase('(?:rahat|huzurlu) (?:ettim|ettik|ediyorum|ediyoruz|oturuyorum|oturuyoruz|oturuluyor)', 'O', 'konfor');
    $phrase('(?:rahat|huzurlu) (?:edemedim|edemedik|edemiyorum|edemiyoruz|oturamiyorum|oturamiyoruz)', 'N', 'konfor', true);
    $phrase('(?:belim|sirtim|boynum|omuzlarim|dizlerim) (?:agriyor|agridi|tutuldu|agriyorlar)', 'N', 'konfor', true);
    $phrase('(?:belim|sirtim|boynum|omuzlarim) (?:agri miyor|agrimiyor|agramadi|agrimadi|tutulmuyor)', 'O', 'konfor');
    $phrase('(?:bana|bize|tam bana|tam bize) gore', 'O');
    $phrase('(?:icine|icime|icimize) (?:sindi|siniyor)', 'O');
    $phrase('(?:icine|icime|icimize) (?:sinmedi|sinmiyor)', 'N', null, true);
    $phrase('(?:bir daha) (?:almam|almayiz|almayacagim|almayacagiz|siparis etmem)', 'N');
    $phrase('(?:pisman oldum|pisman olduk|pismanim|pismaniz)', 'N');
    $phrase('(?:daha once) (?:alsaydim|alsaydik|almaliymisim|almaliymisiz)', 'O');
    $phrase('(?:almasaydim|almasaydik|almamaliydim|almamaliydik)', 'N');
    $phrase('(?:tam sevdigim gibi|tam istedigim gibi|tam sevdigimiz gibi|tam istedigimiz gibi)', 'O');
    $phrase('(?:eskisini|eskilerini) aratmadi', 'O');
    $phrase('(?:cevap|geri donus) (?:yok|gelmedi|alamadim|alamadik)', 'N', 'musteri_hizmetleri', true);
    $phrase('(?:kimse|bir kisi bile) (?:donmedi|aramadi|ugramadi)', 'N', null, true);
    $phrase('(?:kimse) (?:kurmaya|montaja) (?:gelmedi|ugramadi)', 'N', 'montaj', true);
    $phrase('(?:iki elle|iki elimle|iki elimizle) (?:cekmek|acmak|asiliyorum|cekerek|ceksek)', 'N', 'kalite', true);
    $phrase('(?:tam|rahat|nihayet) (?:bize|bana|odaya|salona|masaya|koseye|yerine) (?:uydu|oturdu|sigdi|geldi)', 'O');
    $phrase('(?:odaya|salona|masaya|koseye|yerine) (?:tam )?(?:uydu|oturdu|sigdi|geldi)', 'O');
    $phrase('(?:gec geldi|gec kaldi|gec kalmis|gec kaldilar|gecikme var|gecikme oldu)', 'N', null, true);
    $phrase('(?:gicirti|catirti) (?:geliyor|geldi|duyuyorum|duydum)', 'N', 'kalite', true);
    $phrase('(?:haftalarca|gunlerce|cok) (?:bekledim|bekledik|beklettiler)', 'N', null, true);
    $phrase('(?:gicirti|ses|surtme|takilma|hasar|catlak|bosluk) (?:var|olustu|basladi)', 'N', null, true);
    $phrase('(?:hic )?(?:ses cikarmiyor|ses yapmiyor|ses cikarmadi|ses yapmadi|gicirti yapmiyor|gicirti yapmadi)', 'O', 'kalite');
    $phrase('(?:sessiz|sessizce) (?:aciliyor|kapaniyor|kayiyor|donuyor)', 'O', 'kalite');
    $phrase('(?:kargo|nakliye|teslimat) (?:hizliydi|hizliydi|zamanindaydi)', 'O', 'kargo');
    $phrase('(?:hemen|ayni gun) (?:ilgilendi|ilgilendiler|yanitladi|yanitladilar|dondu|donduler)', 'O', 'musteri_hizmetleri');
    $phrase('(?:cevap veren yok|yanit alamadim|yanit alamadik|donen olmadi|kimse donmedi)', 'N', 'musteri_hizmetleri', true);
    $phrase('(?:kimse ugramadi|ekip gelmedi|usta gelmedi|kurmaya gelmediler)', 'N', 'montaj', true);
    $phrase('(?:iki elle|iki elimle|iki elimizle) (?:asiliyorum|asilmak|cekiyorum|cekiliyor|cekmek)', 'N', 'kalite', true);
    $phrase('(?:one kayiyor|one kaydi|one kaymaya|birbirine degiyor|yerinden cikti|elimde kaldi)', 'N', null, true);
    $phrase('(?:sirtim|belim|omuzlarim) (?:hic )?(?:yorulmuyor|yorulmadi|agrimiyor|agramiyor)', 'O', 'konfor');
    $phrase('(?:kollarimi koyamiyorum|yana samiyorum|yanasamiyorum|oturamiyorum|kalkamiyorum)', 'N', 'konfor', true);
    $phrase('(?:baya|cok|fazla|asiri) (?:sert|dar|yuksek|alcak)', 'N', 'konfor', true);
    $phrase('(?:paranin karsiligini|paramin karsiligini|paramizin karsiligini) (?:aldi|verdi|alduk)', 'O', 'fiyat');
    $phrase('(?:bekledigimden|bekledigimizden) (?:iyi|guzel|saglam|uygun)', 'O');
    $phrase('(?:tam|baya|cok) (?:isine|isimize|isime) yaradi', 'O');
    $phrase('(?:sadece|topu topu) (?:[0-9]+|bir|iki|uc|dort|bes|alti|yedi|kirk) (?:gun|hafta|ay) (?:bekledik|bekledim|surdu)', 'N', null, true);
    $phrase('(?:bir|iki|uc|dort|bes|[1-9][0-9]*) (?:gun|hafta|ay) (?:kapida |kapi |dagitimda )?(?:bekledik|bekledim|beklettiler|bekletildik|bekledi)', 'N', null, true);
    $phrase('(?:tek parmakla|tek elle) (?:kayiyor|aciliyor|kapaniyor|donuyor|calisiyor)', 'O', 'kalite');
    $phrase('(?:egilme|sallanma|gevseme|cokme|gicirti|ses) (?:olmadi|olmuyor|yoktu|yok|duymadim)', 'O', null);
    $phrase('(?:boslukta|havada) kaliyor', 'N', null, true);
    $phrase('(?:ipler|iplikler) (?:dokuldu|dokuluyor|cikti)', 'N', 'kalite', true);
    $phrase('(?:tuylenme|soyulma) (?:basladi|olustu)', 'N', 'kalite', true);
    $phrase('(?:yerinden|yuvasindan|elimde) (?:cikti|kaldi)', 'N', null, true);
    $phrase('(?:sabirla) (?:anlatti|anlattilar)', 'O', 'musteri_hizmetleri');
    $phrase('(?:hemen|ayni gun) (?:donus yapti|donus yaptilar|bilgi verdi|bilgi verdiler|yenisini yolladi|yenisini gonderdi)', 'O', 'musteri_hizmetleri');
    $phrase('(?:fiyat|fiyati|para|param|ucret|bedel) (?:yerindeymis|yerinde|uygunmus)', 'O', 'fiyat');
    $phrase('(?:fiyat|fiyati|para|param|ucret|bedel) (?:cok fazla|fazla geldi|fazlaydi|fazlaymis)', 'N', 'fiyat', true);
    $phrase('(?:odedigim|odedigimiz|verdigim|verdigimiz) (?:para|ucret|bedel) fazla', 'N', 'fiyat', true);
    $phrase('(?:cok|fazla|asiri) (?:para|ucret) odedim', 'N', 'fiyat', true);
    $phrase('(?:surundurdu|surundurduler) (?:beni|bizi)', 'N', null, true);
    $phrase('(?:teslim tarihi|teslimat tarihi) (?:degisti|surekli degisti|iki defa degisti)', 'N', 'kargo', true);
    $phrase('(?:hizalamadan|kurmadan|montajlamadan) (?:cikti gitti|gitti|ayrildi)', 'N', 'montaj', true);
    $phrase('(?:gicirti|gicirdama|cit) (?:gelmiyor|duyulmuyor|cikmiyor)', 'O', 'kalite');
    $phrase('(?:bir daha|yeniden) (?:duzeltmek|ayarlamak) gerekiyor', 'N', null, true);
    $phrase('(?:yer degistirmeye|kalkmaya) gerek kalmiyor', 'O', 'konfor');
    $phrase('(?:ilk defa|ilk kez) (?:agrimadi|yorulmadi)', 'O', 'konfor');
    $phrase('(?:belimi|sirtimi) tutamadim', 'N', 'konfor', true);
    $phrase('(?:tam sevledigim gibi|tam istedigim gibi) (?:hafif )?(?:sert|yumusak|yuksek|alcak)', 'O', 'konfor');
    $phrase('(?:tam sevdigim gibi|tam istedigim gibi) (?:hafif )?(?:sert|yumusak|yuksek|alcak)', 'O', 'konfor');
    $phrase('(?:tam )?(?:belime|sirtima) (?:geliyor|denk geliyor|oturuyor)', 'O', 'konfor');
    $phrase('(?:belimin|sirtimin) bosluguna (?:geliyor|oturuyor)', 'O', 'konfor');
    $phrase('(?:ayaklarim yere basti|ayaklarim yere basiyor)', 'O', 'konfor');
    $phrase('(?:boslukta|havada) (?:kaldi|kaliyor|kaldim)', 'N', null, true);
    $phrase('(?:yer bulamadim|yer bulamadik|disari tasiyor|disarida kaliyor)', 'N', 'konfor', true);
    $phrase('(?:sert geldi|dar geldi|kucuk geldi|kisa geldi)', 'N', null, true);
    $phrase('(?:yuksek geldi|alcak geldi)', 'N', null, true);
    $phrase('(?:yerinde duruyor|ayni hizada duruyor|ayni yukseklikte tutuyor)', 'O', null);
    $phrase('(?:egilmedi|egilmiyor|bozulmadi|soyulmadi|gevsemedi|cokmedi|esnemedi|oynamiyor)', 'O', 'kalite');
    $phrase('(?:bozulmadi|soyulmadi|gevsemedi|sallanmiyor|cokmedi|esnemedi|egilmedi|oynamiyor)', 'O', 'kalite');
    $phrase('(?:hic|halen|hala) (?:egilmiyor|soyulmadi|bozulmadi|sokulmedi|gevsemedi|sessiz|ayni hizada)', 'O', 'kalite');
    $phrase('(?:egildi|yamuldu|kabardi|sokuldu|ezildi|tuyleniyor|tuylendi|soyuluyor)', 'N', 'kalite', true);
    $phrase('(?:ezik|yamuk|hasarli|kirik|defolu|cizik) (?:cikti|geldi|oldu)', 'N', null, true);
    $phrase('(?:kulp|ayak|kol|kapak|ray|tutamac) (?:cikti|koptu|sokuldu)', 'N', 'kalite', true);
    $phrase('(?:kollar|kolcaklar) (?:masaya|kenara) (?:carpiyor|takiliyor)', 'N', 'konfor', true);
    $phrase('(?:kurulum|montaj) (?:cok )?(?:hizli|kolay|kisa) (?:surdu|tamamlandi)', 'O', 'montaj');
    $phrase('(?:fiyati|fiyatim|ucreti|para) (?:gayet )?(?:yerinde|uygunmus|makulmus)', 'O', 'fiyat');
    $phrase('(?:fiyati|ucreti) (?:yuksek|fazla|pahali) (?:geldi|kacti)', 'N', 'fiyat', true);
    $phrase('(?:butcemi|butcemizi|beklentimi|beklentimizi) (?:gecti|asti)', 'N', 'fiyat', true);
    $phrase('(?:beklemek|beklemeler) (?:sikti|sikiciydi)', 'N', null, true);
    $phrase('(?:saati|randevuyu|randevu saatini) (?:kacirdi|kacirdilar)', 'N', 'montaj', true);
    $phrase('(?:cevap|yanit|bilgi|tarif) (?:verdiler|verdi|ettiler|aldi)', 'O', 'musteri_hizmetleri');
    $phrase('(?:donus) (?:yaptilar|yapti|aldi|aldim)', 'O', 'musteri_hizmetleri');
    $phrase('(?:mesajima|mesajlarima|yazdiklarima) (?:hic )?(?:donulmedi|yanit verilmedi|cevap verilmedi)', 'N', 'musteri_hizmetleri', true);
    $phrase('(?:rayindan|yerinden|yuvasindan) (?:cikiyor|cikti|cikiyorlar|cikmis|yukseliyor|yukseldi)', 'N', 'kalite', true);
    $phrase('(?:kirildigini|catladigini|sokuldugunu|ayrildigini|yamuldugunu) (?:gorduk|gordum|fark ettim)', 'N', 'kalite', true);
    $phrase('(?:zorlandim|zorlandik|zorlaniyorum|zorlastiriyor)', 'N', null, true);
    $phrase('(?:zorlanmadim|zorlanmadik|zorlanmiyorum|sikismadi|sikismiyor)', 'O', null);
    $phrase('(?:can sikti|can sikiyor|cok ugrastirdi|baya ugrastirdi)', 'N', null, true);
    $phrase('(?:iade|degisim) (?:zor oldu|zorlasti|zorlastiysa)', 'N', 'musteri_hizmetleri', true);
    $phrase('(?:fotoğraftakinden|fotograftakinden) (?:daha koyu|daha acik|farkli) durdu', 'N', 'kalite', true);
    $phrase('(?:tekrar|yeniden) (?:oturuyor|oturdu|oturuyoruz|oturdular)', 'O', 'konfor');
    $phrase('(?:herkes|kardesim|annem|babam) (?:de )?(?:aynısını|aynisini|aynisindan) (?:istedi|istiyor)', 'O');
    $phrase('(?:duvara|duvar) (?:hic )?(?:surtmedi|surmuyor)', 'O', 'montaj');
    $phrase('(?:eline|ellerine) saglik', 'O', null);
    $phrase('(?:kontrol ettiler|kontrol etti|tek tek incelediler)', 'O', 'montaj');
    $phrase('(?:bosta kaliyor|bosta kaldi|bosta donuyor|bosuna donuyor)', 'N', null, true);
    $phrase('(?:yamuk kurdu|ters takti|yamuk takti|saatini kacirdi)', 'N', 'montaj', true);
    $phrase('(?:kulplardan|ayaklardan|parcalardan) (?:biri|birisi) elime geldi', 'N', 'kalite', true);
    $phrase('(?:elimde kaldi|yuvasinda donuyor)', 'N', 'kalite', true);
    $phrase('(?:teslim gunu|teslim tarihi|teslimat tarihi) (?:iki|uc|dort|[2-9]) (?:kez|defa) degisti', 'N', 'kargo', true);
    $phrase('(?:hepimiz|herkes) (?:yan yana )?oturabiliyoruz', 'O', 'konfor');
    $phrase('(?:herkes|evde herkes) (?:bu |buna |bu koltuga |calisma sandalyesine )?(?:oturmak istiyor|yer secmeye basladi)', 'O', null);
    $phrase('(?:temsilci|destek) (?:telefonda )?(?:sabirla anlatti|acikca anlatti|hemen ilgilendi|hemen acikladi)', 'O', 'musteri_hizmetleri');
    $phrase('(?:sirt dayama yeri|bel destegi) (?:tam )?(?:belime|sirtima) geliyor', 'O', 'konfor');
    $phrase('(?:agir miyor|eskisi gibi agrimiyor|eskisi gibi agrimadi)', 'O', 'konfor');
    $phrase('(?:acikca|sabirla) (?:anlatti|anlattilar)', 'O', 'musteri_hizmetleri');

    foreach ($words as $i=>$w) {
        if (isset($used[$i]) || !isset($lex[$w])) continue;
        [$type,$forced]=$lex[$w]; $pol=null;$claim=false;$cat=$forced;
        if ($type==='kullanilmaz' || $type==='gevseme') {
            if ($type==='kullanilmaz') continue;
            $type='hasar';
        }
        if (in_array($type,['poz','kalite_poz','konfor_poz','fiyat_poz','hiz_poz','kolay','fit_poz','sig_poz','kars_poz','hizmet_poz'],true)) {
            $pol='O';
            if ($type==='kalite_poz') $cat='kalite';
            if ($type==='konfor_poz') $cat='konfor';
            if ($type==='fiyat_poz') $cat='fiyat';
            if ($type==='hiz_poz') $cat=isset($topics['montaj'])&&!isset($topics['kargo'])?'montaj':'kargo';
            if ($type==='hizmet_poz') $cat='musteri_hizmetleri';
            // Fiziksel bayılma, alışveriş beğenisi değildir.
            if (str_starts_with($w,'bayil') && $has('hastane|sicaklik|yere dustum|kendime geldim|tansiyon')) continue;
        } elseif (in_array($type,['neg','zor','sig_neg','fit_neg','kars_neg','fiyat_neg','hizmet_neg',
          'kayma','sallanma','cokme','hasar','surterses','takilma','baski','gecikme'],true)) {
            $pol='N';$claim=true;
            $cat=match($type) {
              'fiyat_neg'=>'fiyat','hizmet_neg'=>'musteri_hizmetleri','baski'=>'konfor',
              'sallanma','cokme','hasar','surterses','takilma'=>'kalite',
              'sig_neg','fit_neg','zor','kars_neg','neg'=>null,
              'gecikme'=>isset($topics['montaj'])&&!isset($topics['kargo'])?'montaj':'kargo',
              'kayma'=>isset($topics['konfor'])&&!isset($topics['kalite'])?'konfor':'kalite',
              default=>null
            };
            if ($type==='gecikme' && $w==='surdu') continue;
            if ($type==='baski' && !isset($topics['konfor']) && !$has('belime|sirtima|dizime|dirsegime|bana')) continue;
            if ($type==='kayma' && !isset($topics['kalite']) && !isset($topics['konfor']) && !$has('yerinden|one|yana|asagi')) continue;
            if ($type==='zor' && $w==='zor' && !$has('acmak|kapatmak|oturmak|kalkmak|kullanmak|cikmak|yaslanmak')) continue;
            if ($type==='sig_neg'||$type==='fit_neg') $claim=true;
        }
        if ($pol===null) continue;
        $cats=$subject($i,$cat);
        if (!$cats) $add($pol,null,false,$i);
        else foreach ($cats as $c) $add($pol,$c,$claim&&$pol==='N',$i);
    }
    if (!$events) return null;
    $cats=array_keys($topics);$complaints=[];$positive=false;$negative=false;
    foreach ($events as $e) {
        $positive=$positive||$e['pol']==='O';$negative=$negative||$e['pol']==='N';
        if ($e['konu']!==null) $cats[]=$e['konu'];
        if ($e['sikayet'] && $e['konu']!==null) $complaints[]=$e['konu'];
    }
    return ['duygu'=>$positive&&$negative?'karisik':($positive?'olumlu':'olumsuz'),
      'kategoriler'=>array_values(array_unique($cats)), 'sikayetler'=>array_values(array_unique($complaints))];
}

/**
 * Bağlaç ve noktalama ile ayrılan yargıları değerlendirir. Geçmiş ürüne ait
 * karşılaştırmalar güncel ürünün şikâyetine dönüştürülmez.
 */
function dokuDilIroni(string $fold): bool
{
    return (bool)(preg_match('/\b(?:harika gercekten|harika teslimat|muthis kalite|mukemmel kalite|ne guzel|ne hizli|sahane rahatlik|cok rahatmis gercekten|cok tesekkurler|kargoya hayran kaldim)\b/', $fold)
        && !preg_match('/\b(?:ama|fakat|ancak|yine de)\b/', $fold)
        && preg_match('/\b(?:kirildi|kirik|catladi|koptu|cikti|gecikti|bekledim|bekledik|sokuldu|eksik|hasarli|egildi|yamuldu|tutuldu|tutamadim|[1-9][0-9]+ gun|bir ay)\b/', $fold));
}

function dokuDilAdayAnalizEt(string $yorum): array
{
    $raw=dokuAnalizTrKucukHarf($yorum);
    $fold=dokuDilHazirla($yorum);
    // Ne...ne ve iç içe olumsuzlama önceki kapsam çözümleyicisinde ele alınır.
    if (preg_match('/\bne\b.*\bne\b/', $fold) ||
        preg_match('/\b(?:kalmadigimi|olmadigini|sevmedigimi) soyleyemem\b/', $fold)) {
        return dokuYargiAnalizEt($yorum);
    }
    $parts=preg_split('~(*UCP)([.!?;,\r\n]+|\b(?:ama|fakat|ancak|yalnız|lakin|oysa|yine\s+de|buna\s+rağmen|ve)\b)~u',
        $raw,-1,PREG_SPLIT_DELIM_CAPTURE|PREG_SPLIT_NO_EMPTY)?:[$raw];
    $results=[]; $previous=[]; $shared=[]; $delimiter=''; $new=false; $history=false;
    $irony=dokuDilIroni($fold);
    foreach($parts as $part) {
        if (preg_match('~(*UCP)^(?:[.!?;,\r\n]+|ama|fakat|ancak|yalnız|lakin|oysa|yine\s+de|buna\s+rağmen|ve)$~u', trim($part))) {
            $delimiter=trim($part);
            if ($delimiter!=='ve' && $delimiter!==',') $shared=[];
            continue;
        }
        $part=trim($part); if($part==='')continue;
        $text=dokuDilHazirla($part);
        $words=preg_split('/\s+/',trim(preg_replace('/[^a-z0-9 ]+/', ' ', $text)??$text),-1,PREG_SPLIT_NO_EMPTY)?:[];
        $topics=array_keys(dokuDilKonular($words));
        $historic=preg_match('/\b(?:eski|onceki|eskiden|oncekiyken|eskiyi)\b/', $text)
            && !preg_match('/\b(?:eskisini aratmadi|eskisinden|bunda|bunun|simdi|yenisi|bu model)\b/', $text);
        if ($historic) { $history=true; $new=true; $shared=[]; $previous=[]; continue; }
        // Beklenti ve tahmin, tek başına gerçekleşmiş değerlendirme değildir.
        $expectation=preg_match('/\b(?:sanmistim|bekliyordum|bekliyorduk|umuyordum|olsaydi|olacak sandim)\b/', $text);
        $ironic=$irony && preg_match('/\b(?:harika gercekten|harika teslimat|muthis kalite|mukemmel kalite|ne guzel|ne hizli|sahane rahatlik|cok rahatmis gercekten|cok tesekkurler|kargoya hayran kaldim)\b/', $text);
        if ($ironic || ($expectation && !preg_match('/\b(?:ama|yine de|maalesef)\b/', $text))) {
            $new=true; $shared=[]; continue;
        }
        $r=dokuDilYargi($text,$previous,$shared);
        if ($r!==null) { $new=true; $results[]=$r; }
        else {
            $legacy=dokuYargiAnalizEt($part);
            // Yalnız konu sayılan yalın adlar, ortak yüklemin öncesinde bekletilir.
            if ($legacy['duygu']!=='notr') $results[]=$legacy;
            elseif ($topics) $results[]=['duygu'=>'notr','kategoriler'=>$topics,'sikayetler'=>[]];
        }
        if (($delimiter==='ve' || $delimiter===',') && $topics && count($words)<=3 && $r===null)
            $shared=array_values(array_unique(array_merge($shared,$topics)));
        else $shared=[];
        if ($topics) $previous=$topics;
        $delimiter='';
    }
    if (!$new) return dokuYargiAnalizEt($yorum);
    $poz=false;$neg=false;$cats=[];$complaints=[];
    foreach($results as $r) {
        $poz=$poz||in_array($r['duygu'],['olumlu','karisik'],true);
        $neg=$neg||in_array($r['duygu'],['olumsuz','karisik'],true);
        $cats=array_merge($cats,$r['kategoriler']);
        $complaints=array_merge($complaints,$r['sikayetler']);
    }
    $cats=array_values(array_unique($cats));
    return ['duygu'=>$poz&&$neg?'karisik':($poz?'olumlu':($neg?'olumsuz':'notr')),
      'kategoriler'=>$cats,'sikayetler'=>array_values(array_intersect($cats,array_unique($complaints)))];
}

/**
 * Önceki çözümleyicinin güçlü kanıtlarını korur. Yeni çözümleyicinin
 * katkısı, önceki sonuçta eksik kalan açık yargılarla sınırlıdır.
 */
function dokuDilBirlesikAnalizEt(string $yorum): array
{
    $once = dokuYargiAnalizEt($yorum);
    $aday = dokuDilAdayAnalizEt($yorum);
    $metin = dokuDilHazirla($yorum);
    $eski = $once['duygu'];
    $yeni = $aday['duygu'];
    if (dokuDilIroni($metin) && $yeni === 'olumsuz' && $aday['sikayetler']) return $aday;
    if ($eski === 'notr') return $yeni === 'notr' ? $once : $aday;
    // Önceki ürünün kusuru, yeni ürüne ilişkin övgüyü karışık yapmaz.
    if ($yeni !== $eski && preg_match('/\b(?:eski|onceki|eskiden)\b/', $metin)
        && preg_match('/\b(?:bu|bunda|bunun|yeni|yenisi|simdi)\b/', $metin)
        && $yeni !== 'notr') return $aday;
    // Çok ağır arıza karşısında yüzeysel övgü baskın değildir.
    if ($eski === 'olumsuz' && preg_match('/\b(?:paramparca|kullanilmaz|tamamen kirik|tamamen kirildi)\b/', $metin)) return $once;
    // Aynı ayarın kullanım sırasında bozulması, ilk ölçünün uymasını
    // bağımsız bir memnuniyet ifadesine dönüştürmez.
    if ($eski === 'olumsuz' && preg_match('/\b(?:asagi iniyor|asagi iniyo|asagi inmis|yuksekligini kaybediyor)\b/', $metin)
        && preg_match('/\b(?:yuksekligi|ayari|amortisoru)\b/', $metin)) return $once;
    // Aynı duygu korunurken önceki çözümleyicinin atladığı somut arıza
    // şikâyetini ekle. Yalnız açık fiziksel olaylar bu yoldan eklenir.
    if ($eski === $yeni && $yeni === 'karisik' && !$once['sikayetler']
        && $aday['sikayetler']
        && preg_match('/\b(?:kayiyor|kaymaya|surtuyor|gicirdiyor|sokuldu|kirildi|gevsemis|sallaniyor|coktu)\b/', $metin)) return $aday;
    if ($yeni === 'karisik' && $eski !== 'karisik') {
        // Karışık sonuç için ayrı yargılarda açık olumlu ve olumsuz kanıt gerekir.
        $parcalar = preg_split('/[.!?;,]|\b(?:ama|fakat|ancak|lakin|yalniz|ve)\b/', $metin) ?: [];
        $poz = false; $neg = false;
        foreach ($parcalar as $parca) {
            $yargi = dokuDilYargi(trim($parca));
            if (!$yargi) continue;
            $poz = $poz || $yargi['duygu'] === 'olumlu';
            $neg = $neg || ($yargi['duygu'] === 'olumsuz' && count($yargi['sikayetler']) > 0);
        }
        if ($poz && $neg) return $aday;
        // Eski çözümleyici bir yargıyı zaten doğruluyorsa, diğer yargının
        // açık kanıtı yeterlidir. İki çözümleyicinin aynı yargıyı tekrar
        // bulması gerekmez.
        if (($eski === 'olumlu' && $neg) || ($eski === 'olumsuz' && $poz && $aday['sikayetler'])) return $aday;
    }
    return $once;
}

/**
 * Konu adlarını, parçanın yalnızca anılması ile parçaya ilişkin bir
 * değerlendirme yapılmasını ayırarak tamamlar.
 */
function dokuDilAnalizEt(string $yorum): array
{
    // Fiziksel bayılma beğeni değildir. Yalnız aynı yargıdaki fiziksel
    // bağlamla birlikte geçen çekimi analiz kopyasından çıkar.
    $parcalar = preg_split('/([.!?;,\n]+)/u', $yorum, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$yorum];
    foreach ($parcalar as &$parca) {
        $kat = dokuDilKatla($parca);
        if (preg_match('/\b(?:sicaktan|tansiyondan|hastanede|bilincimi kaybettim|yere dustum)\b/', $kat)) {
            $parca = preg_replace('~(*UCP)\bbay[ıi]l(?:d[ıi]m|d[ıi]k|d[ıi]lar|[ıi]yorum|m[ıi]ş[ıi]m)\b~iu', '', $parca) ?? $parca;
        }
    }
    unset($parca);
    $yorum = implode('', $parcalar);
    $sonuc = dokuDilBirlesikAnalizEt($yorum);
    $s = dokuDilHazirla($yorum);
    $ekle = static function(string $k) use (&$sonuc): void {
        if (!in_array($k, $sonuc['kategoriler'], true)) $sonuc['kategoriler'][] = $k;
    };
    $sil = static function(string $k) use (&$sonuc): void {
        $sonuc['kategoriler'] = array_values(array_diff($sonuc['kategoriler'], [$k]));
        $sonuc['sikayetler'] = array_values(array_diff($sonuc['sikayetler'], [$k]));
    };
    $montaj = preg_match('/\b(?:montajci|montajciyi|montajcinin|kurulumcu|ustalar|usta|montaj|kurulum|monte|sabitledik|sabitledi|taktik|taktim|taktilar|kurduk|kuruldu)\b/', $s);
    $bilgi = preg_match('/\b(?:temsilci|destek|hizmetleri)\b/', $s)
        && preg_match('/\b(?:soru|sorumu|sorusu|sorusunu|sordum|bilgi|anlatti|acikladi)\b/', $s);
    if ($montaj && !$bilgi) $ekle('montaj');
    if ($bilgi) $ekle('musteri_hizmetleri');
    if (preg_match('/\b(?:nakliyeci|nakliyecilerden|nakliye|kargocu|kargocular|kargo|teslimat|teslimden|dagitimda)\b/', $s)) $ekle('kargo');
    if (preg_match('/\b(?:fiyati|fiyatina|fiyatim|ucreti|butcemi|butcemizi)\b/', $s)
        || preg_match('/\b(?:para verdim|para verdik|fiyat performans)\b/', $s)) $ekle('fiyat');
    // Kurulumda adı geçen ayak, vida ve kapak tek başına kalite değerlendirmesi değildir.
    if ($montaj && !in_array('kalite', $sonuc['sikayetler'], true)
        && !preg_match('/\b(?:saglam|kaliteli|kalitesiz|kirik|kirildi|kirilmis|sallan|sallaniyor|gevsek|gevsekti|gevsemis|surtuyor|gicirti|bozuldu|hasarli|ezik|catladi|yamuldu)\b/', $s)) $sil('kalite');
    // Oturmak için kurulmak, mobilyanın montajı anlamına gelmez.
    if (!$montaj && preg_match('/\b(?:koseye kuruluyorum|koltuga kuruluyorum|yerime kuruluyorum)\b/', $s)) $sil('montaj');
    return $sonuc;
}
