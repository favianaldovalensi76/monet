<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TelegramUser extends Model
{
    use HasFactory;

    protected $fillable = [
        'username',
        'display_name', 
        'full_name',
        'is_active',
        'description',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Scope untuk hanya mengambil username yang aktif
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Accessor untuk menambahkan @ di depan username
     */
    public function getFormattedUsernameAttribute()
    {
        return '@' . $this->username;
    }

    /**
     * Mutator untuk memastikan username tidak memiliki @ di depan saat disimpan
     */
    public function setUsernameAttribute($value)
    {
        $this->attributes['username'] = ltrim($value, '@');
    }

    /**
     * Relasi dengan AreaTelegramMapping
     */
    public function areaMappings()
    {
        return $this->belongsToMany(AreaTelegramMapping::class, 'area_telegram_mapping_users', 'telegram_user_id', 'area_mapping_id');
    }
}
