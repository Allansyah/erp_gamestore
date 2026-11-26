<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Phase 3 / JOK-01..05: order joki terpisah dari katalog list_jokis (snapshot layanan & harga).
// Status pembayaran (payment_status) terpisah dari status pengerjaan (status).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('joki_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique(); // juga external_id invoice Xendit (prefix JOKI-)
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('list_joki_id')->constrained('list_jokis')->restrictOnDelete();
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->json('service_snapshot');
            $table->string('game_user_id', 100); // ID/username game — TANPA password/OTP
            $table->text('notes')->nullable();

            $table->unsignedBigInteger('amount');
            $table->string('currency', 3)->default('IDR');
            $table->enum('payment_status', ['pending', 'paid', 'expired', 'cancelled', 'refund_pending', 'refunded'])->default('pending');
            $table->string('xendit_invoice_id')->nullable()->unique();
            $table->text('payment_link')->nullable();
            $table->string('payment_method')->nullable();
            $table->unsignedBigInteger('paid_amount')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expired_at')->nullable();
            $table->json('payment_details')->nullable();

            $table->enum('status', [
                'waiting_payment', 'queued', 'assigned', 'in_progress',
                'awaiting_confirmation', 'completed', 'disputed', 'cancelled',
            ])->default('waiting_payment');
            $table->timestamp('awaiting_confirmation_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->text('dispute_reason')->nullable();

            $table->unsignedBigInteger('refund_amount')->nullable();
            $table->string('refund_reference')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->foreignId('refunded_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['status', 'assigned_user_id']);
            $table->index(['payment_status', 'expired_at']);
        });

        // Timeline / audit: setiap perubahan status, penugasan, progres dan bukti
        Schema::create('joki_order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('joki_order_id')->constrained('joki_orders')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // null = sistem
            $table->string('type', 30); // payment, assign, status, progress, refund
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable();
            $table->text('note')->nullable();
            $table->string('attachment_path')->nullable(); // disk 'local' (private)
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        // Jangan menghapus data order/keuangan secara diam-diam
        if (Schema::hasTable('joki_orders') && DB::table('joki_orders')->exists()) {
            throw new RuntimeException('joki_orders berisi data; rollback dibatalkan. Backup & hapus manual bila memang disengaja.');
        }

        Schema::dropIfExists('joki_order_events');
        Schema::dropIfExists('joki_orders');
    }
};
