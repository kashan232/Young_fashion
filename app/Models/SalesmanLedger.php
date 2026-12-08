<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalesmanLedger extends Model
{
    use HasFactory;

    protected $table = 'salesman_ledgers';

    protected $guarded = [];

    protected $casts = [
        'entry_date' => 'date',
        'credit' => 'decimal:2',
        'debit' => 'decimal:2',
    ];

    public const TYPE_LABELS = [
        'opening' => 'Opening Balance',
        'salary_due' => 'Salary / Allowance Due',
        'salary_paid' => 'Salary Paid',
        'kharcha_pani' => 'Kharcha Pani',
        'advance' => 'Advance (Peshgi)',
        'bonus' => 'Bonus / Commission',
        'deduction' => 'Deduction / Fine',
        'advance_return' => 'Advance Returned',
    ];

    public const CREDIT_TYPES = ['salary_due', 'bonus', 'advance_return'];
    public const DEBIT_TYPES = ['salary_paid', 'kharcha_pani', 'advance', 'deduction'];

    public function salesman()
    {
        return $this->belongsTo(Salesman::class, 'salesman_id');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPE_LABELS[$this->transaction_type] ?? ucfirst(str_replace('_', ' ', (string) $this->transaction_type));
    }

    public static function generateVoucherNo(): string
    {
        $last = self::orderByDesc('id')->first();
        $nextNumber = $last ? ($last->id + 1) : 1;

        return 'SM-' . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
