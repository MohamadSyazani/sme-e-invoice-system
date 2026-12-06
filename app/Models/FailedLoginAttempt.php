<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FailedLoginAttempt extends Model
{
    public const REASON_UNKNOWN_USERNAME = 'UNKNOWN_USERNAME';

    public const REASON_WRONG_PASSWORD = 'WRONG_PASSWORD';

    public const REASON_INACTIVE_ACCOUNT = 'INACTIVE_ACCOUNT';

    public const REASONS = [
        self::REASON_UNKNOWN_USERNAME,
        self::REASON_WRONG_PASSWORD,
        self::REASON_INACTIVE_ACCOUNT,
    ];

    public $timestamps = false;

    protected $table = 'failed_login_attempts';

    protected $fillable = [
        'username',
        'user_id',
        'reason',
        'ip_address',
        'user_agent',
        'attempted_at',
    ];

    protected function casts(): array
    {
        return [
            'attempted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function reasonLabel(): Attribute
    {
        return Attribute::get(fn (): string => match ($this->reason) {
            self::REASON_UNKNOWN_USERNAME => 'Username not registered',
            self::REASON_WRONG_PASSWORD => 'Wrong password',
            self::REASON_INACTIVE_ACCOUNT => 'Inactive account',
            default => (string) $this->reason,
        });
    }

    protected function browser(): Attribute
    {
        return Attribute::get(fn (): string => UserLoginLog::parseBrowser($this->user_agent));
    }

    protected function platform(): Attribute
    {
        return Attribute::get(fn (): string => UserLoginLog::parsePlatform($this->user_agent));
    }
}
