<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Cancelling used to mark unpaid payments "failed". A Cash on Delivery
     * payment can never fail, so those were cancellations: relabel them.
     */
    public function up(): void
    {
        DB::table('payments')->where('method', 'cod')->where('status', 'failed')->update(['status' => 'cancelled']);
    }

    public function down(): void
    {
        DB::table('payments')->where('status', 'cancelled')->update(['status' => 'failed']);
    }
};
