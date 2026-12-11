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
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('promo_id')->nullable()->index()->after('referral_code');
            $table->string('promo_code', 64)->nullable()->index()->after('promo_id');
            $table->integer('discount_amount')->default(0)->after('promo_code');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['promo_id']);
            $table->dropIndex(['promo_code']);
            $table->dropColumn(['promo_id', 'promo_code', 'discount_amount']);
        });
    }
};
