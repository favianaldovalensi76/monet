<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TelegramGroup extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'chat_id',
        'description',
        'is_default',
        'is_active'
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'is_active' => 'boolean',
    ];

    /**
     * Get the default telegram group
     */
    public static function getDefault()
    {
        return self::where('is_default', true)->where('is_active', true)->first();
    }

    /**
     * Get all active telegram groups
     */
    public static function getActive()
    {
        return self::where('is_active', true)->get();
    }

    /**
     * Get chat ID for a specific group or default
     */
    public static function getChatId($groupName = null)
    {
        if ($groupName) {
            $group = self::where('name', $groupName)->where('is_active', true)->first();
            return $group ? $group->chat_id : null;
        }

        // Return default group chat ID
        $defaultGroup = self::getDefault();
        return $defaultGroup ? $defaultGroup->chat_id : null;
    }

    /**
     * Set a group as default (and unset others)
     */
    public function setAsDefault()
    {
        // Unset all other defaults
        self::where('is_default', true)->update(['is_default' => false]);
        
        // Set this as default
        $this->update(['is_default' => true]);
        
        return $this;
    }
}
