<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\OllamaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class Asn5Test extends TestCase
{
    use RefreshDatabase;

    public function test_persona_menolak_parameter_di_luar_rentang(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/asn5/personas', [
                'name' => 'Asisten Payroll', 'system_prompt' => 'Uji',
                'temperature' => 2.5, 'top_p' => 1.2, 'num_ctx' => 4096,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['temperature', 'top_p']);
    }

    public function test_opsi_null_disaring(): void
    {
        Http::fake(['*' => Http::response(['message' => ['content' => 'ok']])]);

        app(OllamaService::class)->chat('model-uji', [], ['temperature' => 0.0, 'max_tokens' => null]);

        Http::assertSent(fn ($r) => $r['options'] === ['temperature' => 0]
            || $r['options'] === ['temperature' => 0.0]);
    }

    public function test_opsi_kosong_tidak_dikirim(): void
    {
        Http::fake(['*' => Http::response(['message' => ['content' => 'ok']])]);

        app(OllamaService::class)->chat('model-uji', []);

        Http::assertSent(fn ($r) => ! isset($r['options']));
    }

    public function test_sesi_chat_tersimpan(): void
    {
        $json = '{"jawaban":"Rp50.000.000","sumber_ditemukan":true,"tingkat_keyakinan":"tinggi"}';
        Http::fake(['*' => Http::response(['message' => ['content' => $json]])]);

        $this->actingAs(User::factory()->create())
            ->postJson('/asn5/chat', ['message' => 'Berapa limit transfer harian nasabah?'])
            ->assertCreated()
            ->assertJsonPath('data.sumber_ditemukan', true);

        $this->assertDatabaseCount('chat_sessions', 1);
        $this->assertDatabaseCount('chat_messages', 2);
    }
}
