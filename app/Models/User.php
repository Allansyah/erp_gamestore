<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

// AUTH-03: akun lokal wajib verifikasi email (signed link)
class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable, HasRoles, LogsActivity;

    protected $attributes = ['is_active' => true, 'status' => 'active', 'staff_session_version' => 0];

    public const INACTIVE_MESSAGE = 'Akun Anda tidak aktif. Hubungi Owner untuk mengaktifkannya kembali.';

    public const BUILT_IN_ROLES = ['Superuser', 'Administrator', 'Joki', 'Customer'];

    public const STAFF_INVITE_ROLES = ['Administrator', 'Joki'];

    public static function roleLabel(string $role): string
    {
        return match ($role) {
            'Superuser' => 'Owner',
            'Administrator' => 'Admin',
            default => $role,
        };
    }

    public function isActive(): bool
    {
        return $this->is_active && $this->status === 'active';
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('status', 'active');
    }

    public function requiresTwoFactor(): bool
    {
        return config('store.staff_2fa_required') && $this->hasAnyRole(\App\Support\PasswordRules::ADMIN_ROLES);
    }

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
        'two_factor_secret',
        'two_factor_recovery_codes',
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

    public function activeJokiOrders(): HasMany
    {
        return $this->hasMany(JokiOrder::class, 'assigned_user_id')
            ->where('payment_status', '!=', 'pending')->whereIn('status', JokiOrder::ACTIVE_ASSIGNMENT_STATUSES);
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
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'staff_session_version' => 'integer',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
