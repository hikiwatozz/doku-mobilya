<?php

declare(strict_types=1);

final class TestSonucu
{
    public int $gecen = 0;
    public int $kalan = 0;
    public int $atlanan = 0;

    public function dogrula(bool $kosul, string $ad, string $detay = ''): void
    {
        if ($kosul) {
            $this->gecen++;
            echo "[GEÇTİ] $ad\n";
            return;
        }

        $this->kalan++;
        echo "[KALDI] $ad" . ($detay !== '' ? " — $detay" : '') . "\n";
    }

    public function hataBekle(callable $islem, string $ad): void
    {
        try {
            $islem();
            $this->dogrula(false, $ad, 'Beklenen hata fırlatılmadı.');
        } catch (Throwable) {
            $this->dogrula(true, $ad);
        }
    }

    public function atla(string $ad, string $neden): void
    {
        $this->atlanan++;
        echo "[ATLANDI] $ad — $neden\n";
    }
}
