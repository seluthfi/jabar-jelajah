<?php

namespace Tests\Feature\Chatbot;

use App\Models\Destinasi;
use App\Services\Chatbot\ChatContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ChatContextTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_jumlah_baris_sama_dengan_jumlah_destinasi(): void
    {
        $d1 = $this->buatDestinasi(['nama' => 'Kawah Putih']);
        $d2 = $this->buatDestinasi(['nama' => 'Pantai Pangandaran', 'jenis' => 'Pantai']);
        $d3 = $this->buatDestinasi(['nama' => 'Situ Patenggang', 'jenis' => 'Air & Danau']);

        $hasil = app(ChatContext::class)->build();

        $baris = array_values(array_filter(explode("\n", $hasil['teks']), fn (string $line) => $line !== ''));

        $this->assertCount(3, $baris);
        $this->assertSame([$d1->id, $d2->id, $d3->id], $hasil['ids']);
        $this->assertStringStartsWith("[{$d1->id}] Kawah Putih |", $baris[0]);
    }

    public function test_deskripsi_panjang_terpotong_maksimal_160_karakter(): void
    {
        $deskripsiPanjang = str_repeat('Pemandangan alam yang indah dan sejuk. ', 10);
        $this->buatDestinasi([
            'nama' => 'Tangkuban Perahu',
            'deskripsi' => $deskripsiPanjang,
        ]);

        $hasil = app(ChatContext::class)->build();
        $bagian = explode(' | ', $hasil['teks']);
        $deskripsiTersimpan = end($bagian);

        $this->assertIsString($deskripsiTersimpan);
        $this->assertLessThanOrEqual(160, mb_strlen($deskripsiTersimpan, 'UTF-8'));
        $this->assertStringEndsWith('...', $deskripsiTersimpan);
    }

    public function test_panggilan_kedua_tidak_menjalankan_query_dan_flush_menghapus_cache(): void
    {
        $this->buatDestinasi(['nama' => 'Curug Cikaso', 'jenis' => 'Air & Danau']);

        $context = app(ChatContext::class);

        $pertama = $context->build();

        DB::enableQueryLog();
        DB::flushQueryLog();

        $kedua = $context->build();

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertSame($pertama, $kedua);
        $this->assertCount(0, $queries);

        $context->flush();
        $this->assertFalse(Cache::has(ChatContext::CACHE_KEY));
    }

    private function buatDestinasi(array $atribut = []): Destinasi
    {
        return Destinasi::create(array_merge([
            'nama' => 'Destinasi Contoh',
            'jenis' => 'Pegunungan',
            'wilayah' => 'Bandung, Jawa Barat',
            'lat' => -6.9175,
            'lon' => 107.6191,
            'biaya' => 25000,
            'rating' => 4.5,
            'suhu' => 20,
            'keramaian' => 3,
            'fasilitas' => 4,
            'deskripsi' => 'Deskripsi singkat destinasi wisata.',
            'foto' => null,
            'sumber' => 'Disparbud',
            'diperbarui' => '2026-01-01',
        ], $atribut));
    }
}
