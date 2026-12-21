<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->after('min_total')->constrained()->nullOnDelete();
            $table->foreignId('category_id')->nullable()->after('product_id')->constrained()->nullOnDelete();
            $table->boolean('first_order_only')->default(false)->after('category_id');
        });
    }

    public function down(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_id');
            $table->dropConstrainedForeignId('category_id');
            $table->dropColumn('first_order_only');
        });
    }
};
