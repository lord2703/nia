<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Notification extends Model
{
    use SoftDeletes;

    protected $table = 'notifications';
    public $timestamps = false;
    // Only these columns can be filled from create()/update(); anything else is refused.
    protected $fillable = ['type', 'title', 'message', 'link', 'for_role', 'for_user_id', 'ref_id', 'is_read', 'created_at'];

    const CREATED_AT = 'created_at';
}
