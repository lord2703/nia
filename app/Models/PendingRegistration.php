<?php
namespace App\Models;

use App\Helpers\FarmerHelper;
use Illuminate\Database\Eloquent\Model;

class PendingRegistration extends Model
{
    protected $table = 'pending_registrations';
    public $timestamps = false;
    // Only these columns can be filled from create()/update(); anything else is refused.
    protected $fillable = [
        ...FarmerHelper::PROFILE_FIELDS,
        'farmer_id', 'status', 'privacy_consent_at', 'submitted_by', 'submitted_at',
        'reviewed_by', 'reviewed_at', 'review_status', 'review_note',
    ];

    protected $casts = [
        'land_parcels'     => 'array',
        'sahi_aktwal'      => 'boolean',
        'sahi_ginasuhulan' => 'boolean',
    ];

    public function submittedBy()
    {
        return $this->belongsTo(AdminUser::class, 'submitted_by');
    }

    public function reviewedBy()
    {
        return $this->belongsTo(AdminUser::class, 'reviewed_by');
    }
}