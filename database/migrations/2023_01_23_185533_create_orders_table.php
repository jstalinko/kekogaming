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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('invoice');
            $table->string('reference')->default('0')->comment('Reference from payment gateway (if any)');
            $table->string('trxid')->nullable()->comment('Trx ID from Provider ');
            $table->integer('user_id')->nullable();
            $table->integer('product_id');
            $table->integer('quantity');
            $table->text('data');
            $table->integer('fee')->default(0);
            $table->integer('total');
            $table->string('phone');
            $table->text('note')->default('-');
            $table->string('payment_method');
            $table->enum('status',['pending','processing','completed','cancelled']);
            $table->enum('order_status' , ['pending','processing','completed','cancelled']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('orders');
    }
};
