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
        Schema::table('mutasis', function (Blueprint $table) {
            $table->integer('unique_code')->nullable()->after('amount');
            $table->integer('total_transfer')->nullable()->after('unique_code');
            $table->string('sender_name', 150)->nullable()->after('total_transfer');
            $table->text('admin_note')->nullable()->after('status');
            $table->unsignedBigInteger('processed_by')->nullable()->after('admin_note');
            $table->timestamp('processed_at')->nullable()->after('processed_by');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('mutasis', function (Blueprint $table) {
            $table->dropColumn([
                'unique_code',
                'total_transfer',
                'sender_name',
                'admin_note',
                'processed_by',
                'processed_at',
            ]);
        });
    }
};
