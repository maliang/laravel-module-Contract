<?php

namespace Modules\Contract\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContractPayment extends Model
{
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->table = config('contract.tables.contract_payments', 'contract_payments');
    }

    protected $fillable = [
        'contract_id', 'type', 'period',
        'plan_date', 'actual_date',
        'plan_amount', 'actual_amount',
        'status', 'remark',
    ];

    protected $casts = [
        'contract_id' => 'integer',
        'period' => 'integer',
        'plan_date' => 'date',
        'actual_date' => 'date',
        'plan_amount' => 'decimal:2',
        'actual_amount' => 'decimal:2',
    ];

    // 类型
    const TYPE_RECEIVABLE = 'receivable'; // 应收
    const TYPE_PAYABLE = 'payable';       // 应付

    // 状态
    const STATUS_PENDING = 'pending';   // 待付
    const STATUS_PAID = 'paid';         // 已付
    const STATUS_OVERDUE = 'overdue';   // 逾期

    /**
     * 所属合同
     */
    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class, 'contract_id');
    }

    /**
     * 应收款
     */
    public function scopeReceivable($query)
    {
        return $query->where('type', self::TYPE_RECEIVABLE);
    }

    /**
     * 应付款
     */
    public function scopePayable($query)
    {
        return $query->where('type', self::TYPE_PAYABLE);
    }

    /**
     * 待付款
     */
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * 已逾期
     */
    public function scopeOverdue($query)
    {
        return $query->where('status', self::STATUS_PENDING)
            ->whereNotNull('plan_date')
            ->where('plan_date', '<', now());
    }

    /**
     * 标记为已付
     */
    public function markAsPaid(float $amount = null, string $date = null): void
    {
        $this->actual_amount = $amount ?? $this->plan_amount;
        $this->actual_date = $date ?? now();
        $this->status = self::STATUS_PAID;
        $this->save();

        // 更新合同已付金额
        $this->contract->increment('paid_amount', $this->actual_amount);
    }
}
