<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Phase 3 lanjutan (keputusan owner 2026-11-27):
// - indikator pelanggaran penjoki yang bisa diatur + ban manual oleh Superuser/Administrator
// - pengajuan refund (joki & pembelian akun) dengan data rekening, persetujuan dan bukti transfer
// - notifikasi database (Laravel Notifications)
// Aditif: hanya menambah tabel/kolom baru.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('joki_banned_at')->nullable()->after('status');
            $table->string('joki_banned_reason', 1000)->nullable()->after('joki_banned_at');
            $table->foreignId('joki_banned_by')->nullable()->after('joki_banned_reason')->constrained('users')->nullOnDelete();
        });

        // Penjoki yang memegang order saat event terjadi (untuk menghitung pelepasan/komplain/kerjakan ulang per penjoki)
        Schema::table('joki_order_events', function (Blueprint $table) {
            $table->foreignId('worker_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            $table->index(['worker_id', 'type', 'created_at']);
        });
        // Data lama: pelepasan selalu dilakukan penjoki itu sendiri
        DB::table('joki_order_events')->where('type', 'release')->whereNull('worker_id')->update(['worker_id' => DB::raw('user_id')]);

        Schema::create('joki_violation_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('event_type', 30); // release | dispute | rework
            $table->unsignedSmallInteger('threshold');
            $table->unsignedSmallInteger('window_days');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        DB::table('joki_violation_rules')->insert([
            ['name' => 'Sering melepas order', 'event_type' => 'release', 'threshold' => 3, 'window_days' => 30, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Sering dikomplain pembeli', 'event_type' => 'dispute', 'threshold' => 3, 'window_days' => 30, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        Schema::create('joki_violations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('rule_id')->nullable()->constrained('joki_violation_rules')->nullOnDelete();
            $table->foreignId('joki_order_id')->nullable()->constrained('joki_orders')->nullOnDelete();
            $table->enum('source', ['auto', 'manual']);
            $table->text('note');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['user_id', 'rule_id', 'created_at']);
        });

        Schema::create('refund_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->morphs('refundable'); // App\Models\JokiOrder | App\Models\Transaction
            $table->unsignedBigInteger('amount');
            $table->enum('initiated_by', ['customer', 'admin']);
            $table->enum('status', ['requested', 'approved', 'rejected', 'completed']);
            $table->text('reason')->nullable();
            $table->string('bank_name', 100)->nullable();
            $table->text('account_number')->nullable(); // terenkripsi (cast encrypted)
            $table->string('account_holder', 150)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('admin_note')->nullable();
            $table->string('transfer_reference', 255)->nullable();
            $table->string('transfer_proof_path')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        // Jangan menghapus catatan audit/keuangan yang sudah terisi
        if (DB::table('refund_requests')->exists() || DB::table('joki_violations')->exists()) {
            throw new RuntimeException('refund_requests/joki_violations sudah berisi data; rollback dibatalkan. Backup & tangani manual.');
        }

        Schema::dropIfExists('notifications');
        Schema::dropIfExists('refund_requests');
        Schema::dropIfExists('joki_violations');
        Schema::dropIfExists('joki_violation_rules');
        Schema::table('joki_order_events', function (Blueprint $table) {
            $table->dropIndex(['worker_id', 'type', 'created_at']);
            $table->dropConstrainedForeignId('worker_id');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('joki_banned_by');
            $table->dropColumn(['joki_banned_at', 'joki_banned_reason']);
        });
    }
};
