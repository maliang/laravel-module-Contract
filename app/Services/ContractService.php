<?php

namespace Modules\Contract\Services;

use Modules\Contract\Models\Contract;
use Modules\Contract\Models\ContractItem;
use Modules\Contract\Models\ContractPayment;
use Illuminate\Support\Facades\DB;

class ContractService
{
    /**
     * 创建合同（含明细和付款计划）
     */
    public function createContract(array $data, array $items = [], array $payments = []): Contract
    {
        return DB::transaction(function () use ($data, $items, $payments) {
            // 生成合同编号
            if (empty($data['contract_no'])) {
                $data['contract_no'] = Contract::generateContractNo();
            }

            // 创建合同
            $contract = Contract::create($data);

            // 创建明细
            if (!empty($items)) {
                $this->syncItems($contract, $items);
            }

            // 创建付款计划
            if (!empty($payments)) {
                $this->syncPayments($contract, $payments);
            }

            // 重新计算合同金额
            $this->recalculateAmount($contract);

            return $contract->fresh(['items', 'payments']);
        });
    }

    /**
     * 更新合同
     */
    public function updateContract(Contract $contract, array $data, array $items = null, array $payments = null): Contract
    {
        return DB::transaction(function () use ($contract, $data, $items, $payments) {
            $contract->update($data);

            if ($items !== null) {
                $this->syncItems($contract, $items);
            }

            if ($payments !== null) {
                $this->syncPayments($contract, $payments);
            }

            $this->recalculateAmount($contract);

            return $contract->fresh(['items', 'payments']);
        });
    }

    /**
     * 同步合同明细
     */
    public function syncItems(Contract $contract, array $items): void
    {
        // 删除旧明细
        $contract->items()->delete();

        // 创建新明细
        foreach ($items as $index => $item) {
            $item['contract_id'] = $contract->id;
            $item['sort'] = $index;
            ContractItem::create($item);
        }
    }

    /**
     * 同步付款计划
     */
    public function syncPayments(Contract $contract, array $payments): void
    {
        // 删除未付款的计划
        $contract->payments()->where('status', 'pending')->delete();

        // 创建新计划
        foreach ($payments as $index => $payment) {
            $payment['contract_id'] = $contract->id;
            $payment['period'] = $index + 1;
            ContractPayment::create($payment);
        }
    }

    /**
     * 重新计算合同金额
     */
    public function recalculateAmount(Contract $contract): void
    {
        $totalAmount = $contract->items()->sum('amount');
        $paidAmount = $contract->payments()
            ->where('status', 'paid')
            ->sum('actual_amount');

        $contract->update([
            'total_amount' => $totalAmount,
            'paid_amount' => $paidAmount,
        ]);
    }

    /**
     * 变更合同状态
     */
    public function changeStatus(Contract $contract, string $status): Contract
    {
        $allowedTransitions = [
            'draft' => ['pending', 'terminated'],
            'pending' => ['approved', 'draft', 'terminated'],
            'approved' => ['active', 'terminated'],
            'active' => ['completed', 'terminated', 'expired'],
            'completed' => [],
            'terminated' => [],
            'expired' => [],
        ];

        $currentStatus = $contract->status;
        if (!in_array($status, $allowedTransitions[$currentStatus] ?? [])) {
            throw new \InvalidArgumentException("无法从 {$currentStatus} 状态变更为 {$status}");
        }

        $contract->update(['status' => $status]);
        return $contract;
    }

    /**
     * 记录付款
     */
    public function recordPayment(ContractPayment $payment, float $amount, string $date = null): ContractPayment
    {
        $payment->markAsPaid($amount, $date);
        return $payment->fresh();
    }

    /**
     * 获取合同统计
     */
    public function getStatistics(array $filters = []): array
    {
        $query = Contract::query();

        if (!empty($filters['start_date'])) {
            $query->where('created_at', '>=', $filters['start_date']);
        }
        if (!empty($filters['end_date'])) {
            $query->where('created_at', '<=', $filters['end_date']);
        }

        return [
            'total_count' => (clone $query)->count(),
            'total_amount' => (clone $query)->sum('total_amount'),
            'paid_amount' => (clone $query)->sum('paid_amount'),
            'unpaid_amount' => (clone $query)->selectRaw('SUM(total_amount - paid_amount) as unpaid')->value('unpaid') ?? 0,
            'by_status' => (clone $query)->selectRaw('status, COUNT(*) as count, SUM(total_amount) as amount')
                ->groupBy('status')
                ->get()
                ->keyBy('status')
                ->toArray(),
            'by_type' => (clone $query)->selectRaw('type, COUNT(*) as count, SUM(total_amount) as amount')
                ->groupBy('type')
                ->get()
                ->keyBy('type')
                ->toArray(),
        ];
    }

    /**
     * 检查即将到期的合同
     */
    public function getExpiringContracts(int $days = 30): \Illuminate\Database\Eloquent\Collection
    {
        return Contract::expiringSoon($days)->get();
    }

    /**
     * 检查逾期付款
     */
    public function getOverduePayments(): \Illuminate\Database\Eloquent\Collection
    {
        return ContractPayment::overdue()
            ->with('contract')
            ->get();
    }
}
