<?php

namespace Tests\Feature\Chatbot;

use App\Models\Destinasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatEndpointTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Http::preventStrayRequests();

        config([
            'services.gemini.key' => 'kunci-rahasia-uji',
            'services.gemini.model' => 'gemini-3.5-flash-lite',
        ]);
    }

    public function test_validasi_422_saat_pesan_kosong_terlalu_panjang_atau_riwayat_melebihi_batas(): void
    {
        $this->post('/api/chat', ['pesan' => ''])
            ->assertStatus(422)
            ->assertJsonStructure(['message', 'errors' => ['pesan']]);

        $this->post('/api/chat', ['pesan' => str_repeat('a', 501)])
            ->assertStatus(422)
            ->assertJsonStructure(['message', 'errors' => ['pesan']]);

        $riwayatTujuh = array_fill(0, 7, ['peran' => 'user', 'teks' => 'Halo']);
        $this->post('/api/chat', [
            'pesan' => 'Halo',
            'riwayat' => $riwayatTujuh,
        ])
            ->assertStatus(422)
            ->assertJsonStructure(['message', 'errors' => ['riwayat']]);
    }

    public function test_sukses_memparsing_rujukan_dan_membuang_baris_rujukan_dari_jawaban(): void
    {
        $d1 = $this->buatDestinasi(['nama' => 'Kawah Putih']);
        $d2 = $this->buatDestinasi(['nama' => 'Situ Patenggang', 'jenis' => 'Air & Danau']);

        Http::fake([
            '*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => "Kamu bisa mengunjungi Kawah Putih dan Situ Patenggang.\nRUJUKAN: {$d1->id},{$d2->id}"],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->postJson('/api/chat', [
            'pesan' => 'Rekomendasi wisata sejuk di Ciwidey',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'jawaban' => 'Kamu bisa mengunjungi Kawah Putih dan Situ Patenggang.',
                'sumber' => 'gemini',
                'rujukan' => [
                    [
                        'id' => $d1->id,
                        'nama' => 'Kawah Putih',
                        'url' => route('destinasi.show', $d1->id),
                    ],
                    [
                        'id' => $d2->id,
                        'nama' => 'Situ Patenggang',
                        'url' => route('destinasi.show', $d2->id),
                    ],
                ],
            ]);

        $this->assertStringNotContainsString('RUJUKAN:', $response->json('jawaban'));
    }

    public function test_id_rujukan_yang_tidak_ada_di_database_dibuang(): void
    {
        $d1 = $this->buatDestinasi(['nama' => 'Pantai Pangandaran', 'jenis' => 'Pantai', 'wilayah' => 'Pangandaran']);

        Http::fake([
            '*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => "Coba kunjungi Pantai Pangandaran.\nRUJUKAN: 9999,{$d1->id},8888"],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->postJson('/api/chat', [
            'pesan' => 'Ada pantai apa?',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'jawaban' => 'Coba kunjungi Pantai Pangandaran.',
                'sumber' => 'gemini',
                'rujukan' => [
                    [
                        'id' => $d1->id,
                        'nama' => 'Pantai Pangandaran',
                        'url' => route('destinasi.show', $d1->id),
                    ],
                ],
            ]);
    }

    public function test_gemini_500_menghasilkan_sumber_cadangan(): void
    {
        $d1 = $this->buatDestinasi(['nama' => 'Pantai Pangandaran', 'jenis' => 'Pantai', 'wilayah' => 'Pangandaran']);

        Http::fake([
            '*' => Http::response(['error' => ['message' => 'Internal server error']], 500),
        ]);

        $response = $this->postJson('/api/chat', [
            'pesan' => 'Cari pantai di Pangandaran',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'sumber' => 'cadangan',
                'rujukan' => [
                    [
                        'id' => $d1->id,
                        'nama' => 'Pantai Pangandaran',
                        'url' => route('destinasi.show', $d1->id),
                    ],
                ],
            ]);

        $this->assertStringContainsString('Pantai Pangandaran', $response->json('jawaban'));
    }

    public function test_permintaan_ke_11_dalam_semenit_menghasilkan_429(): void
    {
        $this->buatDestinasi(['nama' => 'Kawah Putih']);

        Http::fake([
            '*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => "Halo!\nRUJUKAN: -"],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        for ($i = 1; $i <= 10; $i++) {
            $this->postJson('/api/chat', ['pesan' => "Pesan ke-$i"])
                ->assertStatus(200);
        }

        $this->postJson('/api/chat', ['pesan' => 'Pesan ke-11'])
            ->assertStatus(429);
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
