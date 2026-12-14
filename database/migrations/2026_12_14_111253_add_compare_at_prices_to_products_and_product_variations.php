<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['products', 'product_variations'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->decimal('compare_at_price', 10, 2)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['products', 'product_variations'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('compare_at_price');
            });
        }
    }
};
