<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('salesmen', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 50)->nullable();
            $table->string('cnic', 50)->nullable();
            $table->text('address')->nullable();
            $table->enum('salary_type', ['daily', 'weekly', 'monthly'])->default('monthly');
            $table->decimal('salary_amount', 12, 2)->default(0);
            $table->decimal('kharcha_pani_amount', 12, 2)->default(0);
            $table->decimal('opening_balance', 12, 2)->default(0);
            $table->enum('opening_balance_type', ['payable', 'advance'])->default('payable');
            $table->date('joining_date')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('salesman_ledgers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salesman_id')->constrained('salesmen')->cascadeOnDelete();
            $table->date('entry_date');
            $table->string('voucher_no', 50)->nullable()->index();
            $table->enum('transaction_type', [
                'opening',
                'salary_due',
                'salary_paid',
                'kharcha_pani',
                'advance',
                'bonus',
                'deduction',
                'advance_return',
            ]);
            $table->decimal('credit', 12, 2)->default(0);
            $table->decimal('debit', 12, 2)->default(0);
            $table->foreignId('account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->string('payment_method', 50)->nullable();
            $table->string('period_label', 100)->nullable();
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['salesman_id', 'entry_date']);
            $table->index('transaction_type');
        });

        // Register permissions if Spatie Permission table exists
        if (Schema::hasTable('permissions')) {
            $perms = [
                'salesmen.view',
                'salesmen.create',
                'salesmen.edit',
                'salesmen.delete',
                'salesmen.payments',
                'salesmen.report',
            ];
            foreach ($perms as $perm) {
                Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('salesman_ledgers');
        Schema::dropIfExists('salesmen');
    }
};
