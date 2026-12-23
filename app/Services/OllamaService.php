<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class OllamaService
{
    /**
     *
     */
    public function listModels(): array
    {
        try {
            $response = Http::timeout(5)->get($this->url('/api/tags'));

            if (! $response->successful()) {
                return [];
            }

            return collect($response->json('models', []))
                ->pluck('name')
                ->filter(fn ($name) => is_string($name) && $name !== '' && stripos($name, 'embed') === false)
                ->unique()
                ->values()
                ->all();
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * 
     *
     * @throws RuntimeException 
     */
    public function chat(string $model, array $messages, array $options = []): string
    {
        $options = array_filter($options, fn ($value) => $value !== null);
        $payload = ['model' => $model, 'messages' => $messages, 'stream' => false];

        
        if (isset($options['format'])) {
            $payload['format'] = $options['format'];
            unset($options['format']);
        }


        if (isset($options['max_tokens'])) {
            $options['num_predict'] = $options['max_tokens'];
            unset($options['max_tokens']);
        }

        if ($options !== []) {
            $payload['options'] = $options;
        }

        try {
            $response = Http::timeout((int) config('services.ollama.timeout'))
                ->post($this->url('/api/chat'), $payload);
        } catch (Throwable $e) {
            throw new RuntimeException(
                'Tidak dapat terhubung ke Ollama. Pastikan Ollama sedang berjalan dan model sudah di-pull.',
                0,
                $e
            );
        }

        $content = $response->json('message.content');

        if (! $response->successful() || ! is_string($content)) {
            $error = $response->json('error');

            throw new RuntimeException(is_string($error) ? $error : 'Gagal mendapatkan respons dari Ollama.');
        }

        return $content;
    }

    private function url(string $path): string
    {
        return rtrim((string) config('services.ollama.base_url'), '/').$path;
    }
}