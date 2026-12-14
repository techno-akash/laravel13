<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_images', function (Blueprint $table) {
            $table->unsignedInteger('position')->default(0)->after('path');
        });

        $positions = [];

        DB::table('product_images')->orderBy('id')->get()->each(function ($image) use (&$positions) {
            $position = $positions[$image->product_id] ?? 0;

            DB::table('product_images')->where('id', $image->id)->update([
                'position' => $position,
                'is_primary' => $position === 0,
            ]);

            $positions[$image->product_id] = $position + 1;
        });
    }

    public function down(): void
    {
        Schema::table('product_images', function (Blueprint $table) {
            $table->dropColumn('position');
        });
    }
};
