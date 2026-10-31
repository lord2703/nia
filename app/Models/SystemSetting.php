<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    protected $table = 'system_settings';
    public $timestamps = false;
    // Only these columns can be filled from create()/update(); anything else is refused.
    protected $fillable = ['setting_key', 'setting_value', 'description'];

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