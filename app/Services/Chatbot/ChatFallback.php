<?php

namespace App\Services\Chatbot;

use App\Models\Destinasi;

class ChatFallback
{
    private const MAX_HASIL = 3;

    /**
     * Kata umum yang diabaikan saat mengekstrak kata kunci pencarian.
     *
     * @var array<int, string>
     */
    private const STOP_WORDS = [
        'ada', 'apa', 'atau', 'bagaimana', 'bisa', 'buat', 'cari', 'carikan',
        'dan', 'dari', 'dengan', 'di', 'dong', 'info', 'ingin', 'jabar',
        'jawa', 'barat', 'kalau', 'ke', 'mana', 'mau', 'minta', 'rekomendasi',
        'saran', 'saya', 'sekitar', 'tempat', 'tentang', 'tolong', 'untuk',
        'wisata', 'yang', 'yg',
    ];

    /**
     * Jawab pertanyaan pengguna dengan pencarian kata kunci pada nama, jenis, dan wilayah destinasi.
     *
     * @return array{jawaban: string, ids: array<int, int>}
     */
    public function jawab(string $pesan): array
    {
        $kataKunci = $this->ekstrakKataKunci($pesan);

        if ($kataKunci === []) {
            return $this->jawabanTidakCocok();
        }

        $query = Destinasi::query();

        $query->where(function ($sub) use ($kataKunci): void {
            foreach ($kataKunci as $kata) {
                $pola = '%' . $kata . '%';
                $sub->orWhereRaw('LOWER(nama) LIKE ?', [$pola])
                    ->orWhereRaw('LOWER(jenis) LIKE ?', [$pola])
                    ->orWhereRaw('LOWER(wilayah) LIKE ?', [$pola]);
            }
        });

        $hasil = $query
            ->orderByDesc('rating')
            ->limit(self::MAX_HASIL)
            ->get(['id', 'nama', 'jenis', 'wilayah', 'biaya', 'rating']);

        if ($hasil->isEmpty()) {
            return $this->jawabanTidakCocok();
        }

        $baris = ['Berikut destinasi yang sesuai dengan pencarianmu:'];
        $ids = [];

        foreach ($hasil as $item) {
            $ids[] = (int) $item->id;
            $biaya = (int) $item->biaya === 0
                ? 'Gratis'
                : 'Rp' . number_format((int) $item->biaya, 0, ',', '.');
            $rating = number_format((float) $item->rating, 1, '.', '');

            $baris[] = "- {$item->nama} ({$item->jenis}, {$item->wilayah}) — Tiket {$biaya}, rating {$rating}/5";
        }

        return [
            'jawaban' => implode("\n", $baris),
            'ids' => $ids,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function ekstrakKataKunci(string $pesan): array
    {
        $bersih = mb_strtolower(trim($pesan), 'UTF-8');
        $pecah = preg_split('/[^\p{L}\p{N}]+/u', $bersih, -1, PREG_SPLIT_NO_EMPTY);

        if (!is_array($pecah)) {
            return [];
        }

        $kandidat = array_values(array_filter(
            $pecah,
            fn (string $kata): bool => mb_strlen($kata, 'UTF-8') >= 2
        ));

        $tersaring = array_values(array_filter(
            $kandidat,
            fn (string $kata): bool => !in_array($kata, self::STOP_WORDS, true)
        ));

        return $tersaring !== [] ? $tersaring : $kandidat;
    }

    /**
     * @return array{jawaban: string, ids: array<int, int>}
     */
    private function jawabanTidakCocok(): array
    {
        return [
            'jawaban' => "Maaf, saya belum menemukan destinasi yang cocok di data kami.\n"
                . "Coba tanyakan dengan kata kunci nama tempat, jenis wisata, atau wilayah, misalnya:\n"
                . "- \"Pantai di Pangandaran\"\n"
                . "- \"Wisata pegunungan di Bandung\"\n"
                . "- \"Curug di Sukabumi\"",
            'ids' => [],
        ];
    }
}
