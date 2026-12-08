<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // A January renewal points at the December holiday membership it renews.
            $table->unsignedBigInteger('renews_order_id')->nullable()->index()->after('purchase_note');
            $table->timestamp('renewal_offer_sent_at')->nullable()->after('renews_order_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['renews_order_id', 'renewal_offer_sent_at']);
        });
    }
};
