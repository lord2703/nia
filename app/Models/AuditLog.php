<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $table = 'audit_logs';
    public $timestamps = false;
    protected $guarded = [];

    const CREATED_AT = 'created_at';

    public function performedBy()
    {
        return $this->belongsTo(AdminUser::class, 'performed_by');
    }
}