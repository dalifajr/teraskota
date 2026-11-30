<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteVisit extends Model
{
    protected $fillable = [
        'visitor_token',
        'session_id',
        'user_id',
        'tenant_id',
        'username',
        'user_role',
        'ip_address',
        'country',
        'region',
        'city',
        'location_label',
        'page_path',
        'page_title',
        'full_url',
        'referrer',
        'device_type',
        'browser',
        'user_agent',
        'is_bot',
        'visited_at',
        'last_seen_at',
        'duration_seconds',
    ];

    protected $casts = [
        'is_bot' => 'boolean',
        'visited_at' => 'datetime',
        'last_seen_at' => 'datetime',
        'duration_seconds' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function isOnline(): bool
    {
        $ts = $this->last_seen_at ?? $this->visited_at;
        return $ts !== null && $ts->gte(now()->subMinutes(2));
    }

    public function getFormattedDurationAttribute(): string
    {
        return static::formatDuration((int) $this->duration_seconds);
    }

    public static function formatDuration(int $seconds): string
    {
        $seconds = max(0, $seconds);
        if ($seconds < 60) {
            return "{$seconds} dtk";
        }

        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        if ($hours > 0) {
            return $minutes > 0 ? "{$hours} jam {$minutes} mnt" : "{$hours} jam";
        }

        return $secs > 0 ? "{$minutes} mnt {$secs} dtk" : "{$minutes} mnt";
    }

    /**
     * Generate a per-visit HMAC-SHA256 signature to authorize client duration pings safely.
     */
    public function generatePingToken(): string
    {
        $payload = $this->id . '|' . $this->visitor_token . '|' . ($this->visited_at?->timestamp ?? 0);
        return hash_hmac('sha256', $payload, (string) config('app.key'));
    }

    public function verifyPingToken(?string $token): bool
    {
        if (empty($token)) {
            return false;
        }

        return hash_equals($this->generatePingToken(), $token);
    }
}
