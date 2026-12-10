<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Serial printed on a Luna Bucks scrip: LS-000001 and up.
            $table->unsignedInteger('luna_serial')->nullable()->unique()->after('renewal_offer_sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('luna_serial');
        });
    }
};
