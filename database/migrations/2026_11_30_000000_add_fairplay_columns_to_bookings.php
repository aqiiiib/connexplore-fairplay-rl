<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * FairPlay-RL: booking status and the AI decision behind it.
 * status: confirmed | waitlisted | not_served
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('status')->default('confirmed');
            $table->string('ai_decision')->nullable();
            $table->text('ai_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['status', 'ai_decision', 'ai_reason']);
        });
    }
};
