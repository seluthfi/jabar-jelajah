<?php

namespace App\Services\Chatbot;

use App\Models\Destinasi;
use Illuminate\Support\Facades\Cache;

class ChatContext
{
    public const CACHE_KEY = 'chatbot.konteks';

    public const CACHE_TTL = 3600;

    public const MAX_DESKRIPSI = 160;

    /**
     * Bangun konteks seluruh destinasi wisata dalam format teks ringkas dan daftar ID.
     *
     * @return array{teks: string, ids: array<int, int>}
     */
    public function build(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function (): array {
            $destinasi = Destinasi::query()
                ->orderBy('id')
                ->get([
                    'id',
                    'nama',
                    'jenis',
                    'wilayah',
                    'biaya',
                    'rating',
                    'suhu',
                    'keramaian',
                    'fasilitas',
                    'deskripsi',
                ]);

            $baris = [];
            $ids = [];

            foreach ($destinasi as $item) {
                $ids[] = (int) $item->id;
                $baris[] = $this->formatBaris($item);
            }

            return [
                'teks' => implode("\n", $baris),
                'ids' => $ids,
            ];
        });
    }

    /**
     * Hapus cache konteks chatbot.
     */
    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function formatBaris(Destinasi $item): string
    {
        $biaya = 'Rp' . number_format((int) $item->biaya, 0, ',', '.');
        $rating = number_format((float) $item->rating, 1, '.', '');
        $suhu = (int) $item->suhu . '°C';
        $keramaian = 'keramaian ' . (int) $item->keramaian . '/5';
        $fasilitas = 'fasilitas ' . (int) $item->fasilitas . '/5';
        $deskripsi = $this->ringkasDeskripsi($item->deskripsi);

        return sprintf(
            '[%d] %s | %s | %s | biaya %s | rating %s | suhu %s | %s | %s | %s',
            (int) $item->id,
            $item->nama,
            $item->jenis,
            $item->wilayah,
            $biaya,
            $rating,
            $suhu,
            $keramaian,
            $fasilitas,
            $deskripsi
        );
    }

    private function ringkasDeskripsi(?string $deskripsi): string
    {
        $bersih = trim((string) preg_replace('/\s+/', ' ', (string) $deskripsi));

        if ($bersih === '') {
            return '-';
        }

        return mb_strimwidth($bersih, 0, self::MAX_DESKRIPSI, '...', 'UTF-8');
    }
}
