<?php

namespace App\Services\Chatbot;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class GeminiClient
{
    private const BASE_URL = 'https://generativelanguage.googleapis.com/v1beta/models';

    public function __construct(
        private readonly PromptSistem $promptSistem = new PromptSistem(),
    ) {
    }

    /**
     * Kirim pertanyaan ke Gemini API dengan riwayat percakapan dan konteks destinasi.
     *
     * @param array<int, array{peran?: string, teks?: string}> $riwayat
     *
     * @throws GeminiException
     */
    public function tanya(string $pesan, array $riwayat, string $konteks): string
    {
        $apiKey = (string) config('services.gemini.key');
        $model = (string) config('services.gemini.model', 'gemini-3.5-flash-lite');

        if ($apiKey === '') {
            throw new GeminiException('Kunci API Gemini belum dikonfigurasi.');
        }

        $url = self::BASE_URL . '/' . $model . ':generateContent';

        $payload = [
            'system_instruction' => [
                'parts' => [
                    ['text' => $this->promptSistem->buat($konteks)],
                ],
            ],
            'contents' => $this->bangunContents($riwayat, $pesan),
        ];

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'x-goog-api-key' => $apiKey,
                ])
                ->post($url, $payload);
        } catch (ConnectionException $e) {
            throw new GeminiException('Koneksi ke layanan Gemini gagal atau habis waktu.', 0, $e);
        }

        if (!$response->successful()) {
            throw new GeminiException('Layanan Gemini mengembalikan status HTTP ' . $response->status() . '.');
        }

        $data = $response->json();
        $teks = data_get($data, 'candidates.0.content.parts.0.text');

        if (!is_string($teks) || trim($teks) === '') {
            throw new GeminiException('Respons Gemini kosong atau diblokir.');
        }

        return trim($teks);
    }

    /**
     * @param array<int, array{peran?: string, teks?: string}> $riwayat
     * @return array<int, array{role: string, parts: array<int, array{text: string}>}>
     */
    private function bangunContents(array $riwayat, string $pesan): array
    {
        $items = [];

        foreach ($riwayat as $item) {
            $peran = $item['peran'] ?? '';
            $teks = trim((string) ($item['teks'] ?? ''));

            if ($teks === '') {
                continue;
            }

            $role = match ($peran) {
                'bot', 'model' => 'model',
                'user' => 'user',
                default => null,
            };

            if ($role === null) {
                continue;
            }

            $items[] = ['role' => $role, 'text' => $teks];
        }

        $items[] = ['role' => 'user', 'text' => trim($pesan)];

        // Pastikan diawali oleh peran user.
        while ($items !== [] && $items[0]['role'] !== 'user') {
            array_shift($items);
        }

        // Gabungkan pesan berurutan yang memiliki peran sama agar selalu bergantian.
        $gabungan = [];
        foreach ($items as $item) {
            $terakhir = count($gabungan) - 1;
            if ($terakhir >= 0 && $gabungan[$terakhir]['role'] === $item['role']) {
                $gabungan[$terakhir]['parts'][0]['text'] .= "\n" . $item['text'];
                continue;
            }

            $gabungan[] = [
                'role' => $item['role'],
                'parts' => [
                    ['text' => $item['text']],
                ],
            ];
        }

        return $gabungan;
    }
}
