<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $table = 'audit_logs';
    public $timestamps = false;
    // Only these columns can be filled from create()/update(); anything else is refused.
    protected $fillable = ['action', 'module', 'description', 'performed_by', 'ip_address', 'created_at'];

    const CREATED_AT = 'created_at';

    public function performedBy()
    {
        return $this->belongsTo(AdminUser::class, 'performed_by');
    }
}