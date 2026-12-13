<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChatRequest;
use App\Models\Destinasi;
use App\Services\Chatbot\ChatContext;
use App\Services\Chatbot\ChatFallback;
use App\Services\Chatbot\GeminiClient;
use App\Services\Chatbot\GeminiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class ChatController extends Controller
{
    private const MAX_RUJUKAN = 3;

    public function __invoke(
        ChatRequest $request,
        ChatContext $context,
        GeminiClient $gemini,
        ChatFallback $fallback
    ): JsonResponse {
        $pesan = (string) $request->validated('pesan');
        $riwayat = $request->validated('riwayat', []) ?? [];

        $konteksData = $context->build();

        try {
            $teksMentah = $gemini->tanya($pesan, $riwayat, $konteksData['teks']);
            [$jawaban, $rawIds] = $this->pisahkanRujukan($teksMentah);

            return response()->json([
                'jawaban' => $jawaban,
                'rujukan' => $this->bangunRujukan($rawIds),
                'sumber' => 'gemini',
            ]);
        } catch (GeminiException $e) {
            Log::warning('Chatbot Gemini gagal, beralih ke cadangan.', [
                'error' => $e::class,
                'status' => $this->ekstrakStatusHttp($e),
            ]);

            $hasil = $fallback->jawab($pesan);

            return response()->json([
                'jawaban' => $hasil['jawaban'],
                'rujukan' => $this->bangunRujukan($hasil['ids']),
                'sumber' => 'cadangan',
            ]);
        }
    }

    /**
     * Pisahkan baris terakhir berformat "RUJUKAN: ..." dari teks jawaban dan ekstrak ID numeriknya.
     *
     * @return array{0: string, 1: array<int, int>}
     */
    private function pisahkanRujukan(string $teks): array
    {
        $ids = [];

        if (preg_match('/(?:\r?\n|^)\s*RUJUKAN:\s*([^\r\n]*)\s*$/mi', $teks, $matches, PREG_OFFSET_CAPTURE)) {
            $offset = $matches[0][1];
            $nilaiRujukan = trim($matches[1][0]);
            $teks = rtrim(substr($teks, 0, $offset));

            if ($nilaiRujukan !== '' && $nilaiRujukan !== '-') {
                if (preg_match_all('/\d+/', $nilaiRujukan, $angka)) {
                    $ids = array_values(array_unique(array_map('intval', $angka[0])));
                }
            }
        }

        return [$teks, $ids];
    }

    /**
     * Validasi ID destinasi terhadap database (maksimal 3) dan bentuk struktur rujukan.
     *
     * @param array<int, int> $ids
     * @return array<int, array{id: int, nama: string, url: string}>
     */
    private function bangunRujukan(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $destinasiById = Destinasi::query()
            ->whereIn('id', $ids)
            ->get(['id', 'nama'])
            ->keyBy('id');

        $rujukan = [];
        foreach ($ids as $id) {
            $destinasi = $destinasiById->get($id);
            if ($destinasi === null) {
                continue;
            }

            $rujukan[] = [
                'id' => (int) $destinasi->id,
                'nama' => (string) $destinasi->nama,
                'url' => route('destinasi.show', $destinasi->id),
            ];

            if (count($rujukan) >= self::MAX_RUJUKAN) {
                break;
            }
        }

        return $rujukan;
    }

    private function ekstrakStatusHttp(GeminiException $e): ?int
    {
        if (preg_match('/status HTTP (\d{3})/', $e->getMessage(), $matches)) {
            return (int) $matches[1];
        }

        return null;
    }
}
