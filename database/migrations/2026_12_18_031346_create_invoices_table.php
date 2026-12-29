<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('invoices')) {
            Schema::table('invoices', function (Blueprint $table): void {
                if (! Schema::hasColumn('invoices', 'billing_period_start')) {
                    $table->date('billing_period_start')->nullable()->after('invoice_date');
                }
                if (! Schema::hasColumn('invoices', 'billing_period_end')) {
                    $table->date('billing_period_end')->nullable()->after('billing_period_start');
                }
                if (! Schema::hasColumn('invoices', 'package_name')) {
                    $table->string('package_name', 255)->nullable()->after('total');
                }
                if (! Schema::hasColumn('invoices', 'package_speed')) {
                    $table->string('package_speed', 255)->nullable()->after('package_name');
                }
                if (! Schema::hasColumn('invoices', 'emailed_at')) {
                    $table->timestamp('emailed_at')->nullable()->after('status');
                }
            });

        } else {
            Schema::create('invoices', function (Blueprint $table): void {
                $table->ulid('invoice_id')->primary();
                $table->foreignUlid('subscriber_id')->constrained('subscribers', 'subscriber_id')->cascadeOnDelete();
                $table->string('invoice_number')->unique();
                $table->date('invoice_date');
                $table->date('billing_period_start')->nullable();
                $table->date('billing_period_end')->nullable();
                $table->date('due_date')->index();
                $table->decimal('subtotal', 12, 2)->default(0);
                $table->decimal('tax', 12, 2)->default(0);
                $table->decimal('discount', 12, 2)->default(0);
                $table->decimal('total', 12, 2)->default(0);
                $table->decimal('amount_paid', 12, 2)->default(0);
                $table->decimal('balance_due', 12, 2)->storedAs('total - amount_paid');
                $table->string('package_name')->nullable();
                $table->string('package_speed')->nullable();
                $table->string('status', 20)->default('draft')->index();
                $table->timestamp('emailed_at')->nullable();
                $table->text('notes')->nullable();
                $table->foreignUlid('user_id')->nullable()->constrained('users', 'id')->nullOnDelete();
                $table->foreignUlid('updated_by')->nullable()->constrained('users', 'id')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['subscriber_id', 'due_date']);
            });
        }

        if (! Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table): void {
                $table->ulid('payment_id')->primary();
                $table->foreignUlid('invoice_id')->constrained('invoices', 'invoice_id')->cascadeOnDelete();
                $table->decimal('amount', 12, 2);
                $table->date('payment_date')->index();
                $table->string('payment_method', 30)->default('other');
                $table->string('reference_number')->nullable();
                $table->string('status', 20)->default('completed')->index();
                $table->text('notes')->nullable();
                $table->foreignUlid('user_id')->nullable()->constrained('users', 'id')->nullOnDelete();
                $table->foreignUlid('updated_by')->nullable()->constrained('users', 'id')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Invoice tables may predate this migration; preserve existing billing data on rollback.
    }
};
