<?php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class AdminUser extends Authenticatable
{
    protected $table      = 'admin_users';
    protected $guarded    = [];
    protected $hidden     = ['password'];

    const UPDATED_AT = null;

    public function collectorAreas()
    {
        return $this->hasMany(CollectorArea::class, 'collector_id');
    }

    public function farmer()
    {
        return $this->belongsTo(Farmer::class, 'farmer_id', 'farmer_id');
    }
}