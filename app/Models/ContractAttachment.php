<?php

namespace Modules\Contract\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ContractAttachment extends Model
{
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->table = config('contract.tables.contract_attachments', 'contract_attachments');
    }

    protected $fillable = [
        'contract_id', 'name', 'path', 'mime_type', 'size',
        'uploader_type', 'uploader_id',
    ];

    protected $casts = [
        'contract_id' => 'integer',
        'size' => 'integer',
        'uploader_id' => 'integer',
    ];

    /**
     * 所属合同
     */
    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class, 'contract_id');
    }

    /**
     * 上传人（多态）
     */
    public function uploader(): MorphTo
    {
        return $this->morphTo('uploader');
    }

    /**
     * 获取文件大小（格式化）
     */
    public function getFormattedSizeAttribute(): string
    {
        $bytes = $this->size;
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        return round($bytes, 2) . ' ' . $units[$i];
    }
}
