<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Salesman extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'salesmen';

    protected $guarded = [];

    protected $casts = [
        'salary_amount' => 'decimal:2',
        'kharcha_pani_amount' => 'decimal:2',
        'opening_balance' => 'decimal:2',
        'joining_date' => 'date',
    ];

    public function ledgers()
    {
        return $this->hasMany(SalesmanLedger::class, 'salesman_id');
    }

    /**
     * Net current balance: positive = Payable to Salesman (Dena Hai),
     * negative = Advance taken by Salesman (Lena Hai).
     */
    public function getCurrentBalanceAttribute(): float
    {
        $totals = $this->ledgers()
            ->selectRaw('COALESCE(SUM(credit), 0) as total_credit, COALESCE(SUM(debit), 0) as total_debit')
            ->first();

        return (float) (($totals->total_credit ?? 0) - ($totals->total_debit ?? 0));
    }

    /**
     * Total Advance given minus any advance returns.
     */
    public function getTotalAdvanceAttribute(): float
    {
        $adv = (float) $this->ledgers()->where('transaction_type', 'advance')->sum('debit');
        $ret = (float) $this->ledgers()->where('transaction_type', 'advance_return')->sum('credit');

        return max(0, $adv - $ret);
    }

    public function getSalaryTypeLabelAttribute(): string
    {
        return match ($this->salary_type) {
            'daily' => 'Daily',
            'weekly' => 'Weekly',
            'monthly' => 'Monthly',
            default => ucfirst((string) $this->salary_type),
        };
    }
}
