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
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('category',['game','pulsa','voucher','token','pln','prepaid','postpaid','sosmed','internet','lainnya'])->default('lainnya');
            $table->string('description');
            $table->string('image');
            $table->string('slug');
            $table->integer('required_form');
            $table->text('form_fields');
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
        Schema::dropIfExists('services');
    }
};
