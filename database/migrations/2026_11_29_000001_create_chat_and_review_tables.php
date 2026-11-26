<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Phase 4 — CHAT-01..03 (chat MySQL + polling, keputusan owner 2026-11-27) dan REV-01/02 (ulasan). Aditif.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            // 'support:{user}' | 'order:joki:{id}' | 'order:akun:{id}' — satu percakapan per konteks
            $table->string('key', 100)->unique();
            $table->enum('type', ['support', 'order']);
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete(); // customer pemilik
            $table->nullableMorphs('subject'); // JokiOrder | Transaction (null untuk support)
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body')->nullable();
            $table->string('attachment_path')->nullable(); // disk local (privat)
            $table->timestamps();
            $table->index(['conversation_id', 'id']);
        });

        Schema::create('conversation_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('last_read_message_id')->default(0);
            $table->timestamps();
            $table->unique(['conversation_id', 'user_id']);
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->morphs('reviewable'); // JokiOrder | Transaction
            $table->unique(['reviewable_type', 'reviewable_id']); // satu ulasan per pesanan
            // Agregat: joki per layanan, akun per game
            $table->foreignId('list_joki_id')->nullable()->constrained('list_jokis')->nullOnDelete();
            $table->foreignId('game_id')->nullable()->constrained('kategori_game')->nullOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->enum('status', ['published', 'hidden'])->default('published');
            $table->text('moderation_reason')->nullable();
            $table->foreignId('moderated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('moderated_at')->nullable();
            $table->text('reply')->nullable();
            $table->foreignId('replied_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('replied_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'list_joki_id']);
            $table->index(['status', 'game_id']);
        });
    }

    public function down(): void
    {
        if (DB::table('chat_messages')->exists() || DB::table('reviews')->exists()) {
            throw new RuntimeException('Chat/ulasan sudah berisi data; rollback dibatalkan. Backup & tangani manual.');
        }

        Schema::dropIfExists('reviews');
        Schema::dropIfExists('conversation_reads');
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('conversations');
    }
};
