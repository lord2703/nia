<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Contribution extends Model
{
    protected $table = 'contributions';
    // Only these columns can be filled from create()/update(); anything else is refused.
    protected $fillable = [
        'receipt_no', 'invoice_no', 'farmer_id', 'contribution_date', 'amount', 'status', 'payment_method',
        'cropping_season', 'remarks', 'recorded_by', 'updated_by', 'void_reason', 'voided_by', 'voided_at',
    ];

    const VOIDED = 'Voided';

    // Totals and counts leave voided receipts out; lists still show them, marked "Voided".
    public function scopeNotVoided($query)
    {
        return $query->where('status', '!=', self::VOIDED);
    }

    // The farmer's total_paid is lowered by ContributionObserver when a Paid receipt becomes Voided.
    public function void(string $reason, ?int $by): void
    {
        $this->update([
            'status'      => self::VOIDED,
            'void_reason' => $reason,
            'voided_by'   => $by,
            'voided_at'   => now(),
            'updated_by'  => $by,
        ]);
    }

    public function farmer()
    {
        return $this->belongsTo(Farmer::class, 'farmer_id', 'farmer_id');
    }
}