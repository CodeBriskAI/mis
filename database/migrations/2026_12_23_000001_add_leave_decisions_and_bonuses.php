<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('time_offs', function (Blueprint $table) {
            // What was decided about paid leave that went past the yearly allowance.
            $table->string('over_action')->nullable()->after('reason'); // warned | deducted | allowed
            $table->decimal('deduct_days', 5, 1)->default(0)->after('over_action');
            $table->date('deduct_month')->nullable()->after('deduct_days'); // the salary month the days come off
            $table->string('action_note')->nullable()->after('deduct_month');
            $table->date('action_on')->nullable()->after('action_note');
        });

        Schema::create('bonuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->date('month'); // the salary month it is paid with
            $table->decimal('amount', 12, 2);
            $table->string('reason')->nullable();
            // Set once the salary for that month is paid; removing the salary puts the bonus back as pending.
            $table->foreignId('payslip_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bonuses');

        Schema::table('time_offs', function (Blueprint $table) {
            $table->dropColumn(['over_action', 'deduct_days', 'deduct_month', 'action_note', 'action_on']);
        });
    }
};
