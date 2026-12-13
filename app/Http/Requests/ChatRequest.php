<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class ChatRequest extends FormRequest
{
    /**
     * Tentukan apakah pengguna diizinkan mengirim permintaan ini.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi untuk endpoint chatbot.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'pesan' => ['required', 'string', 'max:500'],
            'riwayat' => ['nullable', 'array', 'max:6'],
            'riwayat.*' => ['array'],
            'riwayat.*.peran' => ['required', 'string', 'in:user,bot'],
            'riwayat.*.teks' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * Pesan kesalahan validasi berbahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pesan.required' => 'Pesan wajib diisi.',
            'pesan.string' => 'Pesan harus berupa teks.',
            'pesan.max' => 'Pesan maksimal 500 karakter.',
            'riwayat.array' => 'Riwayat percakapan harus berupa daftar.',
            'riwayat.max' => 'Riwayat percakapan maksimal 6 item.',
            'riwayat.*.array' => 'Format item riwayat tidak valid.',
            'riwayat.*.peran.required' => 'Peran pada riwayat wajib diisi.',
            'riwayat.*.peran.string' => 'Peran pada riwayat harus berupa teks.',
            'riwayat.*.peran.in' => 'Peran pada riwayat harus bernilai user atau bot.',
            'riwayat.*.teks.required' => 'Teks pada riwayat wajib diisi.',
            'riwayat.*.teks.string' => 'Teks pada riwayat harus berupa teks.',
            'riwayat.*.teks.max' => 'Teks pada riwayat maksimal 1000 karakter.',
        ];
    }

    /**
     * Pastikan kegagalan validasi selalu mengembalikan respons JSON 422.
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Data permintaan tidak valid.',
            'errors' => $validator->errors(),
        ], 422));
    }
}
