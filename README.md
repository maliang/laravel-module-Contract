# Contract 模块

合同管理模块，支持合同全生命周期管理，包括合同创建、审批、执行、回款跟踪。

## 功能特性

- **合同管理**：合同信息、条款、附件管理
- **合同明细**：合同产品/服务明细
- **回款管理**：合同回款计划和实际回款记录
- **状态流转**：草稿 → 待审批 → 已审批 → 执行中 → 已完成

## 安装

```bash
php artisan contract:install
```

## 卸载

```bash
php artisan contract:uninstall
```

## 目录结构

```
Contract/
├── app/
│   ├── Console/Commands/      # 安装/卸载命令
│   ├── Http/Controllers/
│   │   └── Admin/             # 后台管理控制器
│   │       ├── ContractController.php  # 合同管理
│   │       └── PaymentController.php   # 回款管理
│   ├── Models/
│   │   ├── Contract.php           # 合同模型
│   │   ├── ContractItem.php       # 合同明细模型
│   │   ├── ContractPayment.php    # 回款记录模型
│   │   └── ContractAttachment.php # 合同附件模型
│   ├── Services/
│   │   └── ContractService.php    # 合同服务
│   └── Providers/
├── config/
│   └── config.php             # 模块配置
├── database/
│   └── migrations/            # 数据库迁移
└── routes/
    └── api.php                # API 路由
```

## 配置说明

```php
// config/contract.php
return [
    'models' => [
        // 客户模型（来自 CRM 模块）
        'customer' => \Modules\CRM\Models\Customer::class,
        // 员工模型（签约人、负责人）
        'employee' => \Modules\Member\Models\Member::class,
    ],
    
    'tables' => [
        'contracts' => 'contracts',
        'contract_items' => 'contract_items',
        'contract_payments' => 'contract_payments',
        'contract_attachments' => 'contract_attachments',
    ],
    
    // 合同状态
    'statuses' => [
        'draft' => '草稿',
        'pending' => '待审批',
        'approved' => '已审批',
        'active' => '执行中',
        'completed' => '已完成',
        'terminated' => '已终止',
        'expired' => '已过期',
    ],
    
    // 合同类型
    'types' => [
        'sales' => '销售合同',
        'purchase' => '采购合同',
        'service' => '服务合同',
        'lease' => '租赁合同',
        'cooperation' => '合作协议',
        'other' => '其他',
    ],
    
    // 付款方式
    'payment_methods' => [
        'one_time' => '一次性付款',
        'installment' => '分期付款',
        'milestone' => '里程碑付款',
        'periodic' => '周期性付款',
    ],
];
```

## API 接口

| 方法 | 路径 | 说明 |
|------|------|------|
| GET | `/api/admin/contract/contracts` | 合同列表 |
| POST | `/api/admin/contract/contracts` | 创建合同 |
| PUT | `/api/admin/contract/contracts/{id}` | 更新合同 |
| DELETE | `/api/admin/contract/contracts/{id}` | 删除合同 |
| GET | `/api/admin/contract/payments` | 回款记录列表 |
| POST | `/api/admin/contract/payments` | 添加回款记录 |

## 数据模型

### Contract（合同）

| 字段 | 类型 | 说明 |
|------|------|------|
| id | bigint | 主键 |
| contract_no | string | 合同编号 |
| title | string | 合同标题 |
| customer_id | bigint | 客户ID |
| type | string | 合同类型 |
| amount | decimal | 合同金额 |
| status | string | 合同状态 |
| sign_date | date | 签约日期 |
| start_date | date | 开始日期 |
| end_date | date | 结束日期 |
| owner_id | bigint | 负责人ID |

### ContractPayment（回款记录）

| 字段 | 类型 | 说明 |
|------|------|------|
| id | bigint | 主键 |
| contract_id | bigint | 合同ID |
| amount | decimal | 回款金额 |
| payment_date | date | 回款日期 |
| payment_method | string | 付款方式 |
| remark | text | 备注 |

## 依赖模块

- **CRM**：提供客户模型
- **Member**：提供员工模型（签约人、负责人）

## 许可证

MIT
