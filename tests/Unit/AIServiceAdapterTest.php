<?php

namespace Tests\Unit;

use App\Services\AIServiceAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AIServiceAdapterTest extends TestCase
{
    public function test_non_road_image_with_high_model_confidence_is_converted_to_low_score(): void
    {
        config()->set('services.gemini.key', 'test-api-key');
        config()->set('services.gemini.model', 'gemini-3.6-flash');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => '{"is_road_damage": false, "confidence": 100, "label": "non_road", "reason": "Foto menampilkan makanan, bukan jalan."}',
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $adapter = new AIServiceAdapter();
        $file = UploadedFile::fake()->image('foto_biasa.jpg');
        $result = $adapter->validateRoadDamageImage($file);

        $this->assertFalse($result['ai_validation']);
        $this->assertLessThanOrEqual(20.0, $result['ai_confidence']);
        $this->assertSame(1.0, $result['ai_confidence']);
        $this->assertSame('non_road', $result['label']);
    }

    public function test_non_road_image_with_95_model_confidence_converts_to_5_percent(): void
    {
        config()->set('services.gemini.key', 'test-api-key');
        config()->set('services.gemini.model', 'gemini-3.6-flash');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => '{"is_road_damage": false, "confidence": 95, "label": "non_road", "reason": "Bukan jalan rusak."}',
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $adapter = new AIServiceAdapter();
        $file = UploadedFile::fake()->image('bukan_jalan.jpg');
        $result = $adapter->validateRoadDamageImage($file);

        $this->assertFalse($result['ai_validation']);
        $this->assertSame(5.0, $result['ai_confidence']);
    }

    public function test_non_road_image_with_already_low_confidence_stays_within_0_to_20(): void
    {
        config()->set('services.gemini.key', 'test-api-key');
        config()->set('services.gemini.model', 'gemini-3.6-flash');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => '{"is_road_damage": false, "confidence": 12.5, "label": "non_road", "reason": "Tidak ditemukan kerusakan jalan."}',
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $adapter = new AIServiceAdapter();
        $file = UploadedFile::fake()->image('ruangan.jpg');
        $result = $adapter->validateRoadDamageImage($file);

        $this->assertFalse($result['ai_validation']);
        $this->assertSame(12.5, $result['ai_confidence']);
    }

    public function test_valid_road_damage_image_preserves_high_confidence(): void
    {
        config()->set('services.gemini.key', 'test-api-key');
        config()->set('services.gemini.model', 'gemini-3.6-flash');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => '{"is_road_damage": true, "confidence": 96.4, "label": "pothole", "reason": "Terdeteksi lubang aspal cukup dalam."}',
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $adapter = new AIServiceAdapter();
        $file = UploadedFile::fake()->image('lubang_jalan.jpg');
        $result = $adapter->validateRoadDamageImage($file);

        $this->assertTrue($result['ai_validation']);
        $this->assertSame(96.4, $result['ai_confidence']);
        $this->assertSame('pothole', $result['label']);
    }

    public function test_primary_model_503_falls_back_to_backup_gemini_model(): void
    {
        config()->set('services.gemini.key', 'test-api-key');
        config()->set('services.gemini.model', 'gemini-3.6-flash');
        config()->set('services.gemini.fallback_models', ['gemini-3.5-flash-lite', 'gemini-3.1-flash-lite', 'gemini-3.8-flash', 'gemini-2.5-flash-lite']);

        Http::fake([
            '*/models/gemini-3.6-flash:generateContent*' => Http::response([
                'error' => ['code' => 503, 'message' => 'High demand'],
            ], 503),
            '*/models/gemini-3.5-flash-lite:generateContent*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => '{"is_road_damage": false, "confidence": 98, "label": "non_road", "reason": "Ini adalah gambar wallpaper, bukan jalan."}',
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $adapter = new AIServiceAdapter();
        $file = UploadedFile::fake()->image('wallpaper.jpg');
        $result = $adapter->validateRoadDamageImage($file);

        $this->assertFalse($result['ai_validation']);
        $this->assertSame(2.0, $result['ai_confidence']);
        $this->assertSame('non_road', $result['label']);
    }

    public function test_falls_back_across_multiple_models_until_one_succeeds(): void
    {
        config()->set('services.gemini.key', 'test-api-key');
        config()->set('services.gemini.model', 'gemini-3.6-flash');
        config()->set('services.gemini.fallback_models', ['gemini-3.5-flash-lite', 'gemini-3.1-flash-lite']);

        Http::fake([
            '*/models/gemini-3.6-flash:generateContent*' => Http::response(['error' => ['code' => 429]], 429),
            '*/models/gemini-3.5-flash-lite:generateContent*' => Http::response(['error' => ['code' => 503]], 503),
            '*/models/gemini-3.1-flash-lite:generateContent*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => '{"is_road_damage": false, "confidence": 95, "label": "non_road", "reason": "Bukan kerusakan jalan."}',
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $adapter = new AIServiceAdapter();
        $file = UploadedFile::fake()->image('wallpaper2.jpg');
        $result = $adapter->validateRoadDamageImage($file);

        $this->assertFalse($result['ai_validation']);
        $this->assertSame(5.0, $result['ai_confidence']);
        $this->assertSame('non_road', $result['label']);
    }

    public function test_when_all_gemini_models_fail_local_fallback_returns_low_score_and_manual_review(): void
    {
        config()->set('services.gemini.key', 'test-api-key');
        config()->set('services.gemini.model', 'gemini-3.6-flash');
        config()->set('services.gemini.fallback_models', ['gemini-3.5-flash-lite', 'gemini-3.1-flash-lite']);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'error' => ['code' => 503, 'message' => 'Unavailable'],
            ], 503),
        ]);

        $adapter = new AIServiceAdapter();
        $file = UploadedFile::fake()->image('wallpaper_random_name.jpg');
        $result = $adapter->validateRoadDamageImage($file);

        $this->assertFalse($result['ai_validation']);
        $this->assertSame(10.0, $result['ai_confidence']);
        $this->assertSame('manual_review', $result['label']);
    }
}
