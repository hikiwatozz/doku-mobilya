<?php
require_once __DIR__.'/parcalar/yardimci.php';
$aktifSayfa='yonetim.php';
require __DIR__.'/parcalar/baslik.php';
?>
<main class="wrap page-main" id="icerik">
<h1>Test yorumları</h1>
<form method="post" class="pager-detail">
<input type="hidden" name="csrf" value="<?= dokuTasarimH($vm['csrf']) ?>">
<?php if ($vm['admin']): ?>
<button class="button" name="islem" value="cikis">Çıkış</button>
<?php else: ?>
<label>Yönetici parolası <input required type="password" name="parola" autocomplete="current-password"></label>
<button class="button" name="islem" value="giris">Giriş</button>
<?php endif; ?>
</form>
<?php if ($vm['admin']): ?>
<p>İlk 3.000 örnek korunur. Silinen yorumlar siteden ve analizden çıkar, buradan geri alınabilir. Oturum 15 dakika sürer.</p>
<p role="status"><?= dokuTasarimH($vm['mesaj']) ?></p>
<?php if (!$vm['liste']): ?><p>Henüz ek yorum yok.</p><?php endif; ?>
<?php foreach ($vm['liste'] as $r): ?>
<form method="post" class="form-panel section-block">
<input type="hidden" name="csrf" value="<?= dokuTasarimH($vm['csrf']) ?>">
<input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
<strong>#<?= (int)$r['id'] ?> · <?= dokuTasarimH($r['ad'].' · '.$r['isim'].' · '.$r['tarih']) ?></strong>
<p style="overflow-wrap:anywhere"><?= dokuTasarimH($r['yorum']) ?></p>
<?php if ($r['aktif']): ?>
<label><input type="checkbox" name="onay" value="1" required> Bu yorumu kaldırmayı onaylıyorum</label>
<button class="button" name="islem" value="sil">Sil</button>
<?php else: ?>
Silindi <button class="button" name="islem" value="geri">Geri al</button>
<?php endif; ?>
</form>
<?php endforeach; endif; ?>
</main>
<?php require __DIR__.'/parcalar/alt.php'; ?>
