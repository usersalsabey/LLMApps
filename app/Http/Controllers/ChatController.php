<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\User;
use App\Services\OllamaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

class ChatController extends Controller
{
    protected OllamaService $ollamaService;

    public function __construct(OllamaService $ollamaService)
    {
        $this->ollamaService = $ollamaService;
    }

    public function index(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();
        $sessions = $user->chatSessions()->latest()->get();
        $firstSession = $sessions->first();

        $activeSessionId = $request->input('session', $firstSession?->id);
        $session = $sessions->firstWhere('id', (int) $activeSessionId) ?? $firstSession;

        // [PERUBAHAN 1] pesan sesi aktif dikirim ke view
        $messages = $session
            ? $session->messages()->orderBy('id')->get()
            : collect();

        $models = $this->ollamaService->listModels();

        // [PERUBAHAN 2] status Online/Offline dikirim ke view
        $ollamaOnline = ! empty($models);

        if (empty($models)) {
            $fallbackModel = $session?->model ?? $firstSession?->model ?? config('services.ollama.default_model');
            $models = $fallbackModel ? [$fallbackModel] : [];
        }

        return view('chat.index', compact('sessions', 'session', 'models', 'messages', 'ollamaOnline'));
    }

    public function storeSession(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'model' => 'nullable|string|max:100',
        ]);

        $model = $validated['model'] ?? config('services.ollama.default_model');

        $session = ChatSession::create([
            'user_id' => $user->id,
            'title' => 'New Chat',
            'model' => $model,
        ]);

        return redirect()->route('chat.index', ['session' => $session->id]);
    }

    public function destroySession(ChatSession $chatSession)
    {
        abort_unless($chatSession->user_id === Auth::id(), 403);

        $chatSession->delete();

        return redirect()->route('chat.index');
    }

    public function storeMessage(Request $request, ChatSession $chatSession)
    {
        abort_unless($chatSession->user_id === Auth::id(), 403);

        $validated = $request->validate([
            'message' => 'required|string|max:10000',
            'model' => 'nullable|string|max:100',
        ]);

        $message = $validated['message'];
        $model = $validated['model'] ?? $chatSession->model ?? config('services.ollama.default_model');

        $userMessage = ChatMessage::create([
            'chat_session_id' => $chatSession->id,
            'role' => 'user',
            'content' => $message,
        ]);

        if ($chatSession->title === 'New Chat') {
            $chatSession->update([
                'title' => mb_substr($message, 0, 255),
            ]);
        }

        $messages = $chatSession->messages()
            ->orderBy('id')
            ->get(['role', 'content'])
            ->map(fn (ChatMessage $msg) => [
                'role' => $msg->role,
                'content' => $msg->content,
            ])
            ->toArray();

        try {
            $response = $this->ollamaService->chat($model, $messages);
            $assistantContent = $response['message']['content'] ?? '';

            if (!is_string($assistantContent) || trim($assistantContent) === '') {
                throw new \RuntimeException('Empty response from Ollama');
            }

            $assistantMessage = ChatMessage::create([
                'chat_session_id' => $chatSession->id,
                'role' => 'assistant',
                'content' => $assistantContent,
            ]);

            // [PERUBAHAN 3] simpan model yang dipilih ke sesi
            $chatSession->update(['model' => $model]);
        } catch (Throwable $e) {
            $userMessage->delete();

            return response()->json([
                'error' => $e->getMessage(),
            ], 502);
        }

        return response()->json([
            'user_message' => $userMessage->content,
            'assistant_message' => $assistantMessage->content,
            'session_title' => $chatSession->fresh()->title,
        ]);
    }
}