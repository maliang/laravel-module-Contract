<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 合同主表
        Schema::create(config('contract.tables.contracts', 'contracts'), function (Blueprint $table) {
            $table->id();
            $table->string('contract_no', 50)->unique()->comment('合同编号');
            $table->string('title', 200)->comment('合同标题');
            $table->string('type', 30)->default('sales')->comment('合同类型');
            $table->unsignedBigInteger('customer_id')->nullable()->comment('客户ID');
            $table->string('customer_name', 100)->nullable()->comment('客户名称（冗余）');
            $table->string('party_a', 200)->comment('甲方');
            $table->string('party_b', 200)->comment('乙方');
            $table->decimal('total_amount', 15, 2)->default(0)->comment('合同总金额');
            $table->decimal('paid_amount', 15, 2)->default(0)->comment('已付金额');
            $table->string('currency', 10)->default('CNY')->comment('币种');
            $table->date('sign_date')->nullable()->comment('签订日期');
            $table->date('start_date')->nullable()->comment('生效日期');
            $table->date('end_date')->nullable()->comment('到期日期');
            $table->string('payment_method', 30)->default('one_time')->comment('付款方式');
            $table->text('payment_terms')->nullable()->comment('付款条款');
            $table->string('status', 20)->default('draft')->comment('状态');
            $table->string('signer_type')->nullable()->comment('签约人类型');
            $table->unsignedBigInteger('signer_id')->nullable()->comment('签约人ID');
            $table->string('owner_type')->nullable()->comment('负责人类型');
            $table->unsignedBigInteger('owner_id')->nullable()->comment('负责人ID');
            $table->text('content')->nullable()->comment('合同内容/条款');
            $table->text('remark')->nullable()->comment('备注');
            $table->timestamps();
            $table->softDeletes();

            $table->index('customer_id');
            $table->index('status');
            $table->index('type');
            $table->index(['start_date', 'end_date']);
        });

        // 合同明细
        Schema::create(config('contract.tables.contract_items', 'contract_items'), function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('contract_id')->comment('合同ID');
            $table->string('name', 200)->comment('项目名称');
            $table->string('spec', 100)->nullable()->comment('规格型号');
            $table->string('unit', 20)->nullable()->comment('单位');
            $table->decimal('quantity', 15, 4)->default(1)->comment('数量');
            $table->decimal('unit_price', 15, 2)->default(0)->comment('单价');
            $table->decimal('amount', 15, 2)->default(0)->comment('金额');
            $table->decimal('tax_rate', 5, 2)->default(0)->comment('税率');
            $table->decimal('tax_amount', 15, 2)->default(0)->comment('税额');
            $table->text('remark')->nullable()->comment('备注');
            $table->integer('sort')->default(0)->comment('排序');
            $table->timestamps();

            $table->foreign('contract_id')
                ->references('id')
                ->on(config('contract.tables.contracts', 'contracts'))
                ->onDelete('cascade');
        });

        // 合同收付款计划/记录
        Schema::create(config('contract.tables.contract_payments', 'contract_payments'), function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('contract_id')->comment('合同ID');
            $table->string('type', 20)->default('receivable')->comment('类型：receivable应收/payable应付');
            $table->integer('period')->default(1)->comment('期数');
            $table->date('plan_date')->nullable()->comment('计划日期');
            $table->date('actual_date')->nullable()->comment('实际日期');
            $table->decimal('plan_amount', 15, 2)->default(0)->comment('计划金额');
            $table->decimal('actual_amount', 15, 2)->default(0)->comment('实际金额');
            $table->string('status', 20)->default('pending')->comment('状态：pending待付/paid已付/overdue逾期');
            $table->text('remark')->nullable()->comment('备注');
            $table->timestamps();

            $table->foreign('contract_id')
                ->references('id')
                ->on(config('contract.tables.contracts', 'contracts'))
                ->onDelete('cascade');
            $table->index(['contract_id', 'type']);
        });

        // 合同附件
        Schema::create(config('contract.tables.contract_attachments', 'contract_attachments'), function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('contract_id')->comment('合同ID');
            $table->string('name', 200)->comment('文件名');
            $table->string('path', 500)->comment('文件路径');
            $table->string('mime_type', 100)->nullable()->comment('MIME类型');
            $table->unsignedBigInteger('size')->default(0)->comment('文件大小');
            $table->string('uploader_type')->nullable()->comment('上传人类型');
            $table->unsignedBigInteger('uploader_id')->nullable()->comment('上传人ID');
            $table->timestamps();

            $table->foreign('contract_id')
                ->references('id')
                ->on(config('contract.tables.contracts', 'contracts'))
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('contract.tables.contract_attachments', 'contract_attachments'));
        Schema::dropIfExists(config('contract.tables.contract_payments', 'contract_payments'));
        Schema::dropIfExists(config('contract.tables.contract_items', 'contract_items'));
        Schema::dropIfExists(config('contract.tables.contracts', 'contracts'));
    }
};
