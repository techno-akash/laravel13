<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('shipping', 10, 2)->default(0)->after('discount');
            $table->decimal('tax', 10, 2)->default(0)->after('shipping');
            $table->timestamp('stock_restored_at')->nullable()->after('delivered_at');
            $table->timestamp('refunded_at')->nullable()->after('stock_restored_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['shipping', 'tax', 'stock_restored_at', 'refunded_at']);
        });
    }
};
