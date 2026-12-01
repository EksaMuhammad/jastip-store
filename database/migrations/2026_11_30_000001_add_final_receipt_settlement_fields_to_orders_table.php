<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'receipt_photo')) {
                $table->string('receipt_photo')->nullable()->after('delivery_photo');
            }
            if (!Schema::hasColumn('orders', 'actual_items_total')) {
                $table->decimal('actual_items_total', 12, 2)->nullable()->after('cash_amount');
            }
            if (!Schema::hasColumn('orders', 'price_difference')) {
                $table->decimal('price_difference', 12, 2)->default(0)->after('actual_items_total');
            }
            if (!Schema::hasColumn('orders', 'settlement_type')) {
                $table->string('settlement_type', 32)->nullable()->after('price_difference');
            }
            if (!Schema::hasColumn('orders', 'customer_settlement_status')) {
                $table->string('customer_settlement_status', 32)->nullable()->after('settlement_type');
            }
            if (!Schema::hasColumn('orders', 'customer_settlement_at')) {
                $table->timestamp('customer_settlement_at')->nullable()->after('customer_settlement_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $cols = [
                'receipt_photo',
                'actual_items_total',
                'price_difference',
                'settlement_type',
                'customer_settlement_status',
                'customer_settlement_at',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

