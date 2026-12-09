<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE orders DROP CONSTRAINT IF EXISTS orders_status_check');
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->string('status', 20)->default('In Process')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The enum cannot hold 'Cancelled'; such rows fall back to 'In Process'.
        DB::table('orders')->where('status', 'Cancelled')->update(['status' => 'In Process']);

        Schema::table('orders', function (Blueprint $table) {
            $table->enum('status', ['In Process', 'Successful'])->default(null)->change();
        });
    }
};
