<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CollectorArea extends Model
{
    protected $table = 'collector_areas';
    public $timestamps = false;
    // Only these columns can be filled from create()/update(); anything else is refused.
    protected $fillable = ['collector_id', 'area_code', 'assigned_at'];
}