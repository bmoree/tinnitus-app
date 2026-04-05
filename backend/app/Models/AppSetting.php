<?php

namespace App\Models;

use Database\Factories\AppSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    /** @use HasFactory<AppSettingFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'paid_mode',
        'support_email',
        'tos_url',
        'privacy_url',
        'tos_version',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'paid_mode' => 'boolean',
        ];
    }

    /**
     * Get the current app settings (single-row pattern).
     */
    public static function current(): ?self
    {
        return static::first();
    }
}
