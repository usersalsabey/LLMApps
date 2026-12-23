<?php

namespace App\Http\Controllers\Asn5;

use App\Http\Controllers\Controller;
use App\Services\OllamaService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class ChatController extends Controller
{
    public function store(Request $request, OllamaService $ollama)
    {
        $data = $request->validate([
            'message' => 'required|string|max:4000',
            'ai_persona_id' => 'nullable|integer',
            'chat_session_id' => 'nullable|integer',
        ]);
        $user = $request->user();

        if (! empty($data['chat_session_id'])) {
            $session = $user->chatSessions()->findOrFail($data['chat_session_id']);
            $persona = $session->persona;
        } else {
            $persona = empty($data['ai_persona_id'])
                ? null
                : $user->aiPersonas()->findOrFail($data['ai_persona_id']);

            $defaults = config('llm.options');
            $attributes = [
                'ai_persona_id' => $persona?->id,
                'system_prompt' => $persona?->system_prompt
                    ?? File::get(config('llm.system_prompt_path')),
            ];
            foreach (array_keys($defaults) as $key) {
                $attributes[$key] = $persona ? $persona->$key : $defaults[$key];
            }
            if (Schema::hasColumn('chat_sessions', 'title')) {
                $attributes['title'] = str($data['message'])->limit(50)->toString();
            }
            $session = $user->chatSessions()->create($attributes);
        }

        $session->messages()->create(['role' => 'user', 'content' => $data['message']]);

        $system = $session->system_prompt
            ."\n\n<dokumen>\n".File::get(config('llm.document_path'))."\n</dokumen>";

        $messages = $session->messages()->orderBy('id')->get()
            ->map(fn ($m) => ['role' => $m->role, 'content' => $m->content])
            ->prepend(['role' => 'system', 'content' => $system])
            ->values()->all();

        $model = $persona?->default_model ?: config('llm.chat_model');

        try {
            $raw = $ollama->chat($model, $messages, [
                'temperature' => $session->temperature,
                'top_p' => $session->top_p,
                'num_ctx' => $session->num_ctx,
                'max_tokens' => $session->max_tokens,
                'format' => 'json',
            ]);
        } catch (ConnectionException|RequestException|RuntimeException $e) {
            report($e);

            return response()->json(['message' => 'Layanan Ollama tidak dapat dihubungi.'], 502);
        }

        $answer = json_decode($raw, true);

        if (! is_array($answer)
            || ! is_string($answer['jawaban'] ?? null)
            || ! is_bool($answer['sumber_ditemukan'] ?? null)
            || ! in_array($answer['tingkat_keyakinan'] ?? null, ['tinggi', 'sedang', 'rendah'], true)) {
            return response()->json(['message' => 'Format jawaban model tidak sesuai skema.', 'raw' => $raw], 502);
        }

        $session->messages()->create(['role' => 'assistant', 'content' => $raw]);

        return response()->json([
            'chat_session_id' => $session->id,
            'model' => $model,
            'raw' => $raw,
            'data' => $answer,
        ], 201);
    }
}
