<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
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
        Schema::create('payment_gateways', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name', 120);
            $table->string('mode', 20)->default('manual')->index(); // automatic, manual, balance
            $table->string('group_name', 60)->nullable();
            $table->string('provider', 40)->default('manual'); // tripay, manual, balance
            $table->string('icon_url', 500)->nullable();
            $table->integer('fee_flat')->default(0);
            $table->decimal('fee_percent', 6, 2)->default(0);
            $table->integer('min_amount')->default(0);
            $table->integer('max_amount')->nullable();
            $table->string('account_number', 150)->nullable();
            $table->string('account_name', 150)->nullable();
            $table->string('qr_image', 500)->nullable();
            $table->text('instructions')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // Seed built-in User Balance payment gateway (available for logged-in users only)
        DB::table('payment_gateways')->insert([
            'code' => 'kekowallet',
            'name' => 'Saldo Akun',
            'mode' => 'balance',
            'group_name' => 'Saldo Akun',
            'provider' => 'balance',
            'icon_url' => null,
            'fee_flat' => 0,
            'fee_percent' => 0,
            'min_amount' => 0,
            'max_amount' => null,
            'account_number' => null,
            'account_name' => null,
            'qr_image' => null,
            'instructions' => 'Pembayaran otomatis memotong saldo akun Anda yang sedang login.',
            'is_active' => true,
            'sort_order' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('payment_gateways');
    }
};
