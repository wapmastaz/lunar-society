<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // One number per member (by email), shared by all of that member's paid orders: LSN-000001 and up.
            $table->unsignedInteger('member_number')->nullable()->index()->after('luna_serial');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['member_number']);
            $table->dropColumn('member_number');
        });
    }
};
