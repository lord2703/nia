<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PendingRegistration extends Model
{
    protected $table = 'pending_registrations';
    public $timestamps = false;
    protected $guarded = [];

    public function submittedBy()
    {
        return $this->belongsTo(AdminUser::class, 'submitted_by');
    }

    public function reviewedBy()
    {
        return $this->belongsTo(AdminUser::class, 'reviewed_by');
    }
}