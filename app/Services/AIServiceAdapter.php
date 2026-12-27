<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Class AIServiceAdapter
 * Sesuai Bab 3.3 (TR-05) & Bab 4.4 Class Diagram Proposal ROVIX:
 * Pembungkus HTTP Client ke Google Gemini Multimodal API untuk memvalidasi
 * keabsahan objek kerusakan jalan pada foto aduan warga secara otomatis (FR-03),
 * dilengkapi fallback heuristik lokal gratis apabila API Key belum dikonfigurasi.
 */
class AIServiceAdapter
{
    /**
     * Validasi berkas citra kerusakan jalan menggunakan Gemini Vision API / Fallback Lokal
     *
     * @param  UploadedFile|string  $image  File upload atau path file gambar
     * @return array{ai_validation: bool, ai_confidence: float, label: string, message: string}
     */
    public function validateRoadDamageImage(UploadedFile|string $image): array
    {
        $apiKey = config('services.gemini.key', env('GEMINI_API_KEY'));
        $primaryModel = (string) config('services.gemini.model', env('GEMINI_MODEL', 'gemini-3.6-flash'));
        $fallbackConfig = config('services.gemini.fallback_models');
        if (is_array($fallbackConfig)) {
            $fallbackModels = $fallbackConfig;
        } else {
            $fallbackModels = array_filter(array_map(
                'trim',
                explode(',', (string) env('GEMINI_FALLBACK_MODELS', 'gemini-3.5-flash-lite,gemini-3.1-flash-lite,gemini-3.8-flash,gemini-2.5-flash-lite'))
            ));
        }
        $models = array_values(array_unique(array_filter(array_merge([$primaryModel], $fallbackModels))));

        // Jika GEMINI_API_KEY tersedia, panggil Google Gemini Multimodal API via Laravel HTTP Client
        if (! empty($apiKey)) {
            $binary = $image instanceof UploadedFile
                ? file_get_contents($image->getRealPath())
                : (file_exists($image) ? file_get_contents($image) : '');

            $mimeType = $image instanceof UploadedFile
                ? ($image->getMimeType() ?: 'image/jpeg')
                : 'image/jpeg';

            if (! empty($binary)) {
                $prompt = 'Anda adalah sistem AI Computer Vision ROVIX Dinas Pekerjaan Umum. Analisis apakah foto ini menampilkan kerusakan infrastruktur jalan/trotoar (lubang/pothole, aspal amblas, atau retak jalan). Nilai "confidence" HARUS berarti persentase keyakinan (0-100) bahwa foto ini BENAR-BENAR menampilkan kerusakan jalan: jika is_road_damage bernilai true berikan skor 60-100; jika is_road_damage bernilai false (bukan jalan atau jalan normal tanpa kerusakan) berikan skor rendah 0-20. Balas HANYA dalam format JSON: {"is_road_damage": true/false, "confidence": 0-100, "label": "pothole/subsidence/cracks/non_road", "reason": "penjelasan singkat"}';

                foreach ($models as $model) {
                    try {
                        $response = Http::timeout(12)->post(
                            "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
                            [
                                'contents' => [
                                    [
                                        'parts' => [
                                            [
                                                'text' => $prompt,
                                            ],
                                            [
                                                'inline_data' => [
                                                    'mime_type' => $mimeType,
                                                    'data' => base64_encode($binary),
                                                ],
                                            ],
                                        ],
                                    ],
                                ],
                            ]
                        );

                        if ($response->successful()) {
                            $rawText = data_get($response->json(), 'candidates.0.content.parts.0.text', '');
                            if (preg_match('/\{.*\}/s', (string) $rawText, $matches)) {
                                $parsed = json_decode($matches[0], true);
                                if (is_array($parsed)) {
                                    $isRoadDamage = filter_var($parsed['is_road_damage'] ?? false, FILTER_VALIDATE_BOOLEAN);
                                    $rawConfidence = (float) ($parsed['confidence'] ?? ($isRoadDamage ? 94.50 : 10.00));
                                    $confidence = $this->normalizeConfidence($isRoadDamage, $rawConfidence);

                                    return [
                                        'ai_validation' => $isRoadDamage,
                                        'ai_confidence' => $confidence,
                                        'label' => (string) ($parsed['label'] ?? ($isRoadDamage ? 'pothole' : 'non_road')),
                                        'message' => (string) ($parsed['reason'] ?? 'Tervalidasi oleh Gemini Vision API.'),
                                    ];
                                }
                            }

                            Log::warning("ROVIX AIServiceAdapter [{$model}] respons JSON tidak valid.");
                        } else {
                            Log::warning("ROVIX AIServiceAdapter [{$model}] Gemini API error (HTTP " . $response->status() . '): ' . substr($response->body(), 0, 300));
                        }
                    } catch (\Throwable $e) {
                        Log::warning("ROVIX AIServiceAdapter [{$model}] gagal: " . $e->getMessage());
                    }
                }
            }
        }

        // Fallback aman: jangan pernah mengembalikan skor tinggi palsu saat AI Vision gagal
        return $this->analyzeImageLocally($image);
    }

    /**
     * Normalisasi skor keyakinan AI agar selalu merepresentasikan keyakinan
     * bahwa citra memuat kerusakan jalan (0-100).
     * Jika objek bukan jalan (is_road_damage = false), skor dipastikan rendah (0-20%).
     */
    protected function normalizeConfidence(bool $isRoadDamage, float $rawConfidence): float
    {
        $clamped = max(0.0, min(100.0, $rawConfidence));

        if (! $isRoadDamage) {
            // Jika model mengembalikan skor tinggi (misal 90-100% yakin bukan jalan), balikkan ke 100 - skor
            $converted = $clamped > 20.0 ? (100.0 - $clamped) : $clamped;

            return round(max(1.0, min(20.0, $converted)), 2);
        }

        return round($clamped, 2);
    }

    /**
     * Fallback aman saat API Gemini tidak tersedia/gagal.
     * Menandai citra untuk pemeriksaan manual oleh Admin Dinas PU dengan skor rendah (1-20%),
     * tidak pernah mengembalikan skor tinggi palsu (90-98.5%).
     */
    protected function analyzeImageLocally(UploadedFile|string $image): array
    {
        $filename = $image instanceof UploadedFile
            ? strtolower($image->getClientOriginalName())
            : strtolower(basename((string) $image));

        foreach (['selfie', 'meme', 'kucing', 'makanan', 'avatar', 'logo', 'spam'] as $spamKeyword) {
            if (str_contains($filename, $spamKeyword)) {
                return [
                    'ai_validation' => false,
                    'ai_confidence' => 5.00,
                    'label' => 'non_road',
                    'message' => 'Citra terdeteksi bukan objek kerusakan infrastruktur jalan.',
                ];
            }
        }

        return [
            'ai_validation' => false,
            'ai_confidence' => 10.00,
            'label' => 'manual_review',
            'message' => 'Validasi AI sementara tidak tersedia, ditandai untuk pemeriksaan manual oleh Admin Dinas PU.',
        ];
    }
}
