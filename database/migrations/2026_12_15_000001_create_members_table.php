<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('designation')->nullable();
            $table->date('joined_on');
            $table->date('left_on')->nullable();
            $table->decimal('salary', 12, 2);
            // Increment policy: every N months, a percentage or a fixed amount.
            $table->unsignedSmallInteger('increment_every_months')->nullable();
            $table->string('increment_type')->default('percent'); // percent | fixed
            $table->decimal('increment_value', 12, 2)->nullable();
            $table->unsignedSmallInteger('annual_leave_days')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('increments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->date('effective_on');
            $table->decimal('previous_salary', 12, 2);
            $table->decimal('amount', 12, 2);
            $table->decimal('new_salary', 12, 2);
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('time_offs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('days', 5, 1);
            $table->string('type')->default('paid'); // paid | unpaid
            $table->string('reason')->nullable();
            $table->timestamps();
        });

        Schema::create('payslips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->date('month'); // always the first day of the month
            $table->decimal('salary', 12, 2);
            $table->decimal('bonus', 12, 2)->default(0);
            $table->decimal('loan_deduction', 12, 2)->default(0);
            $table->decimal('unpaid_leave_deduction', 12, 2)->default(0);
            $table->decimal('other_deduction', 12, 2)->default(0);
            $table->decimal('net_amount', 12, 2);
            $table->date('paid_on');
            $table->boolean('paid_in_advance')->default(false);
            $table->string('note')->nullable();
            $table->timestamps();
            $table->unique(['member_id', 'month']);
        });

        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->string('type')->default('loan'); // loan | advance
            $table->decimal('amount', 12, 2);
            $table->date('given_on');
            $table->decimal('installment', 12, 2); // deducted from each salary
            $table->date('deduct_from'); // first salary month to deduct from
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('loan_repayments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payslip_id')->nullable()->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->date('paid_on');
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_repayments');
        Schema::dropIfExists('loans');
        Schema::dropIfExists('payslips');
        Schema::dropIfExists('time_offs');
        Schema::dropIfExists('increments');
        Schema::dropIfExists('members');
    }
};
