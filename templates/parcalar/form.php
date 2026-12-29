  <?php if (($vm['mesaj'] ?? '') !== ''): ?><p class="notice section-block" id="yorum-bildirimi" role="status"><?= dokuTasarimH($vm['mesaj']) ?></p><?php endif; ?>
  <?php if (isset($vm['urun'])): ?>
  <details class="section-block review-disclosure" id="yorum-formu"<?= !empty($vm['form_hatasi']) ? ' open' : '' ?>>
    <summary>Yorum yaz</summary>
  <?php endif; ?>
  <section class="section-block form-panel" aria-labelledby="form-baslik">
    <p class="eyebrow">Geri bildirim</p><h2 id="form-baslik">Yorum ekle</h2>
    <p class="form-note">Bu bir okul demosudur. Gerçek müşteri bilgileri girmeyin.</p>
    <form class="form-grid" method="post" action="yorum_ekle.php" data-review-form>
      <input type="hidden" name="csrf" value="<?= dokuTasarimH($vm['csrf'] ?? '') ?>">
      <?php if (isset($vm['urun'])): ?>
      <input type="hidden" name="detay" value="1">
      <input type="hidden" name="urun_id" value="<?= (int)$vm['urun']['id'] ?>">
      <?php else: ?>
      <div class="field"><label for="urun-id">Ürün</label><select id="urun-id" name="urun_id" required>
        <option value="">Ürün seçin</option>
        <?php foreach (($vm['urunler'] ?? []) as $urun): ?><option value="<?= dokuTasarimH($urun['id'] ?? '') ?>"<?= (string)($vm['form_verisi']['urun_id'] ?? '') === (string)($urun['id'] ?? '') ? ' selected' : '' ?>><?= dokuTasarimH($urun['ad'] ?? '') ?></option><?php endforeach; ?>
      </select></div>
      <?php endif; ?>
      <div class="field"><label for="isim">Görünen ad</label><input id="isim" name="isim" value="<?= dokuTasarimH($vm['form_verisi']['isim'] ?? '') ?>" minlength="2" maxlength="50" required autocomplete="off"></div>
      <div class="field"><label for="puan">Yıldız puanı</label><select id="puan" name="puan" required>
        <option value="">Puan seçin</option>
        <?php for ($puan = 1; $puan <= 5; $puan++): ?><option value="<?= $puan ?>"<?= (string)($vm['form_verisi']['puan'] ?? '') === (string)$puan ? ' selected' : '' ?>><?= $puan ?> / 5 ★</option><?php endfor; ?>
      </select></div>
      <div class="field full-width"><label for="yorum">Yorum</label><textarea id="yorum" name="yorum" rows="5" minlength="3" maxlength="500" required aria-describedby="yorum-yardim"><?= dokuTasarimH($vm['form_verisi']['yorum'] ?? '') ?></textarea><small id="yorum-yardim">3–500 karakter.</small></div>
      <div class="full-width review-form-actions"><button class="button" type="submit">Yorumu gönder</button>
      <?php if (isset($vm['urun'])): ?><button type="button" class="button button-secondary" data-close-review>Formu kapat</button><?php endif; ?>
      <span class="review-progress" data-review-progress role="status" aria-live="polite" hidden>Yorumunuz analiz ediliyor...</span></div>
    </form>
  </section>
  <?php if (isset($vm['urun'])): ?></details><?php endif; ?>
