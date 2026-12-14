<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->index(['category_id', 'created_at'], 'products_category_created_index');
            $table->index(['is_featured', 'created_at'], 'products_featured_created_index');
            $table->index('price', 'products_price_index');
            $table->index('stock', 'products_stock_index');
            $table->index('name', 'products_name_index');
            $table->index('created_at', 'products_created_index');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->index(['status', 'created_at'], 'orders_status_created_index');
            $table->index(['payment_status', 'created_at'], 'orders_payment_created_index');
            $table->index(['user_id', 'created_at'], 'orders_user_created_index');
            $table->index('created_at', 'orders_created_index');
            $table->index('total', 'orders_total_index');
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->index(['order_id', 'id'], 'order_items_order_id_id_index');
        });

        Schema::table('coupons', function (Blueprint $table): void {
            $table->index(['is_active', 'expires_at'], 'coupons_active_expires_index');
            $table->index('type', 'coupons_type_index');
            $table->index('expires_at', 'coupons_expires_index');
        });

        Schema::table('product_reviews', function (Blueprint $table): void {
            $table->index(['product_id', 'is_visible', 'updated_at'], 'reviews_product_visible_updated_index');
            $table->index(['is_visible', 'created_at'], 'reviews_visible_created_index');
            $table->index('rating', 'reviews_rating_index');
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->index('name', 'categories_name_index');
        });

        Schema::table('attributes', function (Blueprint $table): void {
            $table->index('name', 'attributes_name_index');
            $table->index('type', 'attributes_type_index');
        });

        Schema::table('attribute_values', function (Blueprint $table): void {
            $table->index(['attribute_id', 'position'], 'attribute_values_attribute_position_index');
        });

        Schema::table('product_images', function (Blueprint $table): void {
            $table->index(['product_id', 'position'], 'product_images_product_position_index');
        });

        Schema::table('product_variations', function (Blueprint $table): void {
            $table->index(['product_id', 'price'], 'product_variations_product_price_index');
        });

        Schema::table('content_pages', function (Blueprint $table): void {
            $table->index(['is_published', 'updated_at'], 'content_pages_published_updated_index');
            $table->index('title', 'content_pages_title_index');
            $table->index('updated_at', 'content_pages_updated_index');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex('products_category_created_index');
            $table->dropIndex('products_featured_created_index');
            $table->dropIndex('products_price_index');
            $table->dropIndex('products_stock_index');
            $table->dropIndex('products_name_index');
            $table->dropIndex('products_created_index');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex('orders_status_created_index');
            $table->dropIndex('orders_payment_created_index');
            $table->dropIndex('orders_user_created_index');
            $table->dropIndex('orders_created_index');
            $table->dropIndex('orders_total_index');
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropIndex('order_items_order_id_id_index');
        });

        Schema::table('coupons', function (Blueprint $table): void {
            $table->dropIndex('coupons_active_expires_index');
            $table->dropIndex('coupons_type_index');
            $table->dropIndex('coupons_expires_index');
        });

        Schema::table('product_reviews', function (Blueprint $table): void {
            $table->dropIndex('reviews_product_visible_updated_index');
            $table->dropIndex('reviews_visible_created_index');
            $table->dropIndex('reviews_rating_index');
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->dropIndex('categories_name_index');
        });

        Schema::table('attributes', function (Blueprint $table): void {
            $table->dropIndex('attributes_name_index');
            $table->dropIndex('attributes_type_index');
        });

        Schema::table('attribute_values', function (Blueprint $table): void {
            $table->dropIndex('attribute_values_attribute_position_index');
        });

        Schema::table('product_images', function (Blueprint $table): void {
            $table->dropIndex('product_images_product_position_index');
        });

        Schema::table('product_variations', function (Blueprint $table): void {
            $table->dropIndex('product_variations_product_price_index');
        });

        Schema::table('content_pages', function (Blueprint $table): void {
            $table->dropIndex('content_pages_published_updated_index');
            $table->dropIndex('content_pages_title_index');
            $table->dropIndex('content_pages_updated_index');
        });
    }
};
