<?php

namespace Tests\Feature\Chatbot;

use App\Services\Chatbot\GeminiClient;
use App\Services\Chatbot\GeminiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeminiClientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();

        config([
            'services.gemini.key' => 'kunci-rahasia-uji',
            'services.gemini.model' => 'gemini-3.5-flash-lite',
        ]);
    }

    public function test_tanya_sukses_mengirim_header_dan_body_sesuai_spesifikasi(): void
    {
        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => "Kawah Putih cocok untuk liburan sejuk.\nRUJUKAN: 1"],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $riwayat = [
            ['peran' => 'bot', 'teks' => 'Halo, ada yang bisa dibantu?'],
            ['peran' => 'user', 'teks' => 'Halo'],
            ['peran' => 'user', 'teks' => 'Saya suka tempat sejuk'],
            ['peran' => 'bot', 'teks' => 'Ada Kawah Putih di Ciwidey.'],
        ];

        $jawaban = app(GeminiClient::class)->tanya('Berapa tiketnya?', $riwayat, '[1] Kawah Putih | Pegunungan');

        $this->assertSame("Kawah Putih cocok untuk liburan sejuk.\nRUJUKAN: 1", $jawaban);

        Http::assertSent(function (Request $request): bool {
            $body = $request->data();

            $this->assertSame('kunci-rahasia-uji', $request->header('x-goog-api-key')[0] ?? null);
            $this->assertArrayNotHasKey('temperature', $body);
            $this->assertArrayNotHasKey('top_p', $body);
            $this->assertArrayNotHasKey('top_k', $body);
            $this->assertArrayNotHasKey('generationConfig', $body);

            $contents = $body['contents'] ?? [];
            $this->assertCount(3, $contents);
            $this->assertSame('user', $contents[0]['role']);
            $this->assertSame("Halo\nSaya suka tempat sejuk", $contents[0]['parts'][0]['text']);
            $this->assertSame('model', $contents[1]['role']);
            $this->assertSame('Ada Kawah Putih di Ciwidey.', $contents[1]['parts'][0]['text']);
            $this->assertSame('user', $contents[2]['role']);
            $this->assertSame('Berapa tiketnya?', $contents[2]['parts'][0]['text']);

            $systemText = $body['system_instruction']['parts'][0]['text'] ?? '';
            $this->assertStringContainsString('RUJUKAN:', $systemText);
            $this->assertStringContainsString('VIKOR', $systemText);

            return true;
        });
    }

    public function test_tanya_respons_429_melempar_gemini_exception(): void
    {
        Http::fake([
            '*' => Http::response(['error' => ['message' => 'Rate limit exceeded']], 429),
        ]);

        $this->expectException(GeminiException::class);

        app(GeminiClient::class)->tanya('Halo', [], 'konteks');
    }

    public function test_tanya_respons_500_melempar_gemini_exception(): void
    {
        Http::fake([
            '*' => Http::response(['error' => ['message' => 'Internal server error']], 500),
        ]);

        $this->expectException(GeminiException::class);

        app(GeminiClient::class)->tanya('Halo', [], 'konteks');
    }

    public function test_tanya_connection_exception_melempar_gemini_exception(): void
    {
        Http::fake(function (): void {
            throw new ConnectionException('Connection timed out');
        });

        $this->expectException(GeminiException::class);

        app(GeminiClient::class)->tanya('Halo', [], 'konteks');
    }

    public function test_tanya_candidates_kosong_melempar_gemini_exception(): void
    {
        Http::fake([
            '*' => Http::response(['candidates' => []], 200),
        ]);

        $this->expectException(GeminiException::class);

        app(GeminiClient::class)->tanya('Halo', [], 'konteks');
    }
}
