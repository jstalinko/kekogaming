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
        Schema::create('settings', function (Blueprint $table) {
            $table->string('web_title')->nullable();
            $table->string('web_name')->nullable();
            $table->string('web_logo')->nullable();
            $table->string('web_icon')->nullable();
            $table->string('web_email')->nullable();
            $table->string('web_phone')->nullable();
            $table->string('web_about')->nullable();
            $table->string('sosmed_facebook')->nullable();
            $table->string('sosmed_twitter')->nullable();
            $table->string('sosmed_instagram')->nullable();
            $table->string('sosmed_youtube')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description')->nullable();
            $table->string('meta_keyword')->nullable();
            $table->string('meta_author')->nullable();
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
        Schema::dropIfExists('settings');
    }
};
