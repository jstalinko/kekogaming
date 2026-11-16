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
        if (Schema::hasTable('settings') && !Schema::hasColumn('settings', 'banners')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->text('banners')->nullable();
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
        if (Schema::hasTable('settings') && Schema::hasColumn('settings', 'banners')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->dropColumn('banners');
            });
        }
    }
};
