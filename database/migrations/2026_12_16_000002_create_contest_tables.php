<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contest_players', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('member_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->unsignedInteger('member_number')->nullable()->index();
            $table->string('full_name');
            $table->string('email')->index();
            $table->string('phone', 40)->nullable();
            $table->string('address', 500)->nullable();
            $table->string('gender', 40)->nullable();
            $table->unsignedTinyInteger('age')->nullable();
            $table->string('occupation', 120)->nullable();
            $table->string('referral_code', 16)->unique();
            $table->foreignId('referred_by_id')->nullable()->constrained('contest_players')->nullOnDelete();
            $table->unsignedInteger('referral_awards')->default(0);
            $table->string('rules_version', 40);
            $table->timestamp('rules_accepted_at');
            $table->boolean('marketing_opt_in')->default(false);
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('contest_selections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contest_player_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            // One player per quadrant: the unique index is what makes a pick exclusive.
            $table->unsignedSmallInteger('quadrant')->unique();
            $table->string('source', 20)->default('purchase'); // purchase | referral
            $table->string('status', 20)->default('held'); // held | confirmed
            $table->timestamp('hold_expires_at')->nullable();
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('contest_player_id')->nullable()->after('member_number')->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('contest_selections')->nullable()->after('contest_player_id');
            $table->foreignId('contest_membership_product_id')->nullable()->after('contest_selections')->constrained('products')->nullOnDelete();
            $table->unsignedInteger('contest_membership_cents')->default(0)->after('contest_membership_product_id');
            $table->timestamp('contest_refunded_at')->nullable()->after('contest_membership_cents');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('contest_player_id');
            $table->dropConstrainedForeignId('contest_membership_product_id');
            $table->dropColumn(['contest_selections', 'contest_membership_cents', 'contest_refunded_at']);
        });

        Schema::dropIfExists('contest_selections');
        Schema::dropIfExists('contest_players');
    }
};
