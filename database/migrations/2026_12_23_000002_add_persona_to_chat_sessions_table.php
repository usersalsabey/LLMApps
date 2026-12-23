<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel dasar hanya dibuat bila belum ada dari praktikum sebelumnya.
        if (! Schema::hasTable('chat_sessions')) {
            Schema::create('chat_sessions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('title')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('chat_messages')) {
            Schema::create('chat_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('chat_session_id')->constrained()->cascadeOnDelete();
                $table->string('role', 20);
                $table->longText('content');
                $table->timestamps();
            });
        }

        Schema::table('chat_sessions', function (Blueprint $table) {
            $table->foreignId('ai_persona_id')->nullable()->constrained('ai_personas')->nullOnDelete();
            $table->longText('system_prompt')->nullable();
            $table->float('temperature')->nullable();
            $table->float('top_p')->nullable();
            $table->integer('num_ctx')->nullable();
            $table->integer('max_tokens')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('chat_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ai_persona_id');
            $table->dropColumn(['system_prompt', 'temperature', 'top_p', 'num_ctx', 'max_tokens']);
        });
    }
};
