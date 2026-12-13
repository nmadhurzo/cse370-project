<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * VAT is set per category as a percentage added on top of the price.
     * Orders copy the rate and amount so later rate changes never alter them.
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->decimal('vat_rate', 5, 2)->default(0)->after('description');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('vat_rate', 5, 2)->default(0)->after('quantity');
            $table->decimal('vat_amount', 10, 2)->default(0)->after('vat_rate');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('vat_amount', 10, 2)->default(0)->after('subtotal');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('vat_amount'));
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn(['vat_rate', 'vat_amount']));
        Schema::table('categories', fn (Blueprint $table) => $table->dropColumn('vat_rate'));
    }
};
