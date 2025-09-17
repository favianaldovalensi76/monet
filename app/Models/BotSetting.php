<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BotSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
        'description',
        'is_active'
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get a setting value by key
     */
    public static function getValue($key, $default = null)
    {
        $setting = self::where('key', $key)->where('is_active', true)->first();
        return $setting ? $setting->value : $default;
    }

    /**
     * Set a setting value
     */
    public static function setValue($key, $value, $description = null)
    {
        return self::updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'description' => $description,
                'is_active' => true
            ]
        );
    }

    // Helper methods to get specific settings
    public static function getBotToken()
    {
        $setting = self::where('key', 'telegram_bot_token')->where('is_active', true)->first();
        return $setting ? $setting->value : null;
    }

    public static function getDefaultChatId()
    {
        $setting = self::where('key', 'default_chat_id')->where('is_active', true)->first();
        return $setting ? $setting->value : null;
    }

    public static function getSendTime()
    {
        $setting = self::where('key', 'send_time')->where('is_active', true)->first();
        return $setting ? $setting->value : '08:00:00';
    }

    public static function getTimezone()
    {
        $setting = self::where('key', 'timezone')->where('is_active', true)->first();
        return $setting ? $setting->value : 'Asia/Jakarta';
    }

    public static function isAutoSendEnabled()
    {
        $setting = self::where('key', 'auto_send_reports')->where('is_active', true)->first();
        return $setting ? (bool) $setting->value : true;
    }

    public static function setBotToken($token)
    {
        return self::updateOrCreate(
            ['key' => 'telegram_bot_token'],
            ['value' => $token, 'description' => 'Token bot Telegram', 'is_active' => true]
        );
    }

    public static function setDefaultChatId($chatId)
    {
        return self::updateOrCreate(
            ['key' => 'default_chat_id'],
            ['value' => $chatId, 'description' => 'Chat ID default untuk laporan', 'is_active' => true]
        );
    }

    /**
     * Get Telegram Bot Token
     */
    public static function getTelegramBotToken()
    {
        $token = self::getValue('telegram_bot_token');
        
        // Jika tidak ada di database, ambil dari .env sebagai fallback
        if (!$token) {
            $token = env('TELEGRAM_BOT_TOKEN');
        }
        
        // Bersihkan token dari karakter yang tidak diinginkan
        return $token ? trim($token) : null;
    }

    /**
     * Get all bot settings as key-value pairs
     */
    public static function getAllSettings()
    {
        return self::where('is_active', true)->pluck('value', 'key')->toArray();
    }
}
