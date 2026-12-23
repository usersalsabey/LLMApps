<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class OllamaService
{
    protected string $baseUrl;
    protected string $defaultModel;
    protected int $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.ollama.base_url', 'http://127.0.0.1:11434'), '/');
        $this->defaultModel = (string) config('services.ollama.default_model', 'llama3.2:3b');
        $this->timeout = (int) config('services.ollama.timeout', 120);
    }

    /**
     * Daftar nama model (tanpa model embedding). Array kosong jika Ollama offline.
     */
    public function listModels(): array
    {
        try {
            $response = Http::timeout(5)->get($this->baseUrl . '/api/tags');

            if (!$response->successful()) {
                return [];
            }

            $rawModels = $response->json('models', []);
            if (!is_array($rawModels)) {
                return [];
            }

            $models = [];
            foreach ($rawModels as $item) {
                $name = $item['name'] ?? null;
                if (is_string($name) && $name !== '' && stripos($name, 'embed') === false) {
                    $models[] = $name;
                }
            }

            return array_values(array_unique($models));
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Kirim chat ke Ollama. Mengembalikan array respons penuh dari Ollama.
     *
     * @throws RuntimeException jika koneksi gagal, HTTP error, atau respons tidak valid.
     */
    public function chat(string $model, array $messages): array
    {
        try {
            $response = Http::timeout($this->timeout)->post($this->baseUrl . '/api/chat', [
                'model' => $model,
                'messages' => $messages,
                'stream' => false,
            ]);
        } catch (Throwable $e) {
            throw new RuntimeException(
                'Tidak dapat terhubung ke Ollama. Pastikan Ollama sedang berjalan dan model sudah di-pull.',
                0,
                $e
            );
        }

        if ($response->successful() && is_array($response->json())) {
            return $response->json();
        }

        $errorDetail = $response->json('error') ?? $response->body() ?: 'Failed to chat with Ollama';
        throw new RuntimeException(is_string($errorDetail) ? $errorDetail : 'Failed to chat with Ollama');
    }
}