<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IrrigationArea extends Model
{
    protected $table = 'irrigation_areas';
    public $timestamps = false;
    // Only these columns can be filled from create()/update(); anything else is refused.
    protected $fillable = ['area_code', 'area_name', 'location', 'status'];
}