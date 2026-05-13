<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    protected $table = 'system_settings';
    public $timestamps = false;
    protected $guarded = [];

    public static function get(string $key, $default = null)
    {
        $row = static::where('setting_key', $key)->first();
        return $row ? $row->setting_value : $default;
    }

    public static function set(string $key, $value): void
    {
        static::updateOrCreate(
            ['setting_key' => $key],
            ['setting_value' => $value]
        );
    }
} 