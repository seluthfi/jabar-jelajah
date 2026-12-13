<?php

namespace Tests\Feature\Chatbot;

use App\Models\Destinasi;
use App\Services\Chatbot\ChatFallback;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatFallbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_jawab_cocok_case_insensitive_dan_maksimal_3_hasil(): void
    {
        $d1 = $this->buatDestinasi(['nama' => 'Pantai Pangandaran', 'jenis' => 'Pantai', 'wilayah' => 'Pangandaran', 'rating' => 4.8]);
        $d2 = $this->buatDestinasi(['nama' => 'Pantai Batu Karas', 'jenis' => 'Pantai', 'wilayah' => 'Pangandaran', 'rating' => 4.7]);
        $d3 = $this->buatDestinasi(['nama' => 'Pantai Pelabuhan Ratu', 'jenis' => 'Pantai', 'wilayah' => 'Sukabumi', 'rating' => 4.6]);
        $d4 = $this->buatDestinasi(['nama' => 'Pantai Santolo', 'jenis' => 'Pantai', 'wilayah' => 'Garut', 'rating' => 4.5]);
        $this->buatDestinasi(['nama' => 'Kawah Putih', 'jenis' => 'Pegunungan', 'wilayah' => 'Bandung', 'rating' => 4.9]);

        $hasil = app(ChatFallback::class)->jawab('Ada PANTAI bagus di Jawa Barat?');

        $this->assertCount(3, $hasil['ids']);
        $this->assertSame([$d1->id, $d2->id, $d3->id], $hasil['ids']);
        $this->assertNotContains($d4->id, $hasil['ids']);
        $this->assertStringContainsString('Pantai Pangandaran', $hasil['jawaban']);
        $this->assertStringContainsString('Pantai Batu Karas', $hasil['jawaban']);
        $this->assertStringContainsString('Pantai Pelabuhan Ratu', $hasil['jawaban']);
    }

    public function test_jawab_tidak_cocok_mengembalikan_saran_sopan(): void
    {
        $this->buatDestinasi(['nama' => 'Kawah Putih', 'jenis' => 'Pegunungan', 'wilayah' => 'Bandung']);

        $hasil = app(ChatFallback::class)->jawab('Destinasi luar angkasa planet mars');

        $this->assertSame([], $hasil['ids']);
        $this->assertStringContainsString('Maaf', $hasil['jawaban']);
        $this->assertStringContainsString('Coba tanyakan', $hasil['jawaban']);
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
