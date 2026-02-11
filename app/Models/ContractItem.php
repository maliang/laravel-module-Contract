<?php

namespace Modules\Contract\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContractItem extends Model
{
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->table = config('contract.tables.contract_items', 'contract_items');
    }

    protected $fillable = [
        'contract_id', 'name', 'spec', 'unit',
        'quantity', 'unit_price', 'amount',
        'tax_rate', 'tax_amount', 'remark', 'sort',
    ];

    protected $casts = [
        'contract_id' => 'integer',
        'quantity' => 'decimal:4',
        'unit_price' => 'decimal:2',
        'amount' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'sort' => 'integer',
    ];

    /**
     * 所属合同
     */
    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class, 'contract_id');
    }

    /**
     * 计算金额
     */
    public function calculateAmount(): void
    {
        $this->amount = $this->quantity * $this->unit_price;
        $this->tax_amount = $this->amount * ($this->tax_rate / 100);
    }

    /**
     * 保存前自动计算金额
     */
    protected static function booted(): void
    {
        static::saving(function (ContractItem $item) {
            $item->calculateAmount();
        });
    }
}
