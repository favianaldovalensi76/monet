<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AreaTelegramMapping extends Model
{
    use HasFactory;

    protected $table = 'area_telegram_mapping';

    protected $fillable = [
        'wilayah',
        'kecamatan',
        'telegram_usernames',
        'is_active',
        'description',
    ];

    protected $casts = [
        'telegram_usernames' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Scope untuk hanya mengambil mapping yang aktif
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Accessor untuk mendapatkan formatted telegram usernames dengan @
     */
    public function getFormattedTelegramUsernamesAttribute()
    {
        if (!$this->telegram_usernames) {
            return [];
        }
        
        return array_map(function ($username) {
            return '@' . ltrim($username, '@');
        }, $this->telegram_usernames);
    }

    /**
     * Mutator untuk memastikan telegram usernames tidak memiliki @ di depan saat disimpan
     */
    public function setTelegramUsernamesAttribute($value)
    {
        if (is_array($value)) {
            $cleanUsernames = array_map(function ($username) {
                return ltrim($username, '@');
            }, $value);
            $this->attributes['telegram_usernames'] = json_encode($cleanUsernames);
        } else {
            $this->attributes['telegram_usernames'] = $value;
        }
    }

    /**
     * Helper method untuk mendapatkan string telegram usernames
     */
    public function getTelegramUsernamesStringAttribute()
    {
        return implode(' ', $this->formatted_telegram_usernames);
    }
}
