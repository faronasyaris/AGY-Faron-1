<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->unique()->after('name');
            $table->string('email')->nullable()->change();
            $table->string('role')->default('user')->after('password'); // admin | user
            $table->string('status')->default('active')->after('role'); // pending | active | suspended
            $table->boolean('must_change_password')->default(false)->after('status');
            $table->string('debt_vault_password')->nullable()->after('must_change_password');
            $table->boolean('voice_auto_save')->default(false)->after('debt_vault_password');
            $table->string('theme_preference')->default('system')->after('voice_auto_save'); // light | dark | system
            $table->timestamp('last_login_at')->nullable()->after('theme_preference');
        });

        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('value')->nullable();
            $table->timestamps();
        });

        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type'); // cash | bank | ewallet
            $table->string('icon')->default('wallet');
            $table->string('color_token')->default('zinc');
            $table->bigInteger('initial_balance')->default(0);
            $table->bigInteger('current_balance')->default(0);
            $table->boolean('is_default')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type'); // income | expense
            $table->string('icon')->default('tag');
            $table->string('color_token')->default('zinc');
            $table->text('keywords')->nullable(); // JSON array
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('wallet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('destination_wallet_id')->nullable()->constrained('wallets')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type'); // income | expense | transfer
            $table->bigInteger('amount');
            $table->text('note')->nullable();
            $table->string('receipt_path')->nullable();
            $table->string('input_source')->default('manual'); // manual | voice | debt_sync | goal_sync
            $table->text('raw_voice_transcript')->nullable();
            $table->string('client_request_id')->nullable();
            $table->dateTime('transacted_at');
            $table->timestamps();

            $table->index(['user_id', 'transacted_at']);
            $table->unique(['user_id', 'client_request_id']);
        });

        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('month', 7); // YYYY-MM
            $table->bigInteger('limit_amount');
            $table->timestamps();

            $table->unique(['user_id', 'category_id', 'month']);
        });

        Schema::create('debts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // payable | receivable
            $table->string('counterparty_name');
            $table->bigInteger('total_amount');
            $table->bigInteger('paid_amount')->default(0);
            $table->string('installment_period')->default('once'); // once | weekly | monthly
            $table->integer('total_installments')->nullable();
            $table->integer('paid_installments')->default(0);
            $table->date('due_date')->nullable();
            $table->date('next_due_date')->nullable();
            $table->string('status')->default('unpaid'); // unpaid | partial | paid
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('debt_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('debt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('wallet_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->bigInteger('amount');
            $table->string('receipt_path')->nullable();
            $table->dateTime('paid_at');
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('savings_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('wallet_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->bigInteger('target_amount');
            $table->bigInteger('current_amount')->default(0);
            $table->date('target_date')->nullable();
            $table->string('icon')->default('piggy-bank');
            $table->string('color_token')->default('emerald');
            $table->string('status')->default('active'); // active | completed
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('savings_contributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('savings_goal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('wallet_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type'); // deposit | withdraw
            $table->bigInteger('amount');
            $table->string('receipt_path')->nullable();
            $table->dateTime('contributed_at');
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('savings_contributions');
        Schema::dropIfExists('savings_goals');
        Schema::dropIfExists('debt_payments');
        Schema::dropIfExists('debts');
        Schema::dropIfExists('budgets');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('wallets');
        Schema::dropIfExists('app_settings');
    }
};
