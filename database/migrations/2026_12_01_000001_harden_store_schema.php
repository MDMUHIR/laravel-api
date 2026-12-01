<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            if (! Schema::hasColumn('coupons', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
            if (! Schema::hasColumn('coupons', 'expires_at')) {
                $table->timestamp('expires_at')->nullable();
            }
            if (! Schema::hasColumn('coupons', 'usage_limit')) {
                $table->unsignedInteger('usage_limit')->nullable();
            }
            if (! Schema::hasColumn('coupons', 'times_used')) {
                $table->unsignedInteger('times_used')->default(0);
            }
            if (! Schema::hasColumn('coupons', 'min_order')) {
                $table->decimal('min_order', 10, 2)->nullable();
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'stock_restored')) {
                $table->boolean('stock_restored')->default(false);
            }
        });

        Schema::table('products', function (Blueprint $table) {
            $table->index('status');
            $table->index('category_id');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['category_id']);
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('stock_restored');
        });
        Schema::table('coupons', function (Blueprint $table) {
            $table->dropColumn(['is_active', 'expires_at', 'usage_limit', 'times_used', 'min_order']);
        });
    }
};
