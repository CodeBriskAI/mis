<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            // The old app's teammates.id, set by mis:import-legacy so a re-run skips members it already brought over.
            $table->unsignedBigInteger('legacy_teammate_id')->nullable()->unique()->after('id');
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropUnique(['legacy_teammate_id']);
            $table->dropColumn('legacy_teammate_id');
        });
    }
};
