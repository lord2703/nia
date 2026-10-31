<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CroppingSeason extends Model
{
    protected $table = 'cropping_seasons';
    public $timestamps = false;
    // Only these columns can be filled from create()/update(); anything else is refused.
    protected $fillable = ['season_name', 'start_date', 'end_date', 'is_active'];
}