<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoginLog extends Model
{
    protected $table = 'login_logs';
    public $timestamps = false;
    // Only these columns can be filled from create()/update(); anything else is refused.
    protected $fillable = ['user_id', 'username', 'ip_address', 'user_agent', 'login_status', 'login_time'];

    const CREATED_AT = 'login_time';
} 