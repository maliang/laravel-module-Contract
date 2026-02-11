# Contract 模块 - AI Agent 工作指南

## 模块定位

| 属性 | 值 |
|------|-----|
| 类型 | business |
| 优先级 | 0 |
| 依赖 | CRM, Member |

## 目录导航

```
Contract/
├── app/
│   ├── Http/Controllers/Admin/
│   │   ├── ContractController.php  ← 合同管理
│   │   └── PaymentController.php   ← 回款管理
│   ├── Models/
│   │   ├── Contract.php            ← 合同模型
│   │   ├── ContractItem.php        ← 合同明细模型
│   │   ├── ContractPayment.php     ← 回款记录模型
│   │   └── ContractAttachment.php  ← 合同附件模型
│   └── Services/
│       └── ContractService.php     ← 合同业务服务
├── config/config.php                ← 模型配置、业务配置
├── database/migrations/             ← 数据表定义
└── routes/api.php                   ← API 路由
```

## 修改指南

### 修改合同管理功能
→ `app/Http/Controllers/Admin/ContractController.php`

### 修改回款管理功能
→ `app/Http/Controllers/Admin/PaymentController.php`

### 修改合同状态配置
→ `config/config.php` 的 `statuses` 配置

### 修改合同类型配置
→ `config/config.php` 的 `types` 配置

### 修改外部模型依赖
→ `config/config.php` 的 `models` 配置

## 数据表

| 表名 | 说明 |
|------|------|
| contracts | 合同主表 |
| contract_items | 合同明细表 |
| contract_payments | 回款记录表 |
| contract_attachments | 合同附件表 |

## API 路由

```
GET|POST        /api/admin/contract/contracts
GET|PUT|DELETE  /api/admin/contract/contracts/{id}
GET|POST        /api/admin/contract/payments
GET|PUT|DELETE  /api/admin/contract/payments/{id}
```

## 与其他模块的关系

```
CRM (Customer) ──┐
                 ├──→ Contract
Member ─────────┘
                      ↓ 可集成
                 Workflow (合同审批)
                 Finance (合同收款)
```

## 开发规范

1. **Controller**：使用 Lartrix Schema 的 `CrudPage` + `OptForm` 构建 UI
2. **Service**：合同业务逻辑集中在 `ContractService`
3. **配置**：状态、类型等业务配置在 `config/config.php`
4. **表名**：使用 `contract_` 前缀（主表除外）

## 注意事项

- 合同状态流转需要权限控制
- 回款金额不能超过合同金额
- 合同编号需要唯一，建议使用 Service 生成
- 可集成 Workflow 模块实现合同审批流程
