<?php

namespace Modules\Contract\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Lartrix\Controllers\CrudController;
use Lartrix\Schema\Components\NaiveUI\{Input, Select, Button, Space, Popconfirm, Tag, DatePicker, InputNumber};
use Lartrix\Schema\Components\Business\{CrudPage, OptForm};
use Lartrix\Schema\Actions\{SetAction, CallAction, FetchAction};
use Modules\Contract\Models\ContractPayment;
use Modules\Contract\Models\Contract;

class PaymentController extends CrudController
{
    protected function getModelClass(): string
    {
        return ContractPayment::class;
    }

    protected function getResourceName(): string
    {
        return '收付款';
    }

    protected function getDefaultOrder(): array
    {
        return ['id', 'desc'];
    }

    protected function getListWith(): array
    {
        return ['contract'];
    }

    protected function applySearch(Builder $query, Request $request): void
    {
        if ($request->filled('contract_id')) {
            $query->where('contract_id', $request->input('contract_id'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('date_range')) {
            $range = $request->input('date_range');
            if (is_array($range) && count($range) === 2) {
                $query->whereBetween('plan_date', [$range[0], $range[1]]);
            }
        }
    }

    protected function getStoreRules(): array
    {
        return [
            'contract_id' => 'required|integer|exists:' . config('contract.tables.contracts', 'contracts') . ',id',
            'type' => 'required|in:receivable,payable',
            'period' => 'nullable|integer|min:1',
            'plan_date' => 'nullable|date',
            'plan_amount' => 'required|numeric|min:0',
            'remark' => 'nullable|string',
        ];
    }

    protected function getUpdateRules(int $id): array
    {
        return $this->getStoreRules();
    }

    /**
     * 确认付款
     */
    public function confirm(Request $request, int $id)
    {
        $payment = ContractPayment::findOrFail($id);

        $validated = $request->validate([
            'actual_amount' => 'required|numeric|min:0',
            'actual_date' => 'nullable|date',
            'remark' => 'nullable|string',
        ]);

        $payment->markAsPaid(
            $validated['actual_amount'],
            $validated['actual_date'] ?? now()
        );

        if (!empty($validated['remark'])) {
            $payment->update(['remark' => $validated['remark']]);
        }

        return success($payment->fresh(), '付款确认成功');
    }

    protected function transformItem($item): array
    {
        $data = $item->toArray();
        $data['contract_no'] = $item->contract?->contract_no ?? '-';
        $data['contract_title'] = $item->contract?->title ?? '-';
        $data['type_label'] = $item->type === 'receivable' ? '应收' : '应付';
        $data['status_label'] = match ($item->status) {
            'pending' => '待付',
            'paid' => '已付',
            'overdue' => '逾期',
            default => $item->status,
        };
        return $data;
    }

    protected function formUi(): array
    {
        $contractOptions = Contract::orderBy('id', 'desc')->get()->map(fn($c) => ['label' => "{$c->contract_no} - {$c->title}", 'value' => $c->id])->toArray();
        $typeOptions = [
            ['label' => '应收', 'value' => 'receivable'],
            ['label' => '应付', 'value' => 'payable'],
        ];
        $statusOptions = [
            ['label' => '待付', 'value' => 'pending'],
            ['label' => '已付', 'value' => 'paid'],
            ['label' => '逾期', 'value' => 'overdue'],
        ];

        $form = OptForm::make('formData')
            ->labelWidth(100)
            ->fields([
                ['合同', 'contract_id', Select::make()->props([
                    'options' => $contractOptions,
                    'filterable' => true,
                    'placeholder' => '请选择合同',
                ])],
                ['类型', 'type', Select::make()->props(['options' => $typeOptions])],
                ['期数', 'period', InputNumber::make()->props(['min' => 1, 'placeholder' => '请输入期数']), 1],
                ['计划日期', 'plan_date', DatePicker::make()->props(['type' => 'date', 'value-format' => 'yyyy-MM-dd'])],
                ['计划金额', 'plan_amount', InputNumber::make()->props(['min' => 0, 'precision' => 2, 'placeholder' => '请输入计划金额'])],
                ['实际日期', 'actual_date', DatePicker::make()->props(['type' => 'date', 'value-format' => 'yyyy-MM-dd'])],
                ['实际金额', 'actual_amount', InputNumber::make()->props(['min' => 0, 'precision' => 2, 'placeholder' => '请输入实际金额'])],
                ['状态', 'status', Select::make()->props(['options' => $statusOptions])],
                ['备注', 'remark', Input::make()->props(['type' => 'textarea', 'placeholder' => '请输入备注'])],
            ])
            ->buttons([
                Button::make()->on('click', SetAction::make('formVisible', false))->text('取消'),
                Button::make()->type('primary')->on('click', ['call' => 'handleSubmit'])->text('确定'),
            ]);

        return success($form->toArray());
    }

    protected function listUi(): array
    {
        $contractOptions = Contract::orderBy('id', 'desc')->get()->map(fn($c) => ['label' => "{$c->contract_no} - {$c->title}", 'value' => $c->id])->toArray();

        $typeOptions = [
            ['label' => '应收', 'value' => 'receivable'],
            ['label' => '应付', 'value' => 'payable'],
        ];

        $statusOptions = [
            ['label' => '待付', 'value' => 'pending'],
            ['label' => '已付', 'value' => 'paid'],
            ['label' => '逾期', 'value' => 'overdue'],
        ];

        $form = OptForm::make('formData')
            ->labelWidth(100)
            ->fields([
                ['合同', 'contract_id', Select::make()->props([
                    'options' => $contractOptions,
                    'filterable' => true,
                    'placeholder' => '请选择合同',
                ])],
                ['类型', 'type', Select::make()->props(['options' => $typeOptions])],
                ['期数', 'period', InputNumber::make()->props(['min' => 1, 'placeholder' => '请输入期数']), 1],
                ['计划日期', 'plan_date', DatePicker::make()->props(['type' => 'date', 'value-format' => 'yyyy-MM-dd'])],
                ['计划金额', 'plan_amount', InputNumber::make()->props(['min' => 0, 'precision' => 2, 'placeholder' => '请输入计划金额'])],
                ['实际日期', 'actual_date', DatePicker::make()->props(['type' => 'date', 'value-format' => 'yyyy-MM-dd'])],
                ['实际金额', 'actual_amount', InputNumber::make()->props(['min' => 0, 'precision' => 2, 'placeholder' => '请输入实际金额'])],
                ['状态', 'status', Select::make()->props(['options' => $statusOptions])],
                ['备注', 'remark', Input::make()->props(['type' => 'textarea', 'placeholder' => '请输入备注'])],
            ])
            ->buttons([
                Button::make()->on('click', SetAction::make('formVisible', false))->text('取消'),
                Button::make()->type('primary')->on('click', ['call' => 'handleSubmit'])->text('确定'),
            ]);

        $schema = CrudPage::make('收付款管理')
            ->apiPrefix('/api/admin/contract/payments')
            ->columns([
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'contract_no', 'title' => '合同编号', 'width' => 160],
                ['key' => 'contract_title', 'title' => '合同标题', 'ellipsis' => true],
                ['key' => 'type_label', 'title' => '类型', 'width' => 80, 'slot' => [
                    Tag::make()->props([
                        'type' => '{{ slotData.row.type === "receivable" ? "success" : "warning" }}',
                    ])->children(['{{ slotData.row.type_label }}']),
                ]],
                ['key' => 'period', 'title' => '期数', 'width' => 80],
                ['key' => 'plan_date', 'title' => '计划日期', 'width' => 120],
                ['key' => 'plan_amount', 'title' => '计划金额', 'width' => 120, 'slot' => [
                    '¥{{ Number(slotData.row.plan_amount || 0).toLocaleString() }}'
                ]],
                ['key' => 'actual_date', 'title' => '实际日期', 'width' => 120],
                ['key' => 'actual_amount', 'title' => '实际金额', 'width' => 120, 'slot' => [
                    '¥{{ Number(slotData.row.actual_amount || 0).toLocaleString() }}'
                ]],
                ['key' => 'status_label', 'title' => '状态', 'width' => 80, 'slot' => [
                    Tag::make()->props([
                        'type' => '{{ {"待付":"warning","已付":"success","逾期":"error"}[slotData.row.status_label] || "default" }}',
                    ])->children(['{{ slotData.row.status_label }}']),
                ]],
                ['key' => 'actions', 'title' => '操作', 'width' => 180, 'fixed' => 'right', 'slot' => [
                    Space::make()->children([
                        Button::make()->size('small')
                            ->props(['disabled' => '{{ slotData.row.status !== "pending" }}'])
                            ->on('click', [
                                SetAction::make('confirmData', '{{ { id: slotData.row.id, actual_amount: slotData.row.plan_amount } }}'),
                                SetAction::make('confirmVisible', true),
                            ])->text('确认付款'),
                        Button::make()->size('small')->on('click', [
                            SetAction::make('formData', '{{ slotData.row }}'),
                            SetAction::make('editingId', '{{ slotData.row.id }}'),
                            SetAction::make('formVisible', true),
                        ])->text('编辑'),
                        Popconfirm::make()->props(['positive-text' => '确定', 'negative-text' => '取消'])
                            ->on('positive-click',
                                FetchAction::make('/api/admin/contract/payments/{{ slotData.row.id }}')
                                    ->delete()
                                    ->then([CallAction::make('$message.success', ['删除成功']), CallAction::make('loadData')])
                            )
                            ->children([
                                Button::make()->size('small')->type('error')->text('删除'),
                            ]),
                    ]),
                ]],
            ])
            ->scrollX(1400)
            ->search([
                ['合同', 'contract_id', Select::make()->props([
                    'placeholder' => '全部合同',
                    'clearable' => true,
                    'filterable' => true,
                    'options' => $contractOptions,
                ])],
                ['类型', 'type', Select::make()->props([
                    'placeholder' => '全部类型',
                    'clearable' => true,
                    'options' => $typeOptions,
                ])],
                ['状态', 'status', Select::make()->props([
                    'placeholder' => '全部状态',
                    'clearable' => true,
                    'options' => $statusOptions,
                ])],
            ])
            ->toolbarLeft([
                Button::make()->type('primary')->on('click', [
                    SetAction::make('formData', $form->getDefaultData()),
                    SetAction::make('editingId', null),
                    SetAction::make('formVisible', true),
                ])->text('新增收付款'),
            ])
            ->data([
                'formData' => $form->getDefaultData(),
                'editingId' => null,
                'confirmData' => [],
                'confirmVisible' => false,
            ])
            ->methods([
                'handleSubmit' => [
                    ['if' => 'editingId', 'then' => [
                        FetchAction::make('/api/admin/contract/payments/{{ editingId }}')
                            ->put()
                            ->body('{{ formData }}')
                            ->then([
                                CallAction::make('$message.success', ['更新成功']),
                                SetAction::make('formVisible', false),
                                CallAction::make('loadData'),
                            ]),
                    ], 'else' => [
                        FetchAction::make('/api/admin/contract/payments')
                            ->post()
                            ->body('{{ formData }}')
                            ->then([
                                CallAction::make('$message.success', ['创建成功']),
                                SetAction::make('formVisible', false),
                                CallAction::make('loadData'),
                            ]),
                    ]],
                ],
            ])
            ->modal('form', '{{ editingId ? "编辑收付款" : "新增收付款" }}', $form);

        return success($schema->build());
    }
}
