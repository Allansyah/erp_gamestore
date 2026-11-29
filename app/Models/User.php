<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

// AUTH-03: akun lokal wajib verifikasi email (signed link)
class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable, HasRoles, LogsActivity;

    // Audit perubahan data akun (tanpa password/token)
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('user')
            ->logOnly(['name', 'email', 'status'])->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'status',
        'phone',
        'username',
    ];
    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    // Kegagalan SMTP (kuota/konfigurasi) tidak boleh menggagalkan registrasi / reset — cukup dicatat; user bisa kirim ulang
    public function sendEmailVerificationNotification(): void
    {
        try {
            parent::sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Gagal mengirim email verifikasi', ['user_id' => $this->id, 'error' => $e->getMessage()]);
        }
    }

    public function sendPasswordResetNotification($token): void
    {
        try {
            parent::sendPasswordResetNotification($token);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Gagal mengirim email reset password', ['user_id' => $this->id, 'error' => $e->getMessage()]);
        }
    }

    // Staf = punya role selain Customer (area admin)
    public function isStaff(): bool
    {
        return $this->roles()->where('name', '!=', 'Customer')->exists();
    }

    // AUTH-01: tujuan setelah login/verifikasi — staf ke dashboard, customer ke storefront.
    // Penjoki (tanpa akses dashboard) ke antrean order joki (Phase 3).
    public function homeRoute(): string
    {
        if (! $this->isStaff()) {
            return 'beranda';
        }

        return ! $this->can('read dashboard') && $this->can('read joki/orders') ? 'admin.joki-orders.index' : 'dashboard';
    }

    // SEC-06: user dengan riwayat transaksi tidak boleh dihapus (FK restrict)
    public function hasFinancialRecords(): bool
    {
        return Transaction::where('user_id', $this->id)->exists()
            || DitusiTransaction::where('user_id', $this->id)->exists()
            || JokiOrder::where('user_id', $this->id)->exists()
            || RefundRequest::where('user_id', $this->id)->exists();
    }

    // Penjoki yang di-ban Superuser/Administrator tidak bisa ditugaskan maupun mengerjakan order
    public function isJokiBanned(): bool
    {
        return $this->joki_banned_at !== null;
    }

    // Ban hanya untuk akun penjoki murni (bukan pengelola)
    public function isBannableWorker(): bool
    {
        return $this->hasRole('Joki') && ! $this->hasAnyRole(['Superuser', 'Administrator']);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'joki_banned_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }
}
