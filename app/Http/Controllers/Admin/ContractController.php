<?php

namespace Modules\Contract\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Lartrix\Controllers\CrudController;
use Lartrix\Schema\Components\NaiveUI\{Input, Select, Button, Space, Popconfirm, Tag, DatePicker, InputNumber};
use Lartrix\Schema\Components\Business\{CrudPage, OptForm};
use Lartrix\Schema\Actions\{SetAction, CallAction, FetchAction};
use Modules\Contract\Models\Contract;
use Modules\Contract\Services\ContractService;
use Modules\CRM\Models\Customer;

class ContractController extends CrudController
{
    protected ContractService $contractService;

    public function __construct(ContractService $contractService)
    {
        $this->contractService = $contractService;
    }

    protected function getModelClass(): string
    {
        return Contract::class;
    }

    protected function getResourceName(): string
    {
        return '合同';
    }

    protected function getDefaultOrder(): array
    {
        return ['id', 'desc'];
    }

    protected function getListWith(): array
    {
        return ['customer', 'owner'];
    }

    protected function applySearch(Builder $query, Request $request): void
    {
        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('contract_no', 'like', "%{$keyword}%")
                    ->orWhere('title', 'like', "%{$keyword}%")
                    ->orWhere('customer_name', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->input('customer_id'));
        }

