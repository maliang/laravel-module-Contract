<?php

namespace Modules\Contract\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Lartrix\Models\Menu;
use Lartrix\Models\Permission;

class Uninstall extends Command
{
    protected $signature = 'contract:uninstall {--force : 强制执行，跳过确认}';

    protected $description = '卸载 Contract 模块';

    public function handle(): int
    {
        if (!$this->option('force') && !$this->confirm('确定要卸载 Contract 模块吗？这将删除所有相关数据！')) {
            $this->info('操作已取消。');
            return self::SUCCESS;
        }

        $this->info('Uninstalling Contract module...');
        $this->line('');

        // 1. 删除菜单
        $this->info('Step 1: Removing menus...');
        $this->removeMenus();
        $this->line('  Menus removed.');

        // 2. 删除权限
        $this->info('Step 2: Removing permissions...');
        $this->removePermissions();
        $this->line('  Permissions removed.');

        // 3. 删除数据表
        $this->info('Step 3: Dropping tables...');
        $this->dropTables();
        $this->line('  Tables dropped.');

        $this->line('');
        $this->info('Contract module uninstalled successfully!');

        return self::SUCCESS;
    }

    /**
     * 删除菜单
     */
    protected function removeMenus(): void
    {
        Menu::where('name', 'like', 'contract%')->delete();
    }

    /**
     * 删除权限
     */
    protected function removePermissions(): void
    {
        Permission::where('name', 'like', 'contract%')->delete();
    }

    /**
     * 删除数据表
     */
    protected function dropTables(): void
    {
        $tables = [
            config('contract.tables.contract_attachments', 'contract_attachments'),
            config('contract.tables.contract_payments', 'contract_payments'),
            config('contract.tables.contract_items', 'contract_items'),
            config('contract.tables.contracts', 'contracts'),
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                Schema::dropIfExists($table);
                $this->line("  Dropped table: {$table}");
            }
        }
    }
}
