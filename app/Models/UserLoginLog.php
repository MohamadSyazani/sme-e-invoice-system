<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserLoginLog extends Model
{
    use HasFactory;

    protected $table = 'user_login_logs';

    protected $fillable = [
        'user_id',
        'login_at',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'login_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function parseBrowser(?string $userAgent): string
    {
        $ua = (string) $userAgent;

        return match (true) {
            $ua === '' => 'Unknown',
            str_contains($ua, 'Edg') => 'Microsoft Edge',
            str_contains($ua, 'OPR'), str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'Firefox') => 'Firefox',
            str_contains($ua, 'Chrome') => 'Chrome',
            str_contains($ua, 'Safari') => 'Safari',
            default => 'Other',
        };
    }

    public static function parsePlatform(?string $userAgent): string
    {
        $ua = (string) $userAgent;

        return match (true) {
            $ua === '' => 'Unknown',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone'), str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Other',
        };
    }

    protected function browser(): Attribute
    {
        return Attribute::get(fn (): string => self::parseBrowser($this->user_agent));
    }

    protected function platform(): Attribute
    {
        return Attribute::get(fn (): string => self::parsePlatform($this->user_agent));
    }
}
