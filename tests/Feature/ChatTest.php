<?php

namespace Tests\Feature;

use App\Models\ChatSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/chat')->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_open_chat_and_see_models(): void
    {
        Http::fake([
            '*/api/tags' => Http::response([
                'models' => [
                    ['name' => 'llama3.2:3b'],
                    ['name' => 'qwen2.5-coder:7b'],
                    ['name' => 'nomic-embed-text:latest'],
                ],
            ], 200),
        ]);

        $user = User::factory()->create();
        ChatSession::create([
            'user_id' => $user->id,
            'title' => 'New Chat',
            'model' => 'llama3.2:3b',
        ]);

        $this->actingAs($user)
            ->get('/chat')
            ->assertOk()
            ->assertSee('llama3.2:3b')
            ->assertSee('qwen2.5-coder:7b')
            ->assertDontSee('nomic-embed-text')
            ->assertSee('Online');
    }

    public function test_user_can_create_session_and_send_message(): void
    {
        Http::fake([
            '*/api/chat' => Http::response([
                'message' => ['role' => 'assistant', 'content' => 'Halo! Ada yang bisa dibantu?'],
            ], 200),
        ]);

        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/chat/sessions');

        $session = ChatSession::where('user_id', $user->id)->firstOrFail();
        $response->assertRedirect(route('chat.index', ['session' => $session->id]));

        $this->actingAs($user)
            ->postJson(route('chat.messages.store', $session), ['message' => 'Halo Ollama'])
            ->assertOk()
            ->assertJsonPath('user_message', 'Halo Ollama')
            ->assertJsonPath('assistant_message', 'Halo! Ada yang bisa dibantu?')
            ->assertJsonPath('session_title', 'Halo Ollama');

        $this->assertDatabaseHas('chat_messages', [
            'chat_session_id' => $session->id,
            'role' => 'user',
            'content' => 'Halo Ollama',
        ]);
        $this->assertDatabaseHas('chat_messages', [
            'chat_session_id' => $session->id,
            'role' => 'assistant',
            'content' => 'Halo! Ada yang bisa dibantu?',
        ]);
    }

    public function test_other_user_cannot_send_to_or_delete_someone_elses_session(): void
    {
        Http::fake();

        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $session = ChatSession::create([
            'user_id' => $owner->id,
            'title' => 'New Chat',
            'model' => 'llama3.2:3b',
        ]);

        $this->actingAs($intruder)
            ->postJson(route('chat.messages.store', $session), ['message' => 'Halo'])
            ->assertForbidden();

        $this->actingAs($intruder)
            ->delete(route('chat.sessions.destroy', $session))
            ->assertForbidden();

        $this->assertDatabaseHas('chat_sessions', ['id' => $session->id]);
    }

    public function test_ollama_connection_failure_returns_502_and_leaves_no_dangling_message(): void
    {
        Http::fake([
            '*/api/chat' => fn () => throw new ConnectionException('Connection refused'),
        ]);

        $user = User::factory()->create();
        $session = ChatSession::create([
            'user_id' => $user->id,
            'title' => 'New Chat',
            'model' => 'llama3.2:3b',
        ]);

        $this->actingAs($user)
            ->postJson(route('chat.messages.store', $session), ['message' => 'Halo'])
            ->assertStatus(502)
            ->assertJsonStructure(['error']);

        $this->assertDatabaseCount('chat_messages', 0);
    }
}