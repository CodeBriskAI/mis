<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

class AddTeammateIdToUsersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->integer('teammate_id')->after('role')->nullable();
        });
    }

    public function down(){
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('teammate_id');
        });
    }

}
