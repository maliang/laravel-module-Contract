# Contract 模块 - Claude 开发指南

## 模块概述

合同管理模块，管理合同全生命周期，与 CRM 模块紧密集成。

## 核心概念

### 合同 (Contract)
- 合同主体信息，关联客户和负责人
- 状态流转：draft → pending → approved → active → completed
- 支持多种类型：销售、采购、服务、租赁等

### 合同明细 (ContractItem)
- 合同包含的产品/服务明细
- 记录名称、数量、单价、金额

### 回款记录 (ContractPayment)
- 合同的回款/付款记录
- 支持多种付款方式

### 合同附件 (ContractAttachment)
- 合同相关文件附件
- 支持多文件上传

## 关键文件

| 文件 | 职责 |
|------|------|
| `Services/ContractService.php` | 合同业务逻辑 |
| `Models/Contract.php` | 合同模型，含状态流转 |
| `Models/ContractPayment.php` | 回款记录模型 |
| `config/config.php` | 状态、类型等业务配置 |

## 外部依赖

```php
// config/config.php
'models' => [
    'customer' => \Modules\CRM\Models\Customer::class,   // 客户模型
    'employee' => \Modules\Member\Models\Member::class,  // 员工模型
]
```

**修改依赖**：
- 环境变量：`CONTRACT_CUSTOMER_MODEL`、`CONTRACT_EMPLOYEE_MODEL`
- 或直接修改配置文件

## 开发注意事项

1. **状态流转**：合同状态变更需要记录日志，可集成 Workflow 模块
2. **回款统计**：合同的已回款金额 = 所有 ContractPayment 的 amount 之和
3. **合同编号**：建议使用 Service 生成唯一编号

## 常见任务

### 创建合同

```php
$contract = Contract::create([
    'contract_no' => $contractService->generateContractNo(),
    'title' => '销售合同',
    'customer_id' => $customerId,
    'type' => 'sales',
    'amount' => 100000,
    'status' => 'draft',
    'owner_id' => $userId,
]);
```

### 添加回款记录

```php
ContractPayment::create([
    'contract_id' => $contractId,
    'amount' => 30000,
    'payment_date' => now(),
    'payment_method' => 'bank_transfer',
]);
```

### 计算回款进度

```php
$contract = Contract::with('payments')->find($id);
$paidAmount = $contract->payments->sum('amount');
$progress = $contract->amount > 0 ? ($paidAmount / $contract->amount) * 100 : 0;
```

### 合同状态流转

```php
// 提交审批
$contract->update(['status' => 'pending']);

// 审批通过
$contract->update(['status' => 'approved']);

// 开始执行
$contract->update(['status' => 'active']);
```

## 测试要点

- 合同 CRUD 及状态流转
- 回款记录的添加和统计
- 合同与客户的关联
- 合同编号的唯一性
