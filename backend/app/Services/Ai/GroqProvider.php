<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class GroqProvider
{
    private string $apiKey;
    private string $model;
    private string $baseUrl = 'https://api.groq.com/openai/v1';

    public function __construct()
    {
        $this->apiKey = config('services.groq.api_key', env('GROQ_API_KEY', ''));
        $this->model = config('services.groq.stt_model', env('GROQ_STT_MODEL', 'whisper-large-v3-turbo'));
    }

    /**
     * Transcribe audio with word-level timestamps
     */
    public function transcribe(string $audioPath, ?string $language = null): array
    {
        if (empty($this->apiKey)) {
            throw new RuntimeException('Groq API key not configured');
        }

        // Prepare audio file
        $audioContent = file_get_contents($audioPath);
        $filename = basename($audioPath);

        $response = Http::timeout(120)
            ->withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
            ])
            ->attach('file', $audioContent, $filename)
            ->post("{$this->baseUrl}/audio/transcriptions", [
                'model' => $this->model,
                'response_format' => 'verbose_json',
                'timestamp_granularities' => ['word', 'segment'],
                'language' => $language,
            ]);

        if (!$response->successful()) {
            throw new RuntimeException(
                "Groq API error: {$response->status()} - {$response->body()}"
            );
        }

        $data = $response->json();

        return [
            'text' => $data['text'] ?? '',
            'language' => $data['language'] ?? null,
            'duration' => $data['duration'] ?? null,
            'words' => $data['words'] ?? [],
            'segments' => $data['segments'] ?? [],
        ];
    }

    /**
     * Extract speech segments with timing from audio asset
     */
    public function extractSpeechTimings(int $assetId): array
    {
        $asset = \DB::table('media_assets')->where('id', $assetId)->first();
        
        if (!$asset) {
            throw new RuntimeException("Asset {$assetId} not found");
        }

        // Check cache
        $cached = \DB::table('asset_analyses')
            ->where('asset_id', $assetId)
            ->where('analysis_version', 'speech_v1')
            ->first();

        if ($cached) {
            return json_decode($cached->speech_data, true);
        }

        // Download audio file
        $audioPath = Storage::disk('local')->path($asset->object_key);
        
        if (!file_exists($audioPath)) {
            throw new RuntimeException("Audio file not found: {$audioPath}");
        }

        // Transcribe
        $result = $this->transcribe($audioPath);

        // Store in cache
        \DB::table('asset_analyses')->insert([
            'asset_id' => $assetId,
            'analysis_version' => 'speech_v1',
            'speech_data' => json_encode($result),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $result;
    }
}
