<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    protected $fillable = ['conversation_id', 'user_id', 'body', 'attachment_path'];

    // CHAT-03: tolak pesan yang tampak berisi password/OTP/kode verifikasi (mis. "password: abc123", "OTP 123456")
    public const SENSITIVE_PATTERNS = [
        '/\b(password|passwd|pass|kata\s*sandi|sandi|pin)\b\s*(akun\s*)?[:=]\s*\S{3,}/iu',
        '/\b(otp|pin|kode\s*(otp|verifikasi|login|masuk))\b\D{0,12}\d{4,8}\b/iu',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function looksSensitive(?string $body): bool
    {
        foreach (self::SENSITIVE_PATTERNS as $pattern) {
            if ($body !== null && preg_match($pattern, $body) === 1) {
                return true;
            }
        }

        return false;
    }
}
