<?php

namespace Modules\Contract\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contract extends Model
{
    use SoftDeletes;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->table = config('contract.tables.contracts', 'contracts');
    }

    protected $fillable = [
        'contract_no', 'title', 'type',
        'customer_id', 'customer_name',
        'party_a', 'party_b',
        'total_amount', 'paid_amount', 'currency',
        'sign_date', 'start_date', 'end_date',
        'payment_method', 'payment_terms',
        'status',
        'signer_type', 'signer_id',
        'owner_type', 'owner_id',
        'content', 'remark',
    ];

    protected $casts = [
        'customer_id' => 'integer',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'sign_date' => 'date',
        'start_date' => 'date',
        'end_date' => 'date',
        'signer_id' => 'integer',
        'owner_id' => 'integer',
    ];

    // 状态常量
    const STATUS_DRAFT = 'draft';
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_ACTIVE = 'active';
    const STATUS_COMPLETED = 'completed';
    const STATUS_TERMINATED = 'terminated';
    const STATUS_EXPIRED = 'expired';

    /**
     * 客户
     */
    public function customer(): BelongsTo
    {
        $customerModel = config('contract.models.customer');
        return $this->belongsTo($customerModel, 'customer_id');
    }

    /**
     * 签约人（多态）
     */
    public function signer(): MorphTo
    {
        return $this->morphTo('signer');
    }

    /**
     * 负责人（多态）
     */
    public function owner(): MorphTo
    {
        return $this->morphTo('owner');
    }

    /**
     * 合同明细
     */
    public function items(): HasMany
    {
        return $this->hasMany(ContractItem::class, 'contract_id');
    }

    /**
     * 收付款记录
     */
    public function payments(): HasMany
    {
        return $this->hasMany(ContractPayment::class, 'contract_id');
    }

    /**
     * 附件
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(ContractAttachment::class, 'contract_id');
    }

    /**
     * 应收款
     */
    public function receivables(): HasMany
    {
        return $this->payments()->where('type', 'receivable');
    }

    /**
     * 应付款
     */
    public function payables(): HasMany
    {
        return $this->payments()->where('type', 'payable');
    }

    /**
     * 生成合同编号
     */
    public static function generateContractNo(string $prefix = 'HT'): string
    {
        $date = date('Ymd');
        $lastContract = static::where('contract_no', 'like', "{$prefix}{$date}%")
            ->orderBy('contract_no', 'desc')
            ->first();

        if ($lastContract) {
            $lastNo = intval(substr($lastContract->contract_no, -4));
            $newNo = str_pad($lastNo + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $newNo = '0001';
        }

        return "{$prefix}{$date}{$newNo}";
    }

    /**
     * 计算未付金额
     */
    public function getUnpaidAmountAttribute(): float
    {
        return $this->total_amount - $this->paid_amount;
    }

    /**
     * 是否已过期
     */
    public function getIsExpiredAttribute(): bool
    {
        return $this->end_date && $this->end_date->isPast();
    }

    /**
     * 按状态筛选
     */
    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * 执行中的合同
     */
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * 即将到期的合同
     */
    public function scopeExpiringSoon($query, int $days = 30)
    {
        return $query->where('status', self::STATUS_ACTIVE)
            ->whereNotNull('end_date')
            ->whereBetween('end_date', [now(), now()->addDays($days)]);
    }
}
