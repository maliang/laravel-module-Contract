<?php

namespace Modules\Contract\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Lartrix\Models\Menu;
use Lartrix\Models\Permission;

class Install extends Command
{
    protected $signature = 'contract:install {--force : 强制执行，跳过确认}';

    protected $description = '安装 Contract 模块';

    public function handle(): int
    {
        $this->info('Installing Contract module...');
        $this->line('');

        // 1. 运行迁移
        $this->info('Step 1: Running migrations...');
        Artisan::call('migrate', [
            '--path' => 'Modules/Contract/database/migrations',
            '--force' => $this->option('force'),
        ]);
        $this->line(Artisan::output());

        // 2. 创建菜单
        $this->info('Step 2: Creating menus...');
        $this->createMenus();
        $this->line('  Menus created.');

        // 3. 创建权限
        $this->info('Step 3: Creating permissions...');
        $this->createPermissions();
        $this->line('  Permissions created.');

        $this->line('');
        $this->info('Contract module installed successfully!');

        return self::SUCCESS;
    }

    /**
     * 创建菜单
     */
    protected function createMenus(): void
    {
        // 创建合同管理父菜单
        $parent = Menu::updateOrCreate(
            ['name' => 'contract'],
            [
                'parent_id' => null,
                'path' => '/contract',
                'redirect' => '/contract/list',
                'title' => '合同管理',
                'icon' => 'mdi:file-document-edit',
                'order' => 55,
                'hide_in_menu' => false,
            ]
        );

        // 合同列表
        Menu::updateOrCreate(
            ['name' => 'contract.list'],
            [
                'parent_id' => $parent->id,
                'path' => 'list',
                'title' => '合同列表',
                'icon' => 'mdi:file-document-multiple',
                'order' => 1,
                'use_json_renderer' => true,
                'schema_source' => '/api/admin/contract/contracts?action_type=list_ui',
            ]
        );

        // 收付款管理
        Menu::updateOrCreate(
            ['name' => 'contract.payment'],
            [
                'parent_id' => $parent->id,
                'path' => 'payment',
                'title' => '收付款管理',
                'icon' => 'mdi:cash-multiple',
                'order' => 2,
                'use_json_renderer' => true,
                'schema_source' => '/api/admin/contract/payments?action_type=list_ui',
            ]
        );
    }

    /**
     * 创建权限
     */
    protected function createPermissions(): void
    {
        $permissions = [
            [
                'name' => 'contract',
                'title' => '合同管理',
                'module' => 'contract',
                'guard_name' => 'admin',
                'children' => [
                    [
                        'name' => 'contract.contract',
                        'title' => '合同管理',
                        'children' => [
                            ['name' => 'contract.contract.list', 'title' => '查看列表'],
                            ['name' => 'contract.contract.create', 'title' => '创建合同'],
                            ['name' => 'contract.contract.update', 'title' => '编辑合同'],
                            ['name' => 'contract.contract.delete', 'title' => '删除合同'],
                        ],
                    ],
                    [
                        'name' => 'contract.payment',
                        'title' => '收付款管理',
                        'children' => [
                            ['name' => 'contract.payment.list', 'title' => '查看列表'],
                            ['name' => 'contract.payment.create', 'title' => '创建收付款'],
                            ['name' => 'contract.payment.update', 'title' => '编辑收付款'],
                            ['name' => 'contract.payment.confirm', 'title' => '确认付款'],
                        ],
                    ],
                ],
            ],
        ];

        $this->createPermissionsRecursive($permissions);
    }

    /**
     * 递归创建权限
     */
    protected function createPermissionsRecursive(array $permissions, ?int $parentId = null, ?string $module = null): void
    {
        foreach ($permissions as $permission) {
            $children = $permission['children'] ?? [];
            unset($permission['children']);

            $permission['module'] = $permission['module'] ?? $module;
            $permission['parent_id'] = $parentId;
            $permission['guard_name'] = $permission['guard_name'] ?? 'admin';

            $created = Permission::updateOrCreate(
                ['name' => $permission['name'], 'guard_name' => $permission['guard_name']],
                $permission
            );

            if (!empty($children)) {
                $this->createPermissionsRecursive($children, $created->id, $permission['module']);
            }
        }
    }
}
