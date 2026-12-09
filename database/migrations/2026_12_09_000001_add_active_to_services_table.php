<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('services') && !Schema::hasColumn('services', 'active')) {
            Schema::table('services', function (Blueprint $table) {
                $table->boolean('active')->default(true);
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('services') && Schema::hasColumn('services', 'active')) {
            Schema::table('services', function (Blueprint $table) {
                $table->dropColumn('active');
            });
        }
    }
};
