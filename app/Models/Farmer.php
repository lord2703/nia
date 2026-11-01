<?php
namespace App\Models;

use App\Helpers\FarmerHelper;
use Illuminate\Database\Eloquent\Model;

class Farmer extends Model
{
    protected $table = 'farmers';
    protected $primaryKey = 'farmer_id';
    public $incrementing = false;
    protected $keyType = 'string';
    // Only these columns can be filled from create()/update(); anything else is refused.
    protected $fillable = [
        ...FarmerHelper::PROFILE_FIELDS,
        'farmer_id', 'status', 'membership_status', 'total_paid', 'privacy_consent_at',
    ];

    protected $casts = [
        'land_parcels'     => 'array',
        'sahi_aktwal'      => 'boolean',
        'sahi_ginasuhulan' => 'boolean',
    ];

    public function contributions()
    {
        return $this->hasMany(Contribution::class, 'farmer_id', 'farmer_id');
    }
}