<?php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class AdminUser extends Authenticatable
{
    protected $table      = 'admin_users';
    // Only these columns can be filled from create()/update(); anything else is refused.
    protected $fillable = ['username', 'password', 'full_name', 'email', 'role', 'farmer_id', 'status', 'last_login'];
    protected $hidden     = ['password'];

    const UPDATED_AT = null;

    // Stored in the session at sign-in (LoginController) and compared on every request
    // (EnforcesSessionTimeout). It changes with the password, so a password change or reset
    // signs out every other session of that account.
    public function sessionHash(): string
    {
        return hash_hmac('sha256', (string) $this->password, (string) config('app.key'));
    }

    public function collectorAreas()
    {
        return $this->hasMany(CollectorArea::class, 'collector_id');
    }
}