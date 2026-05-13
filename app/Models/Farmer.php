<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Farmer extends Model
{
    protected $table = 'farmers';
    protected $primaryKey = 'farmer_id';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];

    public function contributions()
    {
        return $this->hasMany(Contribution::class, 'farmer_id', 'farmer_id');
    }

    public function portalUser()
    {
        return $this->hasOne(AdminUser::class, 'farmer_id', 'farmer_id');
    }
}