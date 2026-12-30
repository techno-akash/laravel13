<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->index(['category_id', 'price'], 'products_category_price_index');
        });

        Schema::table('product_variations', function (Blueprint $table): void {
            $table->index(['product_id', 'stock'], 'product_variations_product_stock_index');
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->index(['product_id', 'order_id'], 'order_items_product_order_index');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->index(['user_id', 'coupon_code', 'status'], 'orders_user_coupon_status_index');
            $table->index(['coupon_code', 'status'], 'orders_coupon_status_index');
        });

        Schema::table('order_returns', function (Blueprint $table): void {
            $table->index(['status', 'created_at'], 'order_returns_status_created_index');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->index(['is_admin', 'created_at'], 'users_admin_created_index');
        });

        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        Schema::table('products', function (Blueprint $table): void {
            $table->fullText(['name', 'description', 'sku'], 'products_fulltext_search');
        });

        Schema::table('product_variations', function (Blueprint $table): void {
            $table->fullText('sku', 'product_variations_sku_fulltext');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->fullText(['name', 'email', 'phone'], 'orders_contact_fulltext');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->fullText(['name', 'email', 'mobile'], 'users_contact_fulltext');
        });
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            Schema::table('products', function (Blueprint $table): void {
                $table->dropFullText('products_fulltext_search');
            });

            Schema::table('product_variations', function (Blueprint $table): void {
                $table->dropFullText('product_variations_sku_fulltext');
            });

            Schema::table('orders', function (Blueprint $table): void {
                $table->dropFullText('orders_contact_fulltext');
            });

            Schema::table('users', function (Blueprint $table): void {
                $table->dropFullText('users_contact_fulltext');
            });
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_admin_created_index');
        });

        Schema::table('order_returns', function (Blueprint $table): void {
            $table->dropIndex('order_returns_status_created_index');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex('orders_user_coupon_status_index');
            $table->dropIndex('orders_coupon_status_index');
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropIndex('order_items_product_order_index');
        });

        Schema::table('product_variations', function (Blueprint $table): void {
            $table->dropIndex('product_variations_product_stock_index');
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex('products_category_price_index');
        });
    }
};