        if ($request->filled('date_range')) {
            $range = $request->input('date_range');
            if (is_array($range) && count($range) === 2) {
                $query->whereBetween('sign_date', [$range[0], $range[1]]);
            }
        }
    }

    protected function getStoreRules(): array
    {
        return [
            'title' => 'required|string|max:200',
            'type' => 'required|in:sales,purchase,service,lease,cooperation,other',
            'customer_id' => 'nullable|integer',
            'customer_name' => 'nullable|string|max:100',
            'party_a' => 'required|string|max:200',
            'party_b' => 'required|string|max:200',
            'total_amount' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|max:10',
            'sign_date' => 'nullable|date',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'payment_method' => 'nullable|in:one_time,installment,milestone,periodic',
            'payment_terms' => 'nullable|string',
            'content' => 'nullable|string',
            'remark' => 'nullable|string',
            'items' => 'nullable|array',
            'payments' => 'nullable|array',
        ];
    }

    protected function getUpdateRules(int $id): array
    {
        return $this->getStoreRules();
    }

    public function store(Request $request): array
    {
        $validated = $request->validate($this->getStoreRules());

        $items = $validated['items'] ?? [];
        $payments = $validated['payments'] ?? [];
        unset($validated['items'], $validated['payments']);

        // 设置负责人
        $user = auth('admin')->user();
        $validated['owner_type'] = get_class($user);
        $validated['owner_id'] = $user->id;

        $contract = $this->contractService->createContract($validated, $items, $payments);

        return success($contract, '创建成功');
    }

    public function update(Request $request, int $id): array
    {
        $actionType = $request->input('action_type', 'update');
        if ($actionType !== 'update') {
            return parent::update($request, $id);
        }

        $contract = Contract::findOrFail($id);
        $validated = $request->validate($this->getUpdateRules($id));

        $items = $validated['items'] ?? null;
        $payments = $validated['payments'] ?? null;
        unset($validated['items'], $validated['payments']);

        $contract = $this->contractService->updateContract($contract, $validated, $items, $payments);

        return success($contract, '更新成功');
    }

    protected function transformItem($item): array
    {
        $data = $item->toArray();
        $data['customer_name'] = $item->customer?->name ?? $item->customer_name ?? '-';
        $data['owner_name'] = $item->owner?->nickname ?? $item->owner?->name ?? '-';
        $data['status_label'] = config('contract.statuses.' . $item->status, $item->status);
        $data['type_label'] = config('contract.types.' . $item->type, $item->type);
        $data['unpaid_amount'] = $item->unpaid_amount;
        return $data;
    }

    protected function formUi(): array
    {
        $customerOptions = Customer::orderBy('id', 'desc')->get()->map(fn($c) => ['label' => $c->name, 'value' => $c->id])->toArray();
        $typeOptions = collect(config('contract.types', []))->map(fn($label, $value) => ['label' => $label, 'value' => $value])->values()->toArray();
        $statusOptions = collect(config('contract.statuses', []))->map(fn($label, $value) => ['label' => $label, 'value' => $value])->values()->toArray();
        $currencyOptions = [
            ['label' => 'CNY', 'value' => 'CNY'],
            ['label' => 'USD', 'value' => 'USD'],
            ['label' => 'EUR', 'value' => 'EUR'],
        ];
        $paymentMethodOptions = [
            ['label' => '一次性付款', 'value' => 'one_time'],
            ['label' => '分期付款', 'value' => 'installment'],
            ['label' => '里程碑付款', 'value' => 'milestone'],
        ];

        $form = OptForm::make('formData')
            ->labelWidth(100)
            ->fields([
                ['合同编号', 'contract_no', Input::make()->props([
                    'placeholder' => '自动生成',
                    'readonly' => '{{ !!editingId }}',
                ])],
                ['合同标题', 'title', Input::make()->props(['placeholder' => '请输入合同标题'])],
                ['合同类型', 'type', Select::make()->props(['options' => $typeOptions]), 'sales'],
                ['客户', 'customer_id', Select::make()->props([
                    'options' => $customerOptions,
                    'filterable' => true,
                    'clearable' => true,
                    'placeholder' => '请选择客户',
                ])],
                ['甲方', 'party_a', Input::make()->props(['placeholder' => '请输入甲方单位名称'])],
                ['乙方', 'party_b', Input::make()->props(['placeholder' => '请输入乙方单位名称'])],
                ['合同总金额', 'total_amount', InputNumber::make()->props(['min' => 0, 'precision' => 2, 'placeholder' => '请输入金额'])],
                ['币种', 'currency', Select::make()->props(['options' => $currencyOptions]), 'CNY'],
                ['签订日期', 'sign_date', DatePicker::make()->props(['type' => 'date', 'value-format' => 'yyyy-MM-dd'])],
                ['生效日期', 'start_date', DatePicker::make()->props(['type' => 'date', 'value-format' => 'yyyy-MM-dd'])],
                ['到期日期', 'end_date', DatePicker::make()->props(['type' => 'date', 'value-format' => 'yyyy-MM-dd'])],
                ['付款方式', 'payment_method', Select::make()->props(['options' => $paymentMethodOptions]), 'one_time'],
                ['付款条款', 'payment_terms', Input::make()->props(['type' => 'textarea', 'placeholder' => '请输入付款条款'])],
                ['状态', 'status', Select::make()->props(['options' => $statusOptions]), 'draft'],
                ['合同内容', 'content', Input::make()->props(['type' => 'textarea', 'placeholder' => '请输入合同主要内容'])],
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
        $customerOptions = Customer::orderBy('id', 'desc')->get()->map(fn($c) => ['label' => $c->name, 'value' => $c->id])->toArray();
        $typeOptions = collect(config('contract.types', []))->map(fn($label, $value) => ['label' => $label, 'value' => $value])->values()->toArray();
        $statusOptions = collect(config('contract.statuses', []))->map(fn($label, $value) => ['label' => $label, 'value' => $value])->values()->toArray();
        $currencyOptions = [
            ['label' => 'CNY', 'value' => 'CNY'],
            ['label' => 'USD', 'value' => 'USD'],
            ['label' => 'EUR', 'value' => 'EUR'],
        ];
        $paymentMethodOptions = [
            ['label' => '一次性付款', 'value' => 'one_time'],
            ['label' => '分期付款', 'value' => 'installment'],
            ['label' => '里程碑付款', 'value' => 'milestone'],
        ];

        $form = OptForm::make('formData')
            ->labelWidth(100)
            ->fields([
                ['合同编号', 'contract_no', Input::make()->props([
                    'placeholder' => '自动生成',
                    'readonly' => '{{ !!editingId }}',
                ])],
                ['合同标题', 'title', Input::make()->props(['placeholder' => '请输入合同标题'])],
                ['合同类型', 'type', Select::make()->props(['options' => $typeOptions]), 'sales'],
                ['客户', 'customer_id', Select::make()->props([
                    'options' => $customerOptions,
                    'filterable' => true,
                    'clearable' => true,
                    'placeholder' => '请选择客户',
                ])],
                ['甲方', 'party_a', Input::make()->props(['placeholder' => '请输入甲方单位名称'])],
                ['乙方', 'party_b', Input::make()->props(['placeholder' => '请输入乙方单位名称'])],
                ['合同总金额', 'total_amount', InputNumber::make()->props(['min' => 0, 'precision' => 2, 'placeholder' => '请输入金额'])],
                ['币种', 'currency', Select::make()->props(['options' => $currencyOptions]), 'CNY'],
                ['签订日期', 'sign_date', DatePicker::make()->props(['type' => 'date', 'value-format' => 'yyyy-MM-dd'])],
                ['生效日期', 'start_date', DatePicker::make()->props(['type' => 'date', 'value-format' => 'yyyy-MM-dd'])],
                ['到期日期', 'end_date', DatePicker::make()->props(['type' => 'date', 'value-format' => 'yyyy-MM-dd'])],
                ['付款方式', 'payment_method', Select::make()->props(['options' => $paymentMethodOptions]), 'one_time'],
                ['付款条款', 'payment_terms', Input::make()->props(['type' => 'textarea', 'placeholder' => '请输入付款条款'])],
                ['状态', 'status', Select::make()->props(['options' => $statusOptions]), 'draft'],
                ['合同内容', 'content', Input::make()->props(['type' => 'textarea', 'placeholder' => '请输入合同主要内容'])],
                ['备注', 'remark', Input::make()->props(['type' => 'textarea', 'placeholder' => '请输入备注'])],
            ])
            ->buttons([
                Button::make()->on('click', SetAction::make('formVisible', false))->text('取消'),
                Button::make()->type('primary')->on('click', ['call' => 'handleSubmit'])->text('确定'),
            ]);

        $schema = CrudPage::make('合同管理')
            ->apiPrefix('/api/admin/contract/contracts')
            ->columns([
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'contract_no', 'title' => '合同编号', 'width' => 160],
                ['key' => 'title', 'title' => '合同标题', 'ellipsis' => true],
                ['key' => 'type_label', 'title' => '类型', 'width' => 100],
                ['key' => 'customer_name', 'title' => '客户', 'width' => 150, 'ellipsis' => true],
                ['key' => 'total_amount', 'title' => '合同金额', 'width' => 120, 'slot' => [
                    '¥{{ Number(slotData.row.total_amount || 0).toLocaleString() }}'
                ]],
                ['key' => 'paid_amount', 'title' => '已付金额', 'width' => 120, 'slot' => [
                    '¥{{ Number(slotData.row.paid_amount || 0).toLocaleString() }}'
                ]],
                ['key' => 'status_label', 'title' => '状态', 'width' => 100, 'slot' => [
                    Tag::make()->props([
                        'type' => '{{ {"草稿":"default","待审批":"warning","已审批":"info","执行中":"success","已完成":"success","已终止":"error","已过期":"error"}[slotData.row.status_label] || "default" }}',
                    ])->children(['{{ slotData.row.status_label }}']),
                ]],
                ['key' => 'sign_date', 'title' => '签订日期', 'width' => 120],
                ['key' => 'end_date', 'title' => '到期日期', 'width' => 120],
                ['key' => 'actions', 'title' => '操作', 'width' => 150, 'fixed' => 'right', 'slot' => [
                    Space::make()->children([
                        Button::make()->size('small')->on('click', [
                            SetAction::make('formData', '{{ slotData.row }}'),
                            SetAction::make('editingId', '{{ slotData.row.id }}'),
                            SetAction::make('formVisible', true),
                        ])->text('编辑'),
                        Popconfirm::make()->props(['positive-text' => '确定', 'negative-text' => '取消'])
                            ->on('positive-click',
                                FetchAction::make('/api/admin/contract/contracts/{{ slotData.row.id }}')
                                    ->delete()
                                    ->then([CallAction::make('$message.success', ['删除成功']), CallAction::make('loadData')])
                            )
                            ->children([
                                Button::make()->size('small')->type('error')->text('删除'),
                            ]),
                    ]),
                ]],
            ])
            ->scrollX(1500)
            ->search([
                ['关键词', 'keyword', Input::make()->props(['placeholder' => '编号/标题/客户', 'clearable' => true])],
                ['状态', 'status', Select::make()->props([
                    'placeholder' => '全部状态',
                    'clearable' => true,
                    'options' => $statusOptions,
                ])],
                ['类型', 'type', Select::make()->props([
                    'placeholder' => '全部类型',
                    'clearable' => true,
                    'options' => $typeOptions,
                ])],
            ])
            ->toolbarLeft([
                Button::make()->type('primary')->on('click', [
                    SetAction::make('formData', $form->getDefaultData()),
                    SetAction::make('editingId', null),
                    SetAction::make('formVisible', true),
                ])->text('新增合同'),
            ])
            ->data([
                'formData' => $form->getDefaultData(),
                'editingId' => null,
            ])
            ->methods([
                'handleSubmit' => [
                    ['if' => 'editingId', 'then' => [
                        FetchAction::make('/api/admin/contract/contracts/{{ editingId }}')
                            ->put()
                            ->body('{{ formData }}')
                            ->then([
                                CallAction::make('$message.success', ['更新成功']),
                                SetAction::make('formVisible', false),
                                CallAction::make('loadData'),
                            ]),
                    ], 'else' => [
                        FetchAction::make('/api/admin/contract/contracts')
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
            ->modal('form', '{{ editingId ? "编辑合同" : "新增合同" }}', $form);

        return success($schema->build());
    }
}
